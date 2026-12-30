<?php

declare(strict_types=1);

namespace Catalog\Tests;

use Catalog\Application;
use Catalog\Database;
use Catalog\ProductInput;
use Catalog\ProductRepository;
use Catalog\Response;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Runs on SQLite in memory, or on the database in TEST_DB_DSN, whose tables are erased. */
final class CatalogTest extends TestCase
{
    private const FORM = ['name' => 'Teclado', 'category' => 'Eletrônicos', 'description' => 'ABNT2', 'details' => '', 'price' => '1.234,56', 'quantity' => '3'];

    private PDO $pdo;
    private ProductRepository $products;
    private Application $app;
    /** @var array<mixed> */
    private array $session = [];

    protected function setUp(): void
    {
        $this->pdo = Database::connect(getenv('TEST_DB_DSN') ?: 'sqlite::memory:', getenv('TEST_DB_USER') ?: null, getenv('TEST_DB_PASSWORD') ?: null);
        foreach (['products', 'categories', 'produto'] as $table) {
            $this->pdo->exec("DROP TABLE IF EXISTS $table");
        }
        Database::createSchema($this->pdo);
        $this->products = new ProductRepository($this->pdo);
        $this->app = new Application($this->products, $this->session);
    }

    /** @param array<string, mixed> $form */
    private function post(string $path, array $form = []): Response
    {
        return $this->app->handle('POST', $path, [], ['token' => $this->session['token'], ...$form]);
    }

    private function add(string $name, string $category = 'Casa'): int
    {
        return $this->products->create(new ProductInput($name, $category, 'x', '', 100, 1));
    }

    public function testAProductIsCreatedShownEditedAndDeleted(): void
    {
        $response = $this->post('/products', self::FORM);
        self::assertSame([303, '/products/1'], [$response->status, $response->headers['Location']]);

        $page = $this->app->handle('GET', '/products/1')->body;
        self::assertStringContainsString('Produto cadastrado.', $page);
        self::assertStringContainsString('R$ 1.234,56', $page);
        self::assertStringNotContainsString('Produto cadastrado.', $this->app->handle('GET', '/products/1')->body);
        self::assertStringContainsString('value="1.234,56"', $this->app->handle('GET', '/products/1/edit')->body);

        $this->post('/products/1', [...self::FORM, 'name' => 'Mouse', 'price' => '80']);
        self::assertSame(['Mouse', 8000], [$this->products->find(1)['name'] ?? null, $this->products->find(1)['price_cents'] ?? null]);

        self::assertSame('/', $this->post('/products/1/delete')->headers['Location']);
        self::assertSame(404, $this->app->handle('GET', '/products/1')->status);
    }

    public function testCategoriesAreSharedAndRemovedWhenUnused(): void
    {
        $first = $this->add('A', 'Casa');
        $this->add('B', 'casa');
        self::assertSame(['Casa'], $this->products->categories());

        $this->post("/products/$first", [...self::FORM, 'category' => 'Moda']);
        self::assertSame(['Casa', 'Moda'], $this->products->categories());
        $this->post("/products/$first/delete");
        self::assertSame(['Casa'], $this->products->categories());
    }

    public function testTextIsNeverRunAsSqlOrHtml(): void
    {
        $name = "<script>alert(1)</script>'); DROP TABLE products; --";
        $this->post('/products', [...self::FORM, 'name' => $name]);

        self::assertSame($name, $this->products->find(1)['name'] ?? null);
        foreach (['/', '/products/1', '/products/1/edit'] as $path) {
            $body = $this->app->handle('GET', $path)->body;
            self::assertStringContainsString('&lt;script&gt;', $body);
            self::assertStringNotContainsString('<script>alert', $body);
        }
    }

