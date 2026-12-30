<h1><?= $e($title) ?></h1>
<?php if ($errors) : ?>
    <p class="notice error" role="alert">Confira os campos indicados.</p>
<?php endif ?>
<form class="product" method="post" action="<?= $e($action) ?>">
    <input type="hidden" name="token" value="<?= $e($token) ?>">
    <?php
    $fields = [
        'name' => ['Nome', 'maxlength="120" required'],
        'category' => ['Categoria', 'maxlength="60" list="categories" required autocomplete="off"'],
        'price' => ['Valor (R$)', 'inputmode="decimal" placeholder="1.234,56" required'],
        'quantity' => ['Quantidade', 'type="number" min="0" max="1000000" required'],
        'description' => ['Descrição', 'maxlength="255" required'],
    ];
foreach ($fields as $field => [$label, $attributes]) :
    $error = $errors[$field] ?? null;
    ?>
        <div class="<?= $field ?>">
            <label for="<?= $field ?>"><?= $label ?></label>
            <input id="<?= $field ?>" name="<?= $field ?>" value="<?= $e($values[$field] ?? '') ?>" <?= $attributes ?><?= $error ? " aria-invalid=\"true\" aria-describedby=\"$field-error\"" : '' ?>>
            <?php if ($error) : ?><p class="field-error" id="<?= $field ?>-error"><?= $e($error) ?></p><?php endif ?>
        </div>
    <?php endforeach ?>
    <datalist id="categories">
        <?php foreach ($categories as $category) : ?><option value="<?= $e($category) ?>"></option><?php endforeach ?>
    </datalist>
    <div class="details">
        <label for="details">Detalhes (opcional)</label>
        <textarea id="details" name="details" rows="4" maxlength="5000"><?= $e($values['details'] ?? '') ?></textarea>
        <?php if (isset($errors['details'])) : ?><p class="field-error"><?= $e($errors['details']) ?></p><?php endif ?>
    </div>
    <div class="actions">
        <button>Salvar</button>
        <a class="button plain" href="<?= $e($back) ?>">Cancelar</a>
    </div>
</form>
