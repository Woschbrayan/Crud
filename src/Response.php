<?php

declare(strict_types=1);

namespace Catalog;

final readonly class Response
{
    /** @param array<string, string> $headers */
    public function __construct(public string $body, public int $status = 200, public array $headers = [])
    {
    }

    public static function redirect(string $path): self
    {
        return new self('', 303, ['Location' => $path]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        $headers = [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Security-Policy' => "default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            ...$this->headers,
        ];
        foreach ($headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}
