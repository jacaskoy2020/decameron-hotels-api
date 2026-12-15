<?php

namespace Tests\Unit;

use App\Exceptions\DomainValidationException;
use PHPUnit\Framework\TestCase;

class DomainValidationExceptionTest extends TestCase
{
    public function test_for_field_builds_structured_validation_error(): void
    {
        $exception = DomainValidationException::forField('nit', 'El NIT ya existe.');

        $this->assertSame(422, $exception->getCode());
        $this->assertSame('El NIT ya existe.', $exception->getMessage());
        $this->assertSame(['nit' => ['El NIT ya existe.']], $exception->errors());
    }
}