    /** @param array<string, mixed> $change */
    #[DataProvider('invalidForms')]
    public function testInvalidFormsKeepTheTypedValues(array $change, string $message): void
    {
        $response = $this->post('/products', [...self::FORM, 'description' => 'keep me', ...$change]);

        self::assertSame(422, $response->status);
        self::assertStringContainsString($message, $response->body);
        self::assertStringContainsString('keep me', $response->body);
        self::assertSame(0, $this->products->count());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidForms(): array
    {
        return [
            'blank name' => [['name' => '  '], 'Preencha este campo.'],
            'long name' => [['name' => str_repeat('é', 121)], 'no máximo 120'],
            'name as a list' => [['name' => ['x']], 'Preencha este campo.'],
            'invalid text' => [['name' => "\xff"], 'Use apenas texto.'],
            'negative price' => [['price' => '-1'], 'Informe um valor'],
            'fractional quantity' => [['quantity' => '1.5'], 'número inteiro'],
        ];
    }

    #[DataProvider('prices')]
    public function testPricesAreReadExactly(string $text, ?int $cents): void
    {
        self::assertSame($cents, ProductInput::parsePrice($text));
    }

    /** @return list<array{string, int|null}> */
    public static function prices(): array
    {
        return [
            ['1.234,56', 123456], ['1234,56', 123456], ['1234.56', 123456], ['1.234', 123400], ['0,29', 29], ['19,9', 1990], ['0', 0], ['9.999.999,99', 999999999],
            ['', null], ['1,234', null], ['1.23,4', null], ['10.000.000', null], ['abc', null], ['1e3', null], ["5\n", null],
        ];
    }

    public function testAPostNeedsTheSessionToken(): void
    {
        self::assertSame(403, $this->app->handle('POST', '/products', [], self::FORM)->status);
        self::assertSame(403, $this->app->handle('POST', '/products', [], [...self::FORM, 'token' => ['x']])->status);
        self::assertSame(0, $this->products->count());
    }

    public function testTheListHasPagesAndSearch(): void
    {
        foreach (range(1, 11) as $number) {
            $this->add(sprintf('Item %02d', $number));
        }
        $this->add('100% algodão', 'Moda');

        self::assertCount(10, $this->products->page(1));
        self::assertCount(2, $this->products->page(2));
        self::assertStringContainsString('página 2 de 2', $this->app->handle('GET', '/', ['page' => '999'])->body);
        self::assertStringContainsString('página 1 de 2', $this->app->handle('GET', '/', ['page' => 'x'])->body);
        self::assertSame([1, 1, 12], [$this->products->count('0%'), $this->products->count('moda'), $this->products->count('')]);
        self::assertStringContainsString('Nenhum produto corresponde', $this->app->handle('GET', '/', ['q' => '_'])->body);
    }

    public function testUnknownAddressesAnswer404(): void
    {
        foreach (['/nothing', '/products/9', '/products/9/edit', '/products/1x', '/products/99999999999999999999'] as $path) {
            self::assertSame(404, $this->app->handle('GET', $path)->status, $path);
        }
        self::assertSame(404, $this->post('/products/9/delete')->status);
        self::assertSame(200, $this->app->handle('HEAD', '/')->status);
    }

    public function testProductsOfTheFirstVersionAreCopiedOnce(): void
    {
        self::assertSame(0, Database::importLegacy($this->pdo, $this->products));
        $this->pdo->exec('CREATE TABLE produto (id_produto INT, nome_produto VARCHAR(45), descricao_produto VARCHAR(45), tipo_produto VARCHAR(45),
            valor_produto INT, quantidade_produto INT, data_registro TIMESTAMP, detalhes_produto TEXT)');
        $this->pdo->exec("INSERT INTO produto VALUES (1, 'Teclado', 'Preto', 'Eletronico', 600, 10, '2023-02-27 17:34:53', 'Novo'),
            (2, 'Mouse', 'Preto', 'Eletronico', 90, 4, '2023-02-27 18:00:00', 'Novo')");

        self::assertSame(2, Database::importLegacy($this->pdo, $this->products));
        self::assertSame(0, Database::importLegacy($this->pdo, $this->products));
        $product = $this->products->find(1);
        self::assertSame([60000, '2023-02-27 17:34:53'], [$product['price_cents'] ?? null, $product['created_at'] ?? null]);
        self::assertSame(['Eletronico'], $this->products->categories());
    }

    public function testTheSchemaCanBeCreatedAgain(): void
    {
        $this->add('A');
        Database::createSchema($this->pdo);
        self::assertSame(1, $this->products->count());
    }
}
