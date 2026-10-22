<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AddressBookService;
use App\Service\CartQuoteService;
use App\Service\CartService;
use App\Service\CheckoutService;
use App\Service\PaymentConfirmationService;
use App\Service\StripeCheckoutService;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\Routing\Router;
use RuntimeException;
use Throwable;

class CheckoutsController extends AppController
{
    /** Allow checkout entry points while validating customer ownership in each action. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated([
            'review', 'start', 'success', 'paymentReturn', 'cancel', 'cancelAttempt', 'webhook',
        ]);
    }

    /** Resolve the active customer matching the signed-in identity. */
    private function customer(): ?EntityInterface
    {
        $session = $this->request->getSession();
        $identity = $this->request->getAttribute('identity');
        $id = (int)$session->read('Auth.customer_id');
        if (
            !$identity || $session->read('Auth.role') !== 'customer'
            || $id < 1 || (int)$identity->getIdentifier() !== $id
        ) {
            return null;
        }

        return $this->fetchTable('Customers')->find('active')->where(['Customers.id' => $id])->first();
    }

    /** Access the current visitor cart. */
    private function cart(): CartService
    {
        return new CartService($this->request->getSession());
    }

    /** Build the checkout lifecycle service. */
    private function checkout(): CheckoutService
    {
        return new CheckoutService($this->getTableLocator(), new StripeCheckoutService());
    }

    /** Return the customer to login with the cart as destination. */
    private function login(): Response
    {
        $this->Flash->info('Please log in as a customer before checkout.');

        return $this->redirect('/login?redirect=' . rawurlencode('/cart'));
    }

    /** Resolve the selected delivery address. */
    private function address(EntityInterface $customer): ?EntityInterface
    {
        return (new AddressBookService(
            $this->fetchTable('Customers'),
            $this->fetchTable('CustomerAddresses'),
        ))->selected($customer);
    }

    /** @return array<string,mixed> */
    private function shipping(EntityInterface $address): array
    {
        $shipping = [];
        foreach (
            [
                'first_name', 'last_name', 'phone', 'address_line_1', 'address_line_2',
                'city', 'state_province', 'postal_code', 'country_code',
            ] as $field
        ) {
            $shipping['shipping_' . $field] = $address->get($field);
        }

        return $shipping;
    }

    /** Display current prices and the selected delivery address. */
    public function review(): ?Response
    {
        $this->request->allowMethod(['get']);
        $customer = $this->customer();
        if (!$customer) {
            return $this->login();
        }
        $active = $this->checkout()->active((int)$customer->id);
        if ($active) {
            $this->cart()->track((int)$active->id);
        }
        $shippingAddress = $this->address($customer);
        $quote = (new CartQuoteService($this->fetchTable('Products')))->quote(
            $this->cart()->quantities(),
            $this->cart()->versions(),
        );
        $reviewToken = bin2hex(random_bytes(24));
        $this->request->getSession()->write('Commerce.review', [
            'token' => $reviewToken, 'customer_id' => (int)$customer->id,
            'fingerprint' => $quote['fingerprint'],
            'address' => $shippingAddress ? $this->shipping($shippingAddress) : null,
        ]);
        $this->set(compact('quote', 'shippingAddress', 'reviewToken', 'active'));

        return null;
    }

    /** Start or resume the customer checkout after review. */
    public function start(): Response
    {
        $this->request->allowMethod(['post']);
        $customer = $this->customer();
        if (!$customer) {
            return $this->login();
        }
        $active = $this->checkout()->active((int)$customer->id);
        $address = $this->address($customer);
        if (!$active && !$address) {
            $this->Flash->info('Add complete contact and delivery details before payment.');

            return $this->redirect('/shipping');
        }
        if (!(new StripeCheckoutService())->isCheckoutConfigured()) {
            $this->Flash->error('Stripe Test Mode is not configured yet. Checkout cannot be started.');

            return $this->redirect('/cart');
        }
        $review = $this->request->getSession()->read('Commerce.review');
        $token = $this->request->getData('review_token');
        if (
            !$active && (!is_array($review) || !is_string($token) || !hash_equals((string)$review['token'], $token)
            || $review['customer_id'] !== (int)$customer->id || $review['address'] !== $this->shipping($address))
        ) {
            $this->Flash->info('Review your current items, prices and delivery address before payment.');

            return $this->redirect('/checkout/review');
        }
        try {
            $attempt = $active ?? $this->checkout()->reserve(
                (int)$customer->id,
                $this->cart()->quantities(),
                $this->cart()->versions(),
                $this->shipping($address),
                $review['fingerprint'],
                (int)$customer->selected_shipping_address_id ?: null,
            );
            // An accepted confirmation cannot start another payment after this attempt completes.
            $this->request->getSession()->delete('Commerce.review');
            $this->cart()->track((int)$attempt->id);
            $attempt = $this->checkout()->open((int)$attempt->id, Router::url('/', true));
            if ($attempt->status === 'fulfilled') {
                return $this->redirect(
                    '/checkout/success?session_id=' . rawurlencode($attempt->stripe_checkout_session_id),
                );
            }
            if ($attempt->status !== 'open' || !$attempt->checkout_url) {
                throw new RuntimeException('Checkout is awaiting confirmation.');
            }

            return $this->redirect($attempt->checkout_url);
        } catch (Throwable) {
            $this->Flash->error(
                'Checkout could not proceed. Review stock and prices below. '
                . 'An existing payment may still be processing; do not pay twice.',
            );

            return $this->redirect('/checkout/review');
        }
    }

