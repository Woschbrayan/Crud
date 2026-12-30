<?php

declare(strict_types=1);

namespace Catalog;

use PDO;
use PDOException;

final class Database
{
    /** Uses DB_DSN, DB_USER and DB_PASSWORD, or a local SQLite file. */
    public static function fromEnvironment(): PDO
    {
        $dsn = getenv('DB_DSN') ?: 'sqlite:' . dirname(__DIR__) . '/database/catalog.sqlite';

        return self::connect($dsn, getenv('DB_USER') ?: null, getenv('DB_PASSWORD') ?: null);
    }

    public static function connect(string $dsn, ?string $user = null, ?string $password = null): PDO
    {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        return $pdo;
    }

    /** Creates the tables. Running it again changes nothing. */
    public static function createSchema(PDO $pdo): void
    {
        $mysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $reference = $mysql ? 'INT UNSIGNED' : 'INTEGER';
        $nameType = $mysql ? 'VARCHAR(60)' : 'VARCHAR(60) COLLATE NOCASE';
        $options = $mysql ? 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id $id,
            name $nameType NOT NULL UNIQUE
        ) $options");
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (
            id $id,
            category_id $reference NOT NULL,
            name VARCHAR(120) NOT NULL,
            description VARCHAR(255) NOT NULL,
            details TEXT NOT NULL,
            price_cents INTEGER NOT NULL CHECK (price_cents >= 0),
            quantity INTEGER NOT NULL CHECK (quantity >= 0),
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories (id)
        ) $options");
        self::createNameIndex($pdo);
    }

    /**
     * Copies the products of the first version, which kept everything in the table `produto`.
     * Returns how many were copied. The old table is left as it was.
     */
    public static function importLegacy(PDO $pdo, ProductRepository $products): int
    {
        try {
            $rows = $pdo->query('SELECT * FROM produto ORDER BY id_produto');
        } catch (PDOException) {
            return 0; // There is no old table.
        }
        if ($rows === false || $products->count() > 0) {
            return 0;
        }

        $pdo->beginTransaction();
        $copied = 0;
        foreach ($rows->fetchAll() as $row) {
            $products->create(new ProductInput(
                name: (string) $row['nome_produto'],
                category: (string) $row['tipo_produto'],
                description: (string) $row['descricao_produto'],
                details: (string) $row['detalhes_produto'],
                priceCents: (int) $row['valor_produto'] * 100,
                quantity: (int) $row['quantidade_produto'],
            ), (string) $row['data_registro']);
            $copied++;
        }
        $pdo->commit();

        return $copied;
    }

    private static function createNameIndex(PDO $pdo): void
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            $pdo->exec('CREATE INDEX IF NOT EXISTS products_name ON products (name)');

            return;
        }
        // MySQL has no CREATE INDEX IF NOT EXISTS.
        $exists = $pdo->query("SHOW INDEX FROM products WHERE Key_name = 'products_name'");
        if ($exists !== false && $exists->fetch() === false) {
            $pdo->exec('CREATE INDEX products_name ON products (name)');
        }
    }
}
