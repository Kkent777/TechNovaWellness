<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Locator\LocatorInterface;
use RuntimeException;
use Throwable;

/** Accepts only provider responses fetched server-side or authenticated webhook objects. */
class PaymentConfirmationService
{
    /** Configure the tables used for payment verification and fulfillment. */
    public function __construct(private readonly LocatorInterface $tables)
    {
    }

    /** @param array<string,mixed> $payment */
    public static function matches(EntityInterface $attempt, array $payment): bool
    {
        $metadata = $payment['metadata'] ?? null;
        if (
            !is_array($metadata) || !is_string($payment['id'] ?? null)
            || !preg_match('/\Acs_test_[A-Za-z0-9_]+\z/', $payment['id'])
            || ($payment['livemode'] ?? null) !== false
            || ($payment['currency'] ?? null) !== 'aud'
            || !is_int($payment['amount_total'] ?? null)
            || $payment['amount_total'] !== Money::toCents((string)$attempt->total_amount)
        ) {
            return false;
        }
        $customer = filter_var($metadata['customer_id'] ?? null, FILTER_VALIDATE_INT);

        return $customer === (int)$attempt->customer_id
            && (!$attempt->stripe_checkout_session_id || $attempt->stripe_checkout_session_id === $payment['id'])
            && (!$attempt->request_key || ($metadata['request_key'] ?? null) === $attempt->request_key);
    }

    /** @param array<string,mixed> $payment */
    public function confirm(array $payment): ?EntityInterface
    {
        $sessionId = $payment['id'] ?? null;
        $requestKey = is_array($payment['metadata'] ?? null) ? ($payment['metadata']['request_key'] ?? null) : null;
        if (!is_string($sessionId) || !preg_match('/\Acs_test_[A-Za-z0-9_]+\z/', $sessionId)) {
            throw new RuntimeException('Invalid payment session.');
        }
        $sessions = $this->tables->get('CheckoutSessions');
        $attempt = $sessions->find()->where(['stripe_checkout_session_id' => $sessionId])->first();
        if (!$attempt && is_string($requestKey) && $requestKey !== '') {
            $attempt = $sessions->find()->where(['request_key' => $requestKey])->first();
        }
        if (!$attempt) {
            throw new RuntimeException('Payment session is not locally recognized.');
        }
        if (!self::matches($attempt, $payment)) {
            (new CheckoutService($this->tables, new StripeCheckoutService()))
                ->markReview((int)$attempt->id, 'payment_mismatch');
            throw new RuntimeException('Payment details require review.');
        }
        // Keep verified provider identity even if later order/inventory work must roll back.
        $sessions->getConnection()->transactional(function () use ($sessions, $attempt, $payment, $sessionId): void {
            $locked = $sessions->find()->where(['id' => $attempt->id])->epilog('FOR UPDATE')->firstOrFail();
            if (!self::matches($locked, $payment)) {
                throw new RuntimeException('Payment details require review.');
            }
            if (!$locked->stripe_checkout_session_id) {
                $locked->stripe_checkout_session_id = $sessionId;
                $sessions->saveOrFail($locked);
            }
        });
        $fulfilling = false;
        try {
            return $sessions->getConnection()->transactional(function () use (
                $sessions,
                $attempt,
                $payment,
                $sessionId,
                &$fulfilling,
            ) {
                $locked = $sessions->find()->where(['id' => $attempt->id])->epilog('FOR UPDATE')->firstOrFail();
                if (!self::matches($locked, $payment)) {
                    throw new RuntimeException('Payment details require review.');
                }
                if (($payment['payment_status'] ?? '') === 'paid' && ($payment['status'] ?? '') === 'complete') {
                    $fulfilling = true;

                    return (new OrderFulfillmentService(
                        $sessions,
                        $this->tables->get('Orders'),
                        $this->tables->get('OrderItems'),
                        $this->tables->get('Products'),
                    ))->fulfill($sessionId, (int)$locked->customer_id, $payment);
                }
                if ($locked->status === 'fulfilled') {
                    return $this->tables->get('Orders')->find()
                        ->where(['stripe_checkout_session_id' => $sessionId])->firstOrFail();
                }
                if (($payment['status'] ?? '') === 'expired' && ($payment['payment_status'] ?? '') === 'unpaid') {
                    (new CheckoutService($this->tables, new StripeCheckoutService()))
                        ->release((int)$locked->id, 'expired');
                } elseif (
                    $locked->status === 'review' && $locked->failure_code === 'creation_uncertain'
                    && ($payment['status'] ?? '') === 'open' && ($payment['payment_status'] ?? '') === 'unpaid'
                ) {
                    $locked->status = 'open';
                    $locked->failure_code = null;
                    $sessions->saveOrFail($locked);
                } elseif (!in_array($locked->status, ['expired', 'failed', 'review'], true)) {
                    $locked->status = ($payment['status'] ?? '') === 'complete' ? 'processing' : 'open';
                    $sessions->saveOrFail($locked);
                }

                return null;
            });
        } catch (Throwable $exception) {
            if ($fulfilling) {
                // Persist only after all partial order and inventory writes have rolled back.
                (new CheckoutService($this->tables, new StripeCheckoutService()))
                    ->markReview((int)$attempt->id, 'fulfillment_failed');
            }
            throw $exception;
        }
    }
}
