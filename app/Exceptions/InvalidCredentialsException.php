<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidCredentialsException extends RuntimeException
{
    public function __construct(string $message = 'Credenciales inválidas. Verifica tu correo y contraseña.')
    {
        parent::__construct($message, 401);
    }
}