    /** Confirm payment and acknowledge only the purchased cart snapshot. */
    public function success(): ?Response
    {
        $this->request->allowMethod(['get']);
        $customer = $this->customer();
        if (!$customer) {
            return $this->login();
        }
        $sessionId = $this->request->getQuery('session_id');
        $attempt = is_string($sessionId) ? $this->fetchTable('CheckoutSessions')->find()->where([
            'stripe_checkout_session_id' => $sessionId, 'customer_id' => $customer->id,
        ])->first() : null;
        if (!$attempt) {
            $this->Flash->info('We could not identify this payment return. Check My orders before paying again.');

            return $this->redirect('/orders');
        }

        return $this->confirmAttempt($attempt, $customer);
    }

    /** Resolve the owned payment from a stable path, without browser query parameters. */
    public function paymentReturn(string $requestKey): ?Response
    {
        $this->request->allowMethod(['get']);
        $customer = $this->customer();
        if (!$customer) {
            $this->Flash->info('Please log in to view your payment confirmation.');

            return $this->redirect('/login?redirect=' . rawurlencode('/checkout/return/' . $requestKey));
        }
        $attempt = $this->fetchTable('CheckoutSessions')->find()->where([
            'request_key' => $requestKey, 'customer_id' => $customer->id,
        ])->firstOrFail();

        return $this->confirmAttempt($attempt, $customer);
    }

    /** Use server-stored payment identity and the existing verified fulfilment flow. */
    private function confirmAttempt(EntityInterface $attempt, EntityInterface $customer): ?Response
    {
        $this->viewBuilder()->setTemplate('success');
        $sessionId = $attempt->stripe_checkout_session_id;
        try {
            $order = $attempt->status === 'fulfilled'
                ? $this->fetchTable('Orders')->find()->where([
                    'stripe_checkout_session_id' => $sessionId, 'customer_id' => $customer->id,
                ])->firstOrFail()
                : (new PaymentConfirmationService($this->getTableLocator()))->confirm(
                    (new StripeCheckoutService())->retrieveCheckoutSession($sessionId),
                );
            if ($order) {
                $order = $this->fetchTable('Orders')->get($order->id, contain: ['OrderItems']);
                $preserved = $this->cart()->acknowledge(
                    $attempt->request_key ?: $sessionId,
                    json_decode($attempt->cart_json, true, 512, JSON_THROW_ON_ERROR),
                );
                $this->cart()->untrack((int)$attempt->id);
                $this->set(compact('order', 'preserved'));

                return null;
            }
        } catch (Throwable) {
            // Payment might already be paid: never describe this as a failed charge.
        }
        $attempt = $this->fetchTable('CheckoutSessions')->get($attempt->id);
        $this->set('needsReview', $attempt->status === 'review');
        $this->setResponse($this->getResponse()->withStatus(202));

        return null;
    }

    /** Display the cancellation landing page without changing payment state. */
    public function cancel(): void
    {
        $this->request->allowMethod(['get']);
    }

    /** Cancel an owned attempt after confirming its provider state. */
    public function cancelAttempt(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $customer = $this->customer();
        if (!$customer) {
            return $this->login();
        }
        $attempt = $this->fetchTable('CheckoutSessions')->find()->where([
            'id' => $id, 'customer_id' => $customer->id,
        ])->firstOrFail();
        try {
            $order = $this->checkout()->cancel((int)$attempt->id, (int)$customer->id);
            if ($order) {
                return $this->redirect(
                    '/checkout/success?session_id=' . rawurlencode($attempt->stripe_checkout_session_id),
                );
            }
            $this->Flash->success('Checkout cancelled. Your cart has been kept.');
        } catch (Throwable) {
            $this->Flash->error(
                'Cancellation is still being confirmed. Your stock reservation was kept. Do not pay again.',
            );
        }

        return $this->redirect('/checkout/review');
    }

    /** Verify and apply supported provider notifications. */
    public function webhook(): Response
    {
        $this->request->allowMethod(['post']);
        try {
            $event = (new StripeCheckoutService())->verifyWebhook(
                (string)$this->request->getBody(),
                $this->request->getHeaderLine('Stripe-Signature'),
            );
        } catch (Throwable) {
            return $this->json(['received' => false], 400);
        }
        if (
            !in_array($event['type'], [
            'checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired',
            ], true)
        ) {
            return $this->json(['received' => true]);
        }
        if (!is_array($event['data']['object'])) {
            return $this->json(['received' => false], 400);
        }
        try {
            (new PaymentConfirmationService($this->getTableLocator()))->confirm($event['data']['object']);

            return $this->json(['received' => true]);
        } catch (Throwable) {
            // Authenticated events may have arrived during a local outage; Stripe must retry.
            return $this->json(['received' => false], 500);
        }
    }

    /** Return a JSON acknowledgement with the supplied status. */
    private function json(array $body, int $status = 200): Response
    {
        return $this->getResponse()->withStatus($status)->withType('application/json')
            ->withStringBody(json_encode($body, JSON_THROW_ON_ERROR));
    }
}
