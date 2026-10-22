<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Table;
use InvalidArgumentException;

/** Server-authoritative cart amounts shared by cart, review and checkout. */
final class CartQuoteService
{
    /** Use the authoritative product catalogue. */
    public function __construct(private readonly Table $products)
    {
    }

    /** Price every line, optionally using current product rows already locked by the caller. */
    public function quote(array $quantities, array $versions = [], ?array $lockedProducts = null): array
    {
        $products = $lockedProducts ?? [];
        if ($lockedProducts === null && $quantities !== []) {
            foreach ($this->products->find()->where(['id IN' => array_keys($quantities)]) as $product) {
                $products[(int)$product->id] = $product;
            }
        }
        ksort($quantities);
        $items = [];
        $issues = [];
        $subtotal = 0;
        $signature = [];
        foreach ($quantities as $id => $quantity) {
            $product = $products[$id] ?? null;
            $name = $product ? (string)$product->name : 'Unavailable product #' . $id;
            $available = $product ? max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity) : 0;
            $unit = 0;
            if (!$product || $product->status !== 'active') {
                $issues[] = $name . ' is no longer available. Remove it from your cart.';
            } elseif ($quantity > $available) {
                $issues[] = $name . ' has insufficient available stock. Update your quantity.';
            }
            if ($product) {
                try {
                    $unit = Money::toCents((string)$product->price);
                } catch (InvalidArgumentException) {
                    $issues[] = $name . ' has an invalid price.';
                }
            }
            $lineTotal = 0;
            if (!is_int($quantity) || $quantity < 1) {
                $issues[] = $name . ' has an invalid quantity.';
            } elseif ($unit > 0 && $quantity > intdiv(Money::MAX_CENTS, $unit)) {
                $issues[] = $name . ' exceeds the maximum order amount.';
            } else {
                $lineTotal = $unit * $quantity;
            }
            if ($lineTotal > Money::MAX_CENTS - $subtotal) {
                $issues[] = 'The cart exceeds the maximum order amount.';
            } else {
                $subtotal += $lineTotal;
            }
            $version = (string)($versions[$id] ?? '');
            $items[] = [
                'product' => $product,
                'id' => (int)$id,
                'name' => $name,
                'quantity' => $quantity,
                'unit_cents' => $unit,
                'subtotal_cents' => $lineTotal,
                'cart_version' => $version,
                'available' => $available,
            ];
            $signature[] = [(int)$id, $name, $quantity, $unit, $version];
        }

        return [
            'items' => $items,
            'subtotal_cents' => $subtotal,
            'shipping_cents' => 0,
            'total_cents' => $subtotal,
            'currency' => 'aud',
            'issues' => $issues,
            'fingerprint' => hash('sha256', json_encode($signature, JSON_THROW_ON_ERROR)),
        ];
    }
}
