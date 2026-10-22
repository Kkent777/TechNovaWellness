<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\CustomerAddressesTable;
use Cake\Datasource\EntityInterface;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorInterface;
use Cake\Utility\Text;
use RuntimeException;
use Throwable;

/** Owns reservation and provider-session lifecycle, without network calls in transactions. */
class CheckoutService
{
    /** Configure the shared tables and provider client. */
    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly StripeCheckoutService $stripe,
    ) {
    }

    /** @param array<int,int> $quantities
     * @param array<int,string> $versions
     * @param array<string,mixed> $shipping
     */
    public function reserve(
        int $customerId,
        array $quantities,
        array $versions,
        array $shipping,
        ?string $fingerprint,
        ?int $selectedAddressId = null,
    ): EntityInterface {
        $sessions = $this->tables->get('CheckoutSessions');

        return $sessions->getConnection()->transactional(function () use (
            $customerId,
            $quantities,
            $versions,
            $shipping,
            $fingerprint,
            $sessions,
            $selectedAddressId,
        ) {
            // Serializes starts across browsers as well as a double click in one browser.
            $customer = $this->tables->get('Customers')->find()->where(['id' => $customerId, 'active' => true])
                ->epilog('FOR UPDATE')->firstOrFail();
            $existing = $this->active($customerId);
            if ($existing) {
                return $existing;
            }
            if ($selectedAddressId !== null) {
                $address = $this->tables->get('CustomerAddresses')->find()
                    ->where(['id' => $selectedAddressId, 'customer_id' => $customerId])
                    ->epilog('FOR UPDATE')->first();
                if (!$address || (int)$customer->selected_shipping_address_id !== $selectedAddressId) {
                    throw new RuntimeException('The delivery address changed. Select and review it before payment.');
                }
                foreach (CustomerAddressesTable::FIELDS as $field) {
                    if ($address->get($field) !== ($shipping['shipping_' . $field] ?? null)) {
                        throw new RuntimeException('The delivery address changed. Review it before payment.');
                    }
                }
            }
            if (
                $sessions->find()->where([
                'completed_at IS' => null, 'reservation_status' => 'none',
                'status NOT IN' => ['expired', 'failed', 'fulfilled'],
                ])->count() > 0
            ) {
                throw new RuntimeException('Existing checkout sessions must be reconciled before new checkout.');
            }
            $ids = array_keys($quantities);
            sort($ids, SORT_NUMERIC);
            $lockedProducts = [];
            foreach ($ids as $id) {
                $product = $this->tables->get('Products')->find()->where(['id' => $id])->epilog('FOR UPDATE')->first();
                if ($product) {
                    $lockedProducts[$id] = $product;
                }
            }
            // A normal SELECT can retain the earlier transaction snapshot under REPEATABLE READ.
            $quote = (new CartQuoteService($this->tables->get('Products')))->quote(
                $quantities,
                $versions,
                $lockedProducts,
            );
            if ($quote['items'] === [] || $quote['issues'] !== []) {
                throw new RuntimeException('Review unavailable items in your cart before payment.');
            }
            if ($fingerprint !== null && !hash_equals($fingerprint, $quote['fingerprint'])) {
                throw new RuntimeException('Your cart or prices changed. Review the updated total before payment.');
            }
            $lines = [];
            foreach ($quote['items'] as $line) {
                $quantity = $line['quantity'];
                $id = $line['id'];
                $updated = $this->tables->get('Products')->getConnection()->execute(
                    'UPDATE products SET reserved_quantity = reserved_quantity + :quantity'
                    . ' WHERE id = :id AND status = :status AND stock_quantity - reserved_quantity >= :quantity',
                    ['quantity' => $quantity, 'id' => $id, 'status' => 'active'],
                )->rowCount();
                if ($updated !== 1) {
                    throw new RuntimeException('Stock changed. Please review your cart.');
                }
                $lines[] = ['id' => $id, 'name' => $line['name'], 'quantity' => $quantity,
                    'unit_amount' => $line['unit_cents'], 'cart_version' => $line['cart_version']];
            }
            $attempt = $sessions->newEntity([
                'customer_id' => $customerId, 'active_customer_id' => $customerId,
                'request_key' => Text::uuid(), 'status' => 'creating', 'reservation_status' => 'held',
                'cart_json' => json_encode($lines, JSON_THROW_ON_ERROR),
                'total_amount' => Money::toDecimal($quote['total_cents']),
                'subtotal_amount' => Money::toDecimal($quote['subtotal_cents']),
                'shipping_amount' => '0.00', 'currency' => 'aud',
                ...$shipping,
            ], ['accessibleFields' => ['*' => true]]);

            return $sessions->saveOrFail($attempt);
        });
    }

    /** Find the one active payment attempt for a customer. */
    public function active(int $customerId): ?EntityInterface
    {
        return $this->tables->get('CheckoutSessions')->find()->where(['active_customer_id' => $customerId])->first();
    }

    /** Create or recover a provider Session using the persisted request key. */
    public function open(int $id, string $baseUrl): EntityInterface
    {
        $sessions = $this->tables->get('CheckoutSessions');
        $attempt = $sessions->getConnection()->transactional(function () use ($sessions, $id, $baseUrl) {
            $attempt = $sessions->find()->where(['id' => $id])->epilog('FOR UPDATE')->firstOrFail();
            if ($attempt->stripe_checkout_session_id || $attempt->reservation_status !== 'held') {
                return $attempt;
            }
            if (!$attempt->provider_payload) {
                // Five-minute margin keeps the persisted expiry valid through a short first-request retry.
                $expires = time() + 2100;
                $payload = $this->stripe->checkoutPayload(
                    json_decode($attempt->cart_json, true, 512, JSON_THROW_ON_ERROR),
                    (int)$attempt->customer_id,
                    rtrim($baseUrl, '/') . '/checkout/return/' . rawurlencode($attempt->request_key),
                    rtrim($baseUrl, '/') . '/checkout/cancel',
                );
                $payload['metadata[request_key]'] = $attempt->request_key;
                $payload['expires_at'] = (string)$expires;
                $attempt->provider_payload = json_encode($payload, JSON_THROW_ON_ERROR);
                $attempt->expires_at = new DateTime('@' . $expires);
                $sessions->saveOrFail($attempt);
            }
            // Count before leaving the lock: a crash or concurrent request makes creation uncertain.
            $attempt->creation_attempts = (int)$attempt->creation_attempts + 1;
            $sessions->saveOrFail($attempt);

            return $attempt;
        });
        if ($attempt->stripe_checkout_session_id || $attempt->reservation_status !== 'held') {
            return $attempt;
        }
        // Stripe can prune keys after 24h; never create again with a potentially pruned key.
        if ($attempt->expires_at->getTimestamp() < time() - 20 * 3600) {
            $this->markReview($id, 'creation_uncertain');
            throw new RuntimeException('This payment needs review. Do not start another payment.');
        }
        try {
            $response = $this->stripe->createSessionFromPayload(
                json_decode($attempt->provider_payload, true, 512, JSON_THROW_ON_ERROR),
                $attempt->request_key,
            );
            $sessionId = $response['id'] ?? null;
            $url = $response['url'] ?? null;
            if (
                !is_string($sessionId) || !preg_match('/\Acs_test_[A-Za-z0-9_]+\z/', $sessionId)
                || !is_string($url) || !str_starts_with($url, 'https://checkout.stripe.com/')
            ) {
                throw new RuntimeException('Invalid checkout provider response.');
            }

            return $sessions->getConnection()->transactional(function () use ($sessions, $id, $sessionId, $url) {
                $current = $sessions->find()->where(['id' => $id])->epilog('FOR UPDATE')->firstOrFail();
                if ($current->stripe_checkout_session_id && $current->stripe_checkout_session_id !== $sessionId) {
                    throw new RuntimeException('Checkout provider session mismatch.');
                }
                $current->stripe_checkout_session_id = $sessionId;
                $current->checkout_url = $url;
                if (
                    $current->status === 'creating'
                    || ($current->status === 'review' && $current->failure_code === 'creation_uncertain')
                ) {
                    $current->status = 'open';
                    $current->failure_code = null;
                }

                return $sessions->saveOrFail($current);
            });
        } catch (StripeRequestException $exception) {
            if ($exception->definitive) {
                $this->release($id, 'failed', 'provider_unavailable');
            } else {
                $this->markReview($id, 'creation_uncertain');
            }
            throw $exception;
        } catch (Throwable $exception) {
            $this->markReview($id, 'creation_uncertain');
            throw $exception;
        }
    }

    /** Expire the provider Session before releasing its reservation. */
    public function cancel(int $id, int $customerId): ?EntityInterface
    {
        $attempt = $this->tables->get('CheckoutSessions')->find()
            ->where(['id' => $id, 'customer_id' => $customerId])->firstOrFail();
        if (in_array($attempt->status, ['expired', 'failed'], true)) {
            return null;
        }
        if (!$attempt->stripe_checkout_session_id) {
            throw new RuntimeException('Payment creation is being checked. Try again after confirmation.');
        }
        try {
            $session = $this->stripe->expireCheckoutSession($attempt->stripe_checkout_session_id);
        } catch (Throwable) {
            $session = $this->stripe->retrieveCheckoutSession($attempt->stripe_checkout_session_id);
        }
        $order = (new PaymentConfirmationService($this->tables))->confirm($session);
        if (($session['status'] ?? '') !== 'expired' && !$order) {
            throw new RuntimeException('The payment is still active. Its stock reservation was kept.');
        }

        return $order;
    }

    /** Called only after a definitive provider rejection or verified expired session. */
    public function release(int $id, string $status, ?string $failure = null): void
    {
        $sessions = $this->tables->get('CheckoutSessions');
        $sessions->getConnection()->transactional(function () use ($sessions, $id, $status, $failure): void {
            $attempt = $sessions->find()->where(['id' => $id])->epilog('FOR UPDATE')->firstOrFail();
            if (in_array($attempt->status, ['fulfilled', 'expired', 'failed'], true)) {
                return;
            }
            if (
                $status === 'failed' && $failure === 'provider_unavailable'
                && ((int)$attempt->creation_attempts !== 1 || $attempt->stripe_checkout_session_id
                    || $attempt->status !== 'creating')
            ) {
                // A rejection of this request cannot prove that an earlier request never created a Session.
                $attempt->status = 'review';
                $attempt->failure_code = 'creation_uncertain';
                $sessions->saveOrFail($attempt);

                return;
            }
            if ($attempt->reservation_status === 'held') {
                $lines = json_decode($attempt->cart_json, true, 512, JSON_THROW_ON_ERROR);
                usort($lines, fn($a, $b) => $a['id'] <=> $b['id']);
                foreach ($lines as $line) {
                    $count = $sessions->getConnection()->execute(
                        'UPDATE products SET reserved_quantity = reserved_quantity - :quantity'
                        . ' WHERE id = :id AND reserved_quantity >= :quantity',
                        ['quantity' => $line['quantity'], 'id' => $line['id']],
                    )->rowCount();
                    if ($count !== 1) {
                        throw new RuntimeException('Reservation mismatch; manual review required.');
                    }
                }
                $attempt->reservation_status = 'released';
            }
            $attempt->status = $status;
            $attempt->failure_code = $failure;
            $attempt->active_customer_id = null;
            $sessions->saveOrFail($attempt);
        });
    }

    /** Flag an unresolved nonterminal attempt without releasing inventory. */
    public function markReview(int $id, string $code): void
    {
        $this->tables->get('CheckoutSessions')->updateAll(
            ['status' => 'review', 'failure_code' => $code],
            ['id' => $id, 'status NOT IN' => ['fulfilled', 'expired', 'failed']],
        );
    }

    /** Recover the latest provider state for an unfinished attempt. */
    public function reconcile(int $id, string $baseUrl): ?EntityInterface
    {
        $attempt = $this->tables->get('CheckoutSessions')->get($id);
        if (in_array($attempt->status, ['fulfilled', 'expired', 'failed'], true)) {
            return null;
        }
        if (!$attempt->stripe_checkout_session_id) {
            $attempt = $this->open($id, $baseUrl);
        }
        if (!$attempt->stripe_checkout_session_id) {
            return null;
        }
        $session = $this->stripe->retrieveCheckoutSession($attempt->stripe_checkout_session_id);
        // Close unpaid legacy sessions before allowing reserved checkout cutover.
        if ($attempt->reservation_status === 'none' && ($session['status'] ?? '') === 'open') {
            try {
                $session = $this->stripe->expireCheckoutSession($attempt->stripe_checkout_session_id);
            } catch (Throwable) {
                $session = $this->stripe->retrieveCheckoutSession($attempt->stripe_checkout_session_id);
            }
        }

        return (new PaymentConfirmationService($this->tables))->confirm($session);
    }
}
