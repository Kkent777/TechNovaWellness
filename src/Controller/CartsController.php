<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AddressBookService;
use App\Service\CartQuoteService;
use App\Service\CartService;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\ORM\Table;

class CartsController extends AppController
{
    /** Permit visitors to build a session cart before login. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['index', 'add', 'update', 'remove']);
    }

    /** Return the cart service for this session. */
    protected function cart(): CartService
    {
        return new CartService($this->request->getSession());
    }

    /** Return the product table. */
    protected function products(): Table
    {
        return $this->fetchTable('Products');
    }

    /** Return current server-authoritative cart details. */
    protected function details(): array
    {
        $cart = $this->cart();

        return (new CartQuoteService($this->products()))->quote($cart->quantities(), $cart->versions());
    }

    /** Display the current cart. */
    public function index(): void
    {
        $shippingAddress = null;
        $session = $this->request->getSession();
        $identity = $this->request->getAttribute('identity');
        $id = (int)$session->read('Auth.customer_id');
        if (
            $session->read('Auth.role') === 'customer' && $identity && $id > 0
            && (int)$identity->getIdentifier() === $id
        ) {
            $customers = $this->fetchTable('Customers');
            $customer = $customers->find('active')->where(['Customers.id' => $id])->first();
            if ($customer) {
                $this->reconcileCart($id);
                $shippingAddress = (new AddressBookService($customers, $this->fetchTable('CustomerAddresses')))
                    ->selected($customer);
            }
        }
        $this->set('cart', $this->details());
        $this->set(compact('shippingAddress'));
    }

    /** Apply only committed orders belonging to the signed-in account. */
    private function reconcileCart(int $customerId): void
    {
        $cart = $this->cart();
        foreach ($cart->pending() as $id) {
            $attempt = $this->fetchTable('CheckoutSessions')->find()->where([
                'id' => $id, 'customer_id' => $customerId,
            ])->first();
            if (!$attempt) {
                continue;
            }
            if (
                $attempt->status === 'fulfilled' && $this->fetchTable('Orders')->exists([
                'stripe_checkout_session_id' => $attempt->stripe_checkout_session_id, 'customer_id' => $customerId,
                ])
            ) {
                $snapshot = json_decode($attempt->cart_json, true);
                if (is_array($snapshot)) {
                    $kept = $cart->acknowledge(
                        $attempt->request_key ?: $attempt->stripe_checkout_session_id,
                        $snapshot,
                    );
                    $this->Flash->success(
                        $kept
                            ? 'Your order is saved. New or changed cart items were kept.'
                            : 'Your order is saved. Purchased cart items were cleared.',
                    );
                    $cart->untrack($id);
                }
            } elseif (in_array($attempt->status, ['expired', 'failed'], true)) {
                $cart->untrack($id);
            }
        }
    }

    /** Add an available product to the cart. */
    public function add(int $productId): Response
    {
        $this->request->allowMethod(['post']);
        $product = $this->products()->find()
            ->where(['id' => $productId, 'status' => 'active'])
            ->first();
        $quantity = self::quantity($this->request->getData('quantity', 1));
        $current = $this->cart()->quantities()[$productId] ?? 0;

        if (!$product) {
            $this->Flash->error('That product is no longer available.');
        } elseif ($quantity === null || $quantity === 0) {
            $this->Flash->error('Enter a positive whole-number quantity.');
        } elseif ($quantity > max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity) - $current) {
            $this->Flash->error('Requested quantity is unavailable.');
        } else {
            $this->cart()->add($productId, $quantity);
            $this->Flash->success('Added to cart.');
        }

        return $this->redirect('/cart');
    }

    /** Update or remove a cart quantity. */
    public function update(int $productId): Response
    {
        $this->request->allowMethod(['post']);
        $quantity = self::quantity($this->request->getData('quantity'));
        $product = $this->products()->find()
            ->where(['id' => $productId, 'status' => 'active'])
            ->first();

        $error = null;
        $message = 'Cart updated.';
        if ($quantity === 0) {
            $this->cart()->remove($productId);
            $message = 'Product removed from cart.';
        } elseif ($quantity === null) {
            $error = 'Enter a whole-number quantity.';
        } elseif (!$product) {
            $error = 'That product is no longer available. Remove it from your cart.';
        } elseif ($quantity > max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity)) {
            $error = 'Quantity exceeds available stock.';
        } else {
            $this->cart()->set($productId, (int)$quantity);
        }

        if ($this->request->is('ajax')) {
            $cart = $this->details();
            $cart['item_count'] = $this->cart()->itemCount();
            foreach ($cart['items'] as &$line) {
                unset($line['product'], $line['cart_version']);
            }
            unset($line);
            unset($cart['fingerprint']);

            return $this->response->withStatus($error === null ? 200 : 422)
                ->withType('application/json')->withStringBody(json_encode([
                    'ok' => $error === null, 'message' => $error ?? $message, 'cart' => $cart,
                ], JSON_THROW_ON_ERROR));
        }
        if ($error !== null) {
            $this->Flash->error($error);
        } else {
            $this->Flash->success($message);
        }

        return $this->redirect('/cart');
    }

    /** Remove one product from the cart. */
    public function remove(int $productId): Response
    {
        $this->request->allowMethod(['post']);
        $this->cart()->remove($productId);
        $this->Flash->success('Product removed from cart.');

        return $this->redirect('/cart');
    }

    /** Parse form quantities without accepting booleans, fractions or overflow. */
    private static function quantity(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }
        if (!is_string($value) || !preg_match('/^(0|[1-9][0-9]*)$/D', $value)) {
            return null;
        }
        $quantity = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $quantity === false ? null : $quantity;
    }
}
