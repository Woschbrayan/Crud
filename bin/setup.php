<?php

declare(strict_types=1);

// Creates the tables, copies the products of the first version and, with --demo, adds examples.

use Catalog\Database;
use Catalog\ProductInput;
use Catalog\ProductRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

$pdo = Database::fromEnvironment();
Database::createSchema($pdo);
$products = new ProductRepository($pdo);
echo "Tables ready.\n";

if ($copied = Database::importLegacy($pdo, $products)) {
    echo "$copied products copied from the old table.\n";
}

if (in_array('--demo', $argv, true) && $products->count() === 0) {
    $examples = [
        ['Teclado mecânico', 'Eletrônicos', 'Teclas silenciosas, padrão ABNT2', 34990, 12],
        ['Fone com microfone', 'Eletrônicos', 'Cabo de 2 metros', 15900, 30],
        ['Monitor 24 polegadas', 'Eletrônicos', 'Full HD, 75 Hz', 79900, 7],
        ['Café em grãos 1 kg', 'Alimentos', 'Torra média', 6490, 48],
        ['Azeite extravirgem 500 ml', 'Alimentos', 'Acidez de 0,3%', 4290, 60],
        ['Granola 800 g', 'Alimentos', 'Castanhas e mel', 2850, 25],
        ['Camiseta básica', 'Moda', 'Algodão, tamanhos P a GG', 4990, 120],
        ['Jaqueta corta-vento', 'Moda', 'Impermeável, com capuz', 18900, 15],
        ['Tênis de corrida', 'Moda', 'Numeração 36 a 44', 29990, 22],
        ['Luminária de mesa', 'Casa', 'LED com três intensidades', 11900, 18],
        ['Garrafa térmica 1 L', 'Casa', 'Aço inoxidável', 8990, 40],
        ['Jogo de toalhas', 'Casa', 'Quatro peças', 13900, 0],
    ];
    foreach ($examples as [$name, $category, $description, $price, $quantity]) {
        $products->create(new ProductInput($name, $category, $description, '', $price, $quantity));
    }
    echo count($examples) . " example products added.\n";
}
