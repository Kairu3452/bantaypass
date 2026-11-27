<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The Record Sale workflow, all inside one database transaction:
 * lock the pass type row, check stock, decrease stock, save the sale,
 * issue the signed pass, and write the audit entry. If any step fails,
 * nothing is saved.
 */
class SaleService
{
    public function __construct(
        private PassSigner $signer,
        private AuditLogger $audit,
    ) {}

    public function record(int $productId, ?int $customerId, int $quantity, User $staff): Sale
    {
        return DB::transaction(function () use ($productId, $customerId, $quantity, $staff) {
            /** @var Product $product */
            $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();

            if ($quantity > $product->stock_quantity) {
                throw new InsufficientStockException($product, $quantity);
            }

            // Conditional decrement: a second guard against two desks selling
            // the last slot at the same moment.
            $updated = Product::query()
                ->whereKey($product->id)
                ->where('stock_quantity', '>=', $quantity)
                ->decrement('stock_quantity', $quantity);

            if ($updated === 0) {
                throw new InsufficientStockException($product->refresh(), $quantity);
            }

            $unitCents = (int) round(((float) $product->price) * 100);

            $sale = Sale::create([
                'product_id' => $product->id,
                'customer_id' => $customerId,
                'sold_by' => $staff->id,
                'quantity' => $quantity,
                'unit_price' => number_format($unitCents / 100, 2, '.', ''),
                'total_price' => number_format(($unitCents * $quantity) / 100, 2, '.', ''),
            ]);

            $pass = $this->signer->issue($sale, $product);

            $this->audit->record('sale.recorded', $sale, [
                'product' => $product->name,
                'quantity' => $quantity,
                'total' => $sale->total_price,
                'stock_left' => $product->stock_quantity - $quantity,
                'pass' => substr($pass->pass_code, 0, 8),
            ], $staff);

            return $sale->setRelation('pass', $pass)->setRelation('product', $product);
        });
    }
}
