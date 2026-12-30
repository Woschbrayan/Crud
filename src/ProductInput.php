<?php

declare(strict_types=1);

namespace Catalog;

/** The data of a product, already validated. */
final readonly class ProductInput
{
    public function __construct(
        public string $name,
        public string $category,
        public string $description,
        public string $details,
        public int $priceCents,
        public int $quantity,
    ) {
    }

    /**
     * @param array<mixed> $form
     * @throws ValidationException
     */
    public static function fromForm(array $form): self
    {
        $text = fn (string $field): string => is_string($form[$field] ?? null) ? trim($form[$field]) : '';
        $errors = [];

        foreach (['name' => 120, 'category' => 60, 'description' => 255, 'details' => 5000] as $field => $limit) {
            $value = $text($field);
            if (!mb_check_encoding($value, 'UTF-8')) {
                $errors[$field] = 'Use apenas texto.';
            } elseif ($value === '' && $field !== 'details') {
                $errors[$field] = 'Preencha este campo.';
            } elseif (mb_strlen($value) > $limit) {
                $errors[$field] = "Use no máximo $limit caracteres.";
            }
        }

        $price = self::parsePrice($text('price'));
        if ($price === null) {
            $errors['price'] = 'Informe um valor de até 9.999.999,99, como 1.234,56.';
        }
        $quantity = filter_var($text('quantity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000]]);
        if ($quantity === false) {
            $errors['quantity'] = 'Informe um número inteiro de 0 a 1.000.000.';
        }

        if ($errors || $price === null || $quantity === false) {
            throw new ValidationException($errors);
        }

        return new self($text('name'), $text('category'), $text('description'), $text('details'), $price, $quantity);
    }

    /** Reads "1.234,56", "1234,56", "1234.56" and "1234" as cents, without floating point. */
    public static function parsePrice(string $value): ?int
    {
        if (!preg_match('/^(\d{1,3}(?:\.\d{3})+|\d{1,7})(?:[,](\d{1,2}))?$/D', $value, $match)
            && !preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/D', $value, $match)) {
            return null;
        }
        $reais = (int) str_replace('.', '', $match[1]);

        return $reais > 9_999_999 ? null : $reais * 100 + (int) str_pad($match[2] ?? '', 2, '0');
    }
}
