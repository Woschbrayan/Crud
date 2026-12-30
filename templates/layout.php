<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> · Catálogo</title>
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/style.css">
    <script src="/confirm.js" defer></script>
</head>
<body>
    <header><a href="/">Catálogo de produtos</a></header>
    <main>
        <?php if ($message) : ?>
            <p class="notice" role="status"><?= $e($message) ?></p>
        <?php endif ?>
        <?= $content ?>
    </main>
</body>
</html>
