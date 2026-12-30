<?php

declare(strict_types=1);

namespace Catalog;

/** Turns a request into a response. It does not read superglobals, so tests can call it directly. */
final class Application
{
    /** @param array<mixed> $session Kept between requests. */
    public function __construct(private readonly ProductRepository $products, private array &$session)
    {
        $this->session['token'] ??= bin2hex(random_bytes(32));
    }

    /**
     * @param array<mixed> $query
     * @param array<mixed> $form
     */
    public function handle(string $method, string $path, array $query = [], array $form = []): Response
    {
        if ($method === 'POST' && !$this->hasValidToken($form)) {
            return $this->message(403, 'Este formulário expirou. Volte, atualize a página e tente de novo.');
        }
        $method = $method === 'HEAD' ? 'GET' : $method;
        $id = preg_match('#^/products/(\d{1,9})(?:/|$)#', $path, $match) ? (int) $match[1] : null;

        return match ([$method, $id === null ? $path : preg_replace('#^/products/\d+#', '/products/{id}', $path)]) {
            ['GET', '/'] => $this->index($query),
            ['GET', '/products/new'] => $this->form('Novo produto', '/products', []),
            ['POST', '/products'] => $this->create($form),
            ['GET', '/products/{id}'] => $this->withProduct($id, fn (array $product) => $this->page('show', $product['name'], ['product' => $product])),
            ['GET', '/products/{id}/edit'] => $this->withProduct($id, fn (array $product) => $this->form('Editar produto', "/products/$id", [
                ...array_map(strval(...), $product), 'price' => View::decimal($product['price_cents']),
            ])),
            ['POST', '/products/{id}'] => $this->withProduct($id, fn () => $this->update((int) $id, $form)),
            ['POST', '/products/{id}/delete'] => $this->withProduct($id, fn () => $this->delete((int) $id)),
            default => $this->message(404, 'Esta página não existe.'),
        };
    }

    /** @param array<mixed> $query */
    private function index(array $query): Response
    {
        $search = is_string($query['q'] ?? null) ? mb_substr(mb_scrub(trim($query['q'])), 0, 100) : '';
        $total = $this->products->count($search);
        $pages = max(1, (int) ceil($total / ProductRepository::PER_PAGE));
        $page = min($pages, max(1, (int) filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT)));

        return $this->page('index', 'Produtos', [
            'products' => $this->products->page($page, $search),
            'search' => $search,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    /** @param array<mixed> $form */
    private function create(array $form): Response
    {
        try {
            $id = $this->products->create(ProductInput::fromForm($form));
        } catch (ValidationException $error) {
            return $this->form('Novo produto', '/products', $form, $error->errors);
        }

        return $this->done("/products/$id", 'Produto cadastrado.');
    }

    /** @param array<mixed> $form */
    private function update(int $id, array $form): Response
    {
        try {
            $this->products->update($id, ProductInput::fromForm($form));
        } catch (ValidationException $error) {
            return $this->form('Editar produto', "/products/$id", $form, $error->errors);
        }

        return $this->done("/products/$id", 'Produto salvo.');
    }

    private function delete(int $id): Response
    {
        $this->products->delete($id);

        return $this->done('/', 'Produto excluído.');
    }

    private function done(string $path, string $message): Response
    {
        $this->session['message'] = $message;

        return Response::redirect($path);
    }

    /** @param callable(array<string, mixed>): Response $action */
    private function withProduct(?int $id, callable $action): Response
    {
        $product = $id === null ? null : $this->products->find($id);

        return $product === null ? $this->message(404, 'Este produto não existe.') : $action($product);
    }

    /**
     * @param array<mixed> $values
     * @param array<string, string> $errors
     */
    private function form(string $title, string $action, array $values, array $errors = []): Response
    {
        return $this->page('form', $title, [
            'action' => $action,
            'back' => str_starts_with($action, '/products/') ? $action : '/',
            'values' => array_filter($values, is_string(...)),
            'errors' => $errors,
            'categories' => $this->products->categories(),
        ], $errors ? 422 : 200);
    }

    private function message(int $status, string $text): Response
    {
        return $this->page('message', $text, [], $status);
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, string $title, array $data, int $status = 200): Response
    {
        $message = $this->session['message'] ?? null;
        unset($this->session['message']);

        return new Response(View::render($view, [...$data, 'title' => $title, 'message' => $message, 'token' => $this->session['token']]), $status);
    }

    /** @param array<mixed> $form */
    private function hasValidToken(array $form): bool
    {
        return is_string($form['token'] ?? null) && hash_equals((string) $this->session['token'], $form['token']);
    }
}
