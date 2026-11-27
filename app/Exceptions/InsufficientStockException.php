<?php

namespace App\Exceptions;

use App\Models\Product;
use RuntimeException;

/**
 * Thrown when a sale asks for more slots than the pass type has left.
 */
class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly Product $product, public readonly int $requested)
    {
        parent::__construct(sprintf(
            'Not enough stock: only %d slot%s of "%s" left, but %d %s requested. Lower the quantity or restock the pass type.',
            $product->stock_quantity,
            $product->stock_quantity === 1 ? '' : 's',
            $product->name,
            $requested,
            $requested === 1 ? 'was' : 'were',
        ));
    }
}
