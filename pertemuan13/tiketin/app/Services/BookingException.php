<?php

namespace App\Services;

use RuntimeException;
use Throwable;

/**
 * Kesalahan bisnis yang aman ditampilkan ke pengguna.
 */
class BookingException extends RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(private array $errors, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct(implode(' ', $errors), $code, $previous);
    }

    /** @return list<string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
