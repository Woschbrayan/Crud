<?php

declare(strict_types=1);

namespace Catalog;

use PDO;
use PDOStatement;

/**
 * @phpstan-type Product array{id: int, name: string, category: string, description: string, details: string, price_cents: int, quantity: int, created_at: string}
 */
final class ProductRepository
{
    public const PER_PAGE = 10;

    private const SELECT = 'SELECT p.id, p.name, c.name AS category, p.description, p.details, p.price_cents, p.quantity, p.created_at
        FROM products p JOIN categories c ON c.id = p.category_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<Product> */
    public function page(int $page, string $search = ''): array
    {
        $offset = (max(1, $page) - 1) * self::PER_PAGE;
        $sql = self::SELECT . $this->filter($search) . ' ORDER BY p.name, p.id LIMIT ' . self::PER_PAGE . " OFFSET $offset";

        /** @var list<Product> */
        return $this->run($sql, $this->filterValues($search))->fetchAll();
    }

    public function count(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id' . $this->filter($search);

        return (int) $this->run($sql, $this->filterValues($search))->fetchColumn();
    }

    /** @return Product|null */
    public function find(int $id): ?array
    {
        /** @var Product|false $product */
        $product = $this->run(self::SELECT . ' WHERE p.id = ?', [$id])->fetch();

        return $product ?: null;
    }

    /** @return list<string> */
    public function categories(): array
    {
        /** @var list<string> */
        return $this->run('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(ProductInput $input, ?string $createdAt = null): int
    {
        return $this->transaction(function () use ($input, $createdAt): int {
            $this->run(
                'INSERT INTO products (category_id, name, description, details, price_cents, quantity, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [...$this->values($input), $createdAt ?? gmdate('Y-m-d H:i:s')],
            );

            return (int) $this->pdo->lastInsertId();
        });
    }

    public function update(int $id, ProductInput $input): void
    {
        $this->transaction(function () use ($id, $input): void {
            $this->run(
                'UPDATE products SET category_id = ?, name = ?, description = ?, details = ?, price_cents = ?, quantity = ? WHERE id = ?',
                [...$this->values($input), $id],
            );
            $this->deleteUnusedCategories();
        });
    }

    public function delete(int $id): bool
    {
        return $this->transaction(function () use ($id): bool {
            $deleted = $this->run('DELETE FROM products WHERE id = ?', [$id])->rowCount() > 0;
            $this->deleteUnusedCategories();

            return $deleted;
        });
    }

    /** @return list<int|string> */
    private function values(ProductInput $input): array
    {
        return [$this->categoryId($input->category), $input->name, $input->description, $input->details, $input->priceCents, $input->quantity];
    }

    private function categoryId(string $name): int
    {
        $id = $this->run('SELECT id FROM categories WHERE name = ?', [$name])->fetchColumn();
        if ($id === false) {
            $this->run('INSERT INTO categories (name) VALUES (?)', [$name]);
            $id = $this->pdo->lastInsertId();
        }

        return (int) $id;
    }

    private function deleteUnusedCategories(): void
    {
        $this->run('DELETE FROM categories WHERE NOT EXISTS (SELECT 1 FROM products WHERE products.category_id = categories.id)');
    }

    private function filter(string $search): string
    {
        return $search === '' ? '' : " WHERE p.name LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!'";
    }

    /** @return list<string> */
    private function filterValues(string $search): array
    {
        return $search === '' ? [] : array_fill(0, 3, '%' . preg_replace('/[!%_]/', '!$0', $search) . '%');
    }

    /** @param list<int|string> $values */
    private function run(string $sql, array $values = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($values);

        return $statement;
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    private function transaction(callable $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work();
        }
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }
}
