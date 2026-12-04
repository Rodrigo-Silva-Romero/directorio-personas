<?php

declare(strict_types=1);

namespace Backend\Exceptions;

use Exception;

class ValidationException extends Exception
{
    public function __construct(
        private string $campo,
        string $mensaje,
    ) {
        parent::__construct($mensaje);
    }

    public function getCampo(): string
    {
        return $this->campo;
    }
}
