# Product Catalog

A product catalog in plain PHP: no framework, an object-oriented design and a normalized database.

![Product list with search](docs/products.jpg)

## The problem

This began as a hiring exercise: take a denormalized product model, normalize it, and build a web application over it with object-oriented code. The first version kept everything in one table and built SQL from form text. This one meets the original requirements.

## Features

- Create, view, edit and delete products
- Search by name, description or category, with pages
- Categories are created as you type them and removed when nothing uses them
- Prices typed the Brazilian way (`1.234,56`) and stored in cents
- Works on phones; interface in Portuguese

## Stack

PHP 8.3+ and PDO, on SQLite or MySQL. There are no runtime dependencies. PHPUnit, PHPStan and Pint are used in development.

## Architecture

| File | Role |
|---|---|
| `public/index.php` | Entry point: session and database |
| `src/Application.php` | Turns each request into a response |
| `src/ProductInput.php` | Validates the form and reads prices |
| `src/ProductRepository.php` | All the SQL |
| `src/Database.php` | Connection, tables and the copy from the first version |
| `templates/` | HTML templates |

`Application` receives the request as arguments and returns a `Response`, so tests exercise whole requests without a web server.

```mermaid
erDiagram
    categories ||--o{ products : has
    categories {
        int id PK
        string name UK
    }
    products {
        int id PK
        int category_id FK
        string name
        string description
        text details
        int price_cents
        int quantity
        timestamp created_at
    }
```

## Run it

You need PHP 8.3+ and Composer.

```bash
git clone https://github.com/Woschbrayan/Crud.git
cd Crud
composer install
composer setup-database -- --demo
composer start
```

Open http://localhost:8000. Leave out `-- --demo` to start empty.

### MySQL

Set these variables before running the same commands:

```bash
export DB_DSN="mysql:host=127.0.0.1;dbname=catalog;charset=utf8mb4"
export DB_USER="catalog"
export DB_PASSWORD="your-password"
```

If the database has the `produto` table from the first version, `setup-database` copies its products to the new tables and leaves it as it was.

On Apache, point the document root to `public/`.

## Tests

```bash
composer check
```

This runs the formatter, PHPStan at level 8 and the tests on SQLite. CI repeats the tests on MySQL.

## Security

- Every query uses prepared statements, and every value is escaped in the templates.
- Forms carry a session token, and a Content Security Policy blocks inline scripts.

## Limitations

- There are no accounts: anyone who can open it can change products. Do not publish it without adding a sign-in.
- The last person to save wins when two people edit the same product.

**Author:** [Brayan Wosch](https://github.com/Woschbrayan)
