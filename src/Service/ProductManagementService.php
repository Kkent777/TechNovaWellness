<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Exception\ConflictException;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;

/** Product administration and auditable stock changes. */
class ProductManagementService
{
    public const MAX_STOCK = 1000000;

    /** Share ORM tables and transactions with the application request. */
    public function __construct(private LocatorInterface $tables)
    {
    }

    /** Create a product and its opening stock history in one transaction. */
    public function create(array $input, int $adminId, ?string $storedImage = null): object
    {
        $fields = $this->productFields($input);
        $quantity = $this->nonNegativeInt($input['stock_quantity'] ?? null, 'Enter a valid opening stock quantity.');
        $reason = $this->text($input['stock_reason'] ?? null, 500, true, 'Enter a reason for opening stock.');
        $this->validImage($storedImage);
        $products = $this->tables->get('Products');

        return $products->getConnection()->transactional(function () use (
            $products,
            $fields,
            $quantity,
            $reason,
            $adminId,
            $storedImage,
        ): object {
            $this->assertAdmin($adminId);
            $product = $products->newEmptyEntity();
            $product->patch($fields + [
                'stock_quantity' => $quantity, 'reserved_quantity' => 0,
                'inventory_version' => 0, 'image_path' => $storedImage,
            ], ['guard' => false]);
            $products->saveOrFail($product);
            $this->audit((int)$product->id, $adminId, 0, $quantity, $reason);

            return $product;
        });
    }

    /** Update only catalogue fields, retaining the existing image if none is uploaded. */
    public function update(int $productId, array $input, int $adminId, ?string $storedImage = null): object
    {
        $fields = $this->productFields($input);
        $this->validImage($storedImage);
        $products = $this->tables->get('Products');

        return $products->getConnection()->transactional(function () use (
            $products,
            $productId,
            $fields,
            $adminId,
            $storedImage,
        ): object {
            $this->assertAdmin($adminId);
            $product = $products->find()->where(['id' => $productId])->epilog('FOR UPDATE')->firstOrFail();
            if ($storedImage !== null) {
                $fields['image_path'] = $storedImage;
            }
            $product->patch($fields, ['guard' => false]);
            $products->saveOrFail($product);

            return $product;
        });
    }

    /** Change stock without undercutting active checkout reservations. */
    public function adjustStock(
        int $productId,
        mixed $delta,
        mixed $expectedStock,
        mixed $expectedVersion,
        mixed $reason,
        int $adminId,
    ): object {
        $change = $this->signedInt($delta);
        if ($change === 0) {
            throw new InvalidArgumentException('Enter a non-zero stock adjustment.');
        }
        $expected = $this->nonNegativeInt(
            $expectedStock,
            'Reload the product and try again.',
        );
        $version = $this->nonNegativeInt($expectedVersion, 'Reload the product and try again.');
        $why = $this->text($reason, 500, true, 'Enter a reason for this adjustment.');
        $products = $this->tables->get('Products');

        return $products->getConnection()->transactional(function () use (
            $products,
            $productId,
            $change,
            $expected,
            $version,
            $why,
            $adminId,
        ): object {
            $this->assertAdmin($adminId);
            $product = $products->find()->where(['id' => $productId])->epilog('FOR UPDATE')->firstOrFail();
            $before = (int)$product->stock_quantity;
            $after = $before + $change;
            if ($before !== $expected || (int)$product->inventory_version !== $version) {
                throw new ConflictException(
                    'Stock changed since this page loaded. Review the current quantity and try again.',
                );
            }
            if ($after < (int)$product->reserved_quantity || $after < 0 || $after > self::MAX_STOCK) {
                throw new ConflictException(
                    'The adjustment would exceed the allowed range or reduce stock reserved for payment.',
                );
            }
            $affected = $products->getConnection()->execute(
                'UPDATE products SET stock_quantity = :after, inventory_version = inventory_version + 1'
                . ' WHERE id = :id AND stock_quantity = :before AND inventory_version = :version'
                . ' AND reserved_quantity <= :after',
                ['after' => $after, 'id' => $productId, 'before' => $before, 'version' => $version],
            )->rowCount();
            if ($affected !== 1) {
                throw new ConflictException(
                    'Stock changed since this page loaded. Review the current quantity and try again.',
                );
            }
            $this->audit($productId, $adminId, $before, $after, $why);

            return $products->get($productId);
        });
    }

