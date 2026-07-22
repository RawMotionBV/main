<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientResourcesException extends RuntimeException
{
    /**
     * @param  array<string, int>  $shortfalls
     */
    public function __construct(
        public readonly array $shortfalls,
        string $message = 'Insufficient resources.',
    ) {
        parent::__construct($message);
    }
}
