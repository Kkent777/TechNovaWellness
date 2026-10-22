<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Session;
use InvalidArgumentException;

/** Stores product quantities in the current visitor session. */
class CartService
{
    private const SESSION_KEY = 'Commerce.cart';

    /** Create a cart backed by the supplied session. */
    public function __construct(private readonly Session $session)
    {
    }

    /** @return array<int, int> */
    public function quantities(): array
    {
        $quantities = [];
        foreach ((array)$this->session->read(self::SESSION_KEY) as $id => $quantity) {
            if (
                (!is_int($quantity) && !is_string($quantity))
                || (is_string($quantity) && !preg_match('/^[1-9][0-9]*$/D', $quantity))
            ) {
                continue;
            }
            $productId = filter_var($id, FILTER_VALIDATE_INT);
            $normalised = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($productId !== false && $productId > 0 && $normalised !== false && $normalised > 0) {
                $quantities[(int)$productId] = (int)$normalised;
            }
        }

        return $quantities;
    }

    /** Count units rather than distinct products, ignoring malformed session entries. */
    public function itemCount(): int
    {
        $count = 0;
        foreach ($this->quantities() as $quantity) {
            $count += min($quantity, PHP_INT_MAX - $count);
        }

        return $count;
    }

    /** Merge a quantity into the existing product line. */
    public function add(int $productId, int $quantity): void
    {
        if ($quantity < 1 || $productId < 1) {
            throw new InvalidArgumentException('Invalid cart quantity.');
        }
        $current = $this->quantities()[$productId] ?? 0;
        if ($quantity > PHP_INT_MAX - $current) {
            throw new InvalidArgumentException('Cart quantity exceeds the supported range.');
        }
        $this->set($productId, $current + $quantity);
    }

    /** Set a product quantity; zero removes the line. */
    public function set(int $productId, int $quantity): void
    {
        if ($productId < 1 || $quantity < 0) {
            throw new InvalidArgumentException('Invalid cart quantity.');
        }
        $cart = $this->quantities();
        if (($cart[$productId] ?? 0) === $quantity) {
            return;
        }
        $versions = $this->versions();
        if ($quantity === 0) {
            unset($cart[$productId], $versions[$productId]);
        } else {
            $cart[$productId] = $quantity;
            $versions[$productId] = bin2hex(random_bytes(16));
        }
        $this->session->write(self::SESSION_KEY, $cart);
        $this->session->write('Commerce.cart_versions', $versions);
    }

    /** Remove a product line. */
    public function remove(int $productId): void
    {
        $this->set($productId, 0);
    }

    /** Empty the cart after a confirmed order. */
    public function clear(): void
    {
        $this->session->delete(self::SESSION_KEY);
        $this->session->delete('Commerce.cart_versions');
    }

    /** @return array<int, string> */
    public function versions(): array
    {
        $stored = (array)$this->session->read('Commerce.cart_versions');
        $versions = [];
        foreach ($this->quantities() as $id => $quantity) {
            $versions[$id] = is_string($stored[$id] ?? null) && $stored[$id] !== ''
                ? $stored[$id] : bin2hex(random_bytes(16));
        }
        $this->session->write('Commerce.cart_versions', $versions);

        return $versions;
    }

    /** Remove exactly the paid snapshot once; report preserved changed lines. */
    public function acknowledge(string $requestKey, array $snapshot): bool
    {
        $processed = (array)$this->session->read('Commerce.processed_cart_requests');
        if (array_key_exists($requestKey, $processed)) {
            return (bool)$processed[$requestKey];
        }
        $cart = $this->quantities();
        $versions = $this->versions();
        foreach ($snapshot as $line) {
            $id = (int)$line['id'];
            if (!isset($cart[$id])) {
                continue;
            }
            if (
                $cart[$id] === (int)$line['quantity']
                && isset($line['cart_version'])
                && $versions[$id] === $line['cart_version']
            ) {
                $this->remove($id);
            }
        }
        $preserved = $this->quantities() !== [];
        $processed[$requestKey] = $preserved;
        $this->session->write('Commerce.processed_cart_requests', $processed);

        return $preserved;
    }

    /** Remember a pending checkout in this visitor session. */
    public function track(int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Invalid checkout attempt.');
        }
        $this->session->write('Commerce.pending_attempts', array_values(array_unique([...$this->pending(), $id])));
    }

    /** @return array<int> */
    public function pending(): array
    {
        return array_values(array_filter(
            (array)$this->session->read('Commerce.pending_attempts'),
            static fn($id): bool => is_int($id) && $id > 0,
        ));
    }

    /** Forget a completed or expired checkout. */
    public function untrack(int $id): void
    {
        $this->session->write('Commerce.pending_attempts', array_values(array_diff($this->pending(), [$id])));
    }
}