    /** Validate the catalogue fields accepted from an administrator form. */
    private function productFields(array $input): array
    {
        $name = $this->text($input['name'] ?? null, 180, true, 'Enter a product name.');
        $short = $this->text($input['short_description'] ?? '', 1000, false, 'Enter a valid short description.');
        $description = $this->text(
            $input['description'] ?? null,
            20000,
            true,
            'Enter a detailed description of up to 20,000 characters.',
        );
        if (strlen($description) > 65535) {
            throw new InvalidArgumentException(
                'The detailed description exceeds 65,535 bytes. Shorten it, especially emoji or other multibyte text.',
            );
        }
        $price = $input['price'] ?? null;
        if (!is_string($price)) {
            throw new InvalidArgumentException('Enter a valid price.');
        }
        $cents = Money::toCents($price);
        if ($cents < 1) {
            throw new InvalidArgumentException('Price must be greater than zero.');
        }
        $status = $input['status'] ?? null;
        if (!is_string($status) || !in_array($status, ['active', 'inactive'], true)) {
            throw new InvalidArgumentException('Choose an active or inactive status.');
        }

        return ['name' => $name, 'short_description' => $short ?: null,
            'description' => $description, 'price' => Money::toDecimal($cents), 'status' => $status];
    }

    /** Reject nested, empty and control-character input. */
    private function text(mixed $value, int $max, bool $required, string $message): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException($message);
        }
        $value = trim($value);
        if (
            ($required && $value === '')
            || mb_strlen($value) > $max
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)
        ) {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }

    /** Parse a bounded, non-negative whole number. */
    private function nonNegativeInt(mixed $value, string $message): int
    {
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException($message);
        }
        $raw = (string)$value;
        if (!preg_match('/^(0|[1-9][0-9]{0,6})$/D', $raw) || (int)$raw > self::MAX_STOCK) {
            throw new InvalidArgumentException($message);
        }

        return (int)$raw;
    }

    /** Parse a bounded, signed, non-zero adjustment. */
    private function signedInt(mixed $value): int
    {
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException('Enter a valid stock adjustment.');
        }
        $raw = (string)$value;
        if (!preg_match('/^-?[1-9][0-9]{0,6}$/D', $raw) || abs((int)$raw) > self::MAX_STOCK) {
            throw new InvalidArgumentException('Enter a valid stock adjustment.');
        }

        return (int)$raw;
    }

    /** Accept only server-generated managed asset paths. */
    private function validImage(?string $path): void
    {
        if ($path !== null && !preg_match('#\A/img/uploads/[a-f0-9]{32,64}\.webp\z#D', $path)) {
            throw new InvalidArgumentException('Choose a valid product image.');
        }
    }

    /** Recheck the administrator inside the write transaction. */
    private function assertAdmin(int $adminId): void
    {
        if (!$this->tables->get('Admins')->exists(['id' => $adminId, 'active' => true])) {
            throw new InvalidArgumentException('An active administrator is required.');
        }
    }

    /** Insert the stock transition in the same transaction as the product. */
    private function audit(int $productId, int $adminId, int $before, int $after, string $reason): void
    {
        $adjustments = $this->tables->get('InventoryAdjustments');
        $event = $adjustments->newEmptyEntity();
        $event->patch(['product_id' => $productId, 'admin_id' => $adminId,
            'quantity_before' => $before, 'delta' => $after - $before,
            'quantity_after' => $after, 'reason' => $reason, 'created' => DateTime::now()], ['guard' => false]);
        $adjustments->saveOrFail($event);
    }
}
