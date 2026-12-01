<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kesalahan input/aturan bisnis yang dapat ditindaklanjuti pengguna. Dipetakan ke HTTP 422.
 */
class DomainError extends RuntimeException
{
    /** @param array<string, string> $errors */
    public function __construct(string $message, private readonly array $errors = [])
    {
        parent::__construct($message);
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
