<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\Order;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use RuntimeException;

/** Converts one paid, locally-created Stripe session into exactly one order. */
class OrderFulfillmentService
{
    /** Configure the tables participating in order fulfillment. */
    public function __construct(
        private readonly Table $checkoutSessions,
        private readonly Table $orders,
        private readonly Table $orderItems,
        private readonly Table $products,
    ) {
    }

    /** Fulfil a paid session transactionally and idempotently. */
    public function fulfill(string $sessionId, int $customerId, array $payment = []): Order
    {
        return $this->orders->getConnection()->transactional(function () use (
            $sessionId,
            $customerId,
            $payment,
        ): Order {
            $attempt = $this->checkoutSessions->find()->where([
                'stripe_checkout_session_id' => $sessionId, 'customer_id' => $customerId,
            ])->epilog('FOR UPDATE')->firstOrFail();
            if (
                !PaymentConfirmationService::matches($attempt, $payment)
                || ($payment['payment_status'] ?? '') !== 'paid' || ($payment['status'] ?? '') !== 'complete'
            ) {
                throw new RuntimeException('A verified paid session is required.');
            }
            $existing = $this->orders->find()
                ->where(['stripe_checkout_session_id' => $sessionId])
                ->first();
            if ($existing) {
                if ((int)$existing->customer_id !== $customerId) {
                    throw new RuntimeException('This payment does not belong to the current customer.');
                }

                return $existing;
            }

            $attempt = $this->checkoutSessions->find()
                ->where([
                    'stripe_checkout_session_id' => $sessionId,
                    'customer_id' => $customerId,
                ])
                ->first();
            if (!$attempt) {
                throw new RuntimeException('The checkout session could not be matched to this customer.');
            }

            $snapshot = json_decode((string)$attempt->cart_json, true);
            if (!is_array($snapshot) || $snapshot === []) {
                throw new RuntimeException('The checkout snapshot is invalid.');
            }

            if (in_array($attempt->reservation_status, ['released', 'consumed'], true)) {
                throw new RuntimeException('This reservation is no longer available.');
            }
            usort($snapshot, fn($a, $b) => ($a['id'] ?? 0) <=> ($b['id'] ?? 0));
            $shippingSnapshot = $this->shippingSnapshot($attempt);

            $order = $this->orders->newEntity(
                [
                    'customer_id' => $customerId,
                    'total_amount' => (string)$attempt->total_amount,
                    'subtotal_amount' => (string)$attempt->total_amount,
                    'shipping_amount' => '0.00', 'currency' => 'aud',
                    'payment_status' => 'paid',
                    'stripe_checkout_session_id' => $sessionId,
                    ...$shippingSnapshot,
                ],
                ['accessibleFields' => [
                    'customer_id' => true,
                    'total_amount' => true, 'subtotal_amount' => true, 'shipping_amount' => true, 'currency' => true,
                    'payment_status' => true,
                    'stripe_checkout_session_id' => true,
                    ...array_fill_keys(array_keys($shippingSnapshot), true),
                ]],
            );
            $this->orders->saveOrFail($order);

            $calculatedCents = 0;
            foreach ($snapshot as $line) {
                $productId = filter_var($line['id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($line['quantity'] ?? null, FILTER_VALIDATE_INT);
                $unitAmount = filter_var($line['unit_amount'] ?? null, FILTER_VALIDATE_INT);
                if (!$productId || !$quantity || !$unitAmount || $quantity < 1 || $unitAmount < 1) {
                    throw new RuntimeException('The checkout snapshot contains an invalid item.');
                }

                $reserved = $attempt->reservation_status === 'held';
                if (
                    $reserved && (!is_string($line['name'] ?? null)
                    || trim($line['name']) === '' || mb_strlen($line['name']) > 180)
                ) {
                    throw new RuntimeException('The checkout product name snapshot is invalid.');
                }
                if ($quantity > intdiv(Money::MAX_CENTS, $unitAmount)) {
                    throw new RuntimeException('The checkout line amount is outside the supported range.');
                }
                $sql = $reserved
                    ? 'UPDATE products SET stock_quantity = stock_quantity - :quantity, '
                        . 'reserved_quantity = reserved_quantity - :quantity '
                        . 'WHERE id = :id AND stock_quantity >= :quantity AND reserved_quantity >= :quantity'
                    : 'UPDATE products SET stock_quantity = stock_quantity - :quantity '
                        . 'WHERE id = :id AND stock_quantity - reserved_quantity >= :quantity';
                if (
                    $this->products->getConnection()->execute(
                        $sql,
                        ['quantity' => $quantity, 'id' => $productId],
                    )->rowCount() !== 1
                ) {
                    throw new RuntimeException('The paid inventory requires review.');
                }
                $orderItem = $this->orderItems->newEntity(
                    [
                        'order_id' => $order->id,
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'unit_price' => Money::toDecimal($unitAmount),
                        'product_name' => is_string($line['name'] ?? null) ? $line['name'] : null,
                    ],
                    ['accessibleFields' => [
                        'order_id' => true,
                        'product_id' => true,
                        'quantity' => true,
                        'unit_price' => true, 'product_name' => true,
                    ]],
                );
                $this->orderItems->saveOrFail($orderItem);
                $calculatedCents += $unitAmount * $quantity;
            }

            if ($calculatedCents !== Money::toCents((string)$attempt->total_amount)) {
                throw new RuntimeException('The paid total does not match the checkout snapshot.');
            }

            $attempt->completed_at = DateTime::now();
            $attempt->status = 'fulfilled';
            $attempt->failure_code = null;
            $attempt->active_customer_id = null;
            if ($attempt->reservation_status === 'held') {
                $attempt->reservation_status = 'consumed';
            }
            $this->checkoutSessions->saveOrFail($attempt);

            return $order;
        });
    }

    /** Read the trusted checkout-session shipping snapshot without consulting Customer. */
    private function shippingSnapshot(object $attempt): array
    {
        $fields = [
            'shipping_first_name', 'shipping_last_name', 'shipping_phone',
            'shipping_address_line_1', 'shipping_address_line_2', 'shipping_city',
            'shipping_state_province', 'shipping_postal_code', 'shipping_country_code',
        ];
        $snapshot = [];
        foreach ($fields as $field) {
            $value = $attempt->get($field);
            if ($field !== 'shipping_address_line_2' && (!is_string($value) || trim($value) === '')) {
                throw new RuntimeException('The checkout shipping snapshot is incomplete.');
            }
            $snapshot[$field] = $value === null ? null : trim((string)$value);
        }

        return $snapshot;
    }
}
