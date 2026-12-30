<?php use Catalog\View;

?>
<div class="title">
    <h1>Produtos</h1>
    <a class="button" href="/products/new">Novo produto</a>
</div>
<form class="search" method="get" action="/">
    <label for="q">Buscar por nome, descrição ou categoria</label>
    <input id="q" name="q" type="search" value="<?= $e($search) ?>">
    <button class="plain">Buscar</button>
</form>
<?php if (!$products) : ?>
    <p class="empty"><?= $search === '' ? 'Nenhum produto cadastrado ainda.' : 'Nenhum produto corresponde à busca.' ?></p>
<?php else : ?>
    <table>
        <thead>
            <tr><th>Produto</th><th>Categoria</th><th class="number">Valor</th><th class="number">Quantidade</th></tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product) : ?>
                <tr>
                    <td><a href="/products/<?= $product['id'] ?>"><?= $e($product['name']) ?></a><small><?= $e($product['description']) ?></small></td>
                    <td data-label="Categoria"><?= $e($product['category']) ?></td>
                    <td data-label="Valor" class="number">R$ <?= View::decimal($product['price_cents']) ?></td>
                    <td data-label="Quantidade" class="number"><?= $product['quantity'] ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <nav aria-label="Páginas">
        <?php $link = fn (int $number) => '/?' . http_build_query(array_filter(['q' => $search, 'page' => $number])); ?>
        <?php if ($page > 1) : ?><a class="button plain" href="<?= $e($link($page - 1)) ?>">Anterior</a><?php endif ?>
        <span><?= $total === 1 ? '1 produto' : "$total produtos" ?>, página <?= $page ?> de <?= $pages ?></span>
        <?php if ($page < $pages) : ?><a class="button plain" href="<?= $e($link($page + 1)) ?>">Próxima</a><?php endif ?>
    </nav>
<?php endif ?>
