<?php use Catalog\View;

?>
<div class="title">
    <h1><?= $e($product['name']) ?></h1>
    <div class="actions">
        <a class="button" href="/products/<?= $product['id'] ?>/edit">Editar</a>
        <form method="post" action="/products/<?= $product['id'] ?>/delete" data-confirm="Excluir este produto? Isso não pode ser desfeito.">
            <input type="hidden" name="token" value="<?= $e($token) ?>">
            <button class="danger">Excluir</button>
        </form>
    </div>
</div>
<dl>
    <div><dt>Categoria</dt><dd><?= $e($product['category']) ?></dd></div>
    <div><dt>Valor</dt><dd>R$ <?= View::decimal($product['price_cents']) ?></dd></div>
    <div><dt>Quantidade</dt><dd><?= $product['quantity'] ?></dd></div>
    <div><dt>Cadastrado em</dt><dd><?= date('d/m/Y', (int) strtotime($product['created_at'] . ' UTC')) ?></dd></div>
    <div><dt>Descrição</dt><dd><?= $e($product['description']) ?></dd></div>
    <?php if ($product['details'] !== '') : ?>
        <div><dt>Detalhes</dt><dd class="long"><?= $e($product['details']) ?></dd></div>
    <?php endif ?>
</dl>
<p><a href="/">Voltar aos produtos</a></p>
