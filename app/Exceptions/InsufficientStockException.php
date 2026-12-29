<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    /**
     * @param  array<int, array{product_id: int, product_name: string, product_code: string, requested: int, available: int}>  $shortages
     */
    public function __construct(
        string $message,
        protected array $shortages = []
    ) {
        parent::__construct($message, 422);
    }

    /**
     * @return array<int, array{product_id: int, product_name: string, product_code: string, requested: int, available: int}>
     */
    public function getShortages(): array
    {
        return $this->shortages;
    }
}
