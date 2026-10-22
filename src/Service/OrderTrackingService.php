<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Exception\ConflictException;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;

class OrderTrackingService
{
    public const LABELS = [
        'unconfirmed' => 'Awaiting update',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
    ];

    /** Use the same locator/connection as the surrounding application or isolated test. */
    public function __construct(private LocatorInterface $tables)
    {
    }

    /** Validate the only mutable fields, then atomically save state and its history. */
    public function update(int $orderId, int $adminId, array $input): ?int
    {
        $status = $this->text($input['fulfilment_status'] ?? null, 20);
        $carrier = $this->text($input['carrier'] ?? '', 80);
        $number = $this->text($input['tracking_number'] ?? '', 100);
        $version = $input['tracking_version'] ?? null;
        if (!is_string($version) || !preg_match('/^(0|[1-9][0-9]{0,8})$/D', $version)) {
            throw new InvalidArgumentException('Reload the order and try again.');
        }
        if (!in_array($status, ['processing', 'shipped', 'delivered'], true)) {
            throw new InvalidArgumentException('Choose a valid delivery status.');
        }
        if (in_array($status, ['shipped', 'delivered'], true) && ($carrier === '' || $number === '')) {
            throw new InvalidArgumentException('Enter both the carrier and tracking number before marking as shipped.');
        }
        $orders = $this->tables->get('Orders');
        $updates = $this->tables->get('OrderUpdates');

        return $orders->getConnection()->transactional(function () use (
            $orders,
            $updates,
            $orderId,
            $adminId,
            $status,
            $carrier,
            $number,
            $version,
        ): ?int {
            if (!$this->tables->get('Admins')->exists(['id' => $adminId, 'active' => true])) {
                throw new InvalidArgumentException('An active administrator is required.');
            }
            $order = $orders->get($orderId);
            if ($order->tracking_version !== (int)$version) {
                throw new ConflictException('This order was updated by someone else. Review the latest details below.');
            }
            $allowed = [
                'unconfirmed' => ['processing'],
                'processing' => ['processing', 'shipped'],
                'shipped' => ['shipped', 'delivered'],
                'delivered' => [],
            ];
            if (
                $order->payment_status !== 'paid'
                || !in_array($status, $allowed[$order->fulfilment_status] ?? [], true)
            ) {
                throw new InvalidArgumentException('Orders must move from processing to shipped, then delivered.');
            }
            if (
                $status === $order->fulfilment_status && $carrier === (string)$order->carrier
                && $number === (string)$order->tracking_number
            ) {
                return null;
            }
            $now = DateTime::now();
            $values = ['fulfilment_status' => $status, 'carrier' => $carrier !== '' ? $carrier : null,
                'tracking_number' => $number !== '' ? $number : null, 'tracking_updated_at' => $now];
            $changed = $orders->updateAll($values + ['tracking_version' => (int)$version + 1], [
                'id' => $orderId, 'tracking_version' => (int)$version,
            ]);
            if ($changed !== 1) {
                throw new ConflictException('This order was updated by someone else. Review the latest details below.');
            }
            $event = $updates->newEmptyEntity();
            $event->patch(['order_id' => $orderId, 'admin_id' => $adminId, 'created' => $now,
                'fulfilment_status' => $status, 'carrier' => $carrier !== '' ? $carrier : null,
                'tracking_number' => $number !== '' ? $number : null,
                'email_required' => in_array($status, ['shipped', 'delivered'], true)], ['guard' => false]);
            $updates->saveOrFail($event);

            return $event->email_required ? (int)$event->id : null;
        });
    }

    /** Reject nested input, overlong text and non-printing characters. */
    private function text(mixed $value, int $limit): string
    {
        if (!is_string($value) || mb_strlen($value) > $limit || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            throw new InvalidArgumentException('Enter valid delivery details within the field limits.');
        }

        return trim($value);
    }
}
