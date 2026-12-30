<?php

declare(strict_types=1);

namespace Catalog;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data): string
    {
        $data['content'] = self::capture($view, $data);

        return self::capture('layout', $data);
    }

    /** Escapes text for HTML. Every dynamic value in the views goes through here. */
    public static function text(string|int|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE);
    }

    public static function decimal(int $cents): string
    {
        return number_format(intdiv($cents, 100), 0, ',', '.') . ',' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** @param array<string, mixed> $data */
    private static function capture(string $view, array $data): string
    {
        return (static function () use ($view, $data): string {
            extract($data, EXTR_SKIP);
            $e = self::text(...);
            ob_start();
            require dirname(__DIR__) . "/templates/$view.php";

            return (string) ob_get_clean();
        })();
    }
}
