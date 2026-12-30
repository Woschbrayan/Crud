<?php

declare(strict_types=1);

namespace Catalog;

use InvalidArgumentException;

final class ValidationException extends InvalidArgumentException
{
    /** @param array<string, string> $errors Messages by field. */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Invalid product.');
    }
}
