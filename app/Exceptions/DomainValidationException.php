<?php

namespace App\Exceptions;

use RuntimeException;

class DomainValidationException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        string $message,
        private readonly array $errors = [],
    ) {
        parent::__construct($message, 422);
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors !== [] ? $this->errors : ['general' => [$this->getMessage()]];
    }

    public static function forField(string $field, string $message): self
    {
        return new self($message, [$field => [$message]]);
    }
}
