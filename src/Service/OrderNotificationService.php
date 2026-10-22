<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\Order;
use App\Model\Entity\OrderUpdate;
use Cake\Core\Configure;
use Cake\Http\Exception\ConflictException;
use Cake\I18n\DateTime;
use Cake\Log\Log;
use Cake\Mailer\Mailer;
use Cake\Mailer\Transport\DebugTransport;
use Cake\Mailer\Transport\SmtpTransport;
use Cake\ORM\Locator\LocatorInterface;
use RuntimeException;
use Throwable;

class OrderNotificationService
{
    public const SENT = 'sent';
    public const FAILED = 'failed';
    public const UNCERTAIN = 'uncertain';
    public const SENDING = 'sending';

    /** Keep notification writes on the same connection as order history. */
    public function __construct(private readonly LocatorInterface $tables)
    {
    }

    /** Deliver a committed update to the account owner; never use a form-supplied recipient. */
    public function send(int $orderId, int $eventId, bool $confirmResend = false): string
    {
        $updates = $this->tables->get('OrderUpdates');
        $event = $updates->find()->where(['id' => $eventId, 'order_id' => $orderId])->firstOrFail();
        if ($event->email_sent_at) {
            return self::SENT;
        }
        $connection = $updates->getConnection();
        $now = DateTime::now();
        // Persist the attempt before SMTP. Expired attempts require explicit inbox reconciliation,
        // because a crashed worker or lost SMTP response might already have delivered the message.
        $claimed = $connection->transactional(function () use ($event, $updates, $now, $confirmResend): int {
            $this->currentOrder($event);
            $conditions = ['id' => $event->id, 'email_sent_at IS' => null];
            if ($confirmResend) {
                $conditions['OR'] = ['email_sending_at IS' => null, 'email_sending_at <' => $now->subMinutes(5)];
            } else {
                $conditions['email_sending_at IS'] = null;
            }

            return $updates->updateAll(['email_sending_at' => $now], $conditions);
        });
        if ($claimed !== 1) {
            $fresh = $updates->get($eventId);
            if ($fresh->email_sent_at) {
                return self::SENT;
            }

            return $fresh->email_sending_at < $now->subMinutes(5) ? self::UNCERTAIN : self::SENDING;
        }
        $attempted = false;
        try {
            return $connection->transactional(function () use (
                $event,
                $updates,
                $eventId,
                $orderId,
                &$attempted,
            ): string {
                // Hold the order row through submission so a later delivery update cannot overtake it.
                $order = $this->currentOrder($event);
                $mailer = $this->mailer();
                $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');
                $url = parse_url($baseUrl);
                $test = defined('APP_TESTING') && APP_TESTING === true;
                if (
                    get_class($mailer->getTransport()) === DebugTransport::class
                    || !filter_var(array_key_first($mailer->getFrom()), FILTER_VALIDATE_EMAIL)
                    || !$order->customer?->active || !filter_var($order->customer->email, FILTER_VALIDATE_EMAIL)
                    || !isset($url['host'], $url['scheme']) || isset($url['user']) || isset($url['pass'])
                    || (!$test && $url['scheme'] !== 'https')
                ) {
                    throw new RuntimeException('Order email delivery is not configured.');
                }
                $delivered = $event->fulfilment_status === 'delivered';
                $mailer->setTo($order->customer->email)->setCc([])->setBcc([])
                    ->setSubject('Order #' . $orderId . ($delivered ? ' has arrived' : ' is on its way'))
                    ->setEmailFormat('both')
                    ->setViewVars([
                    'orderId' => $orderId, 'delivered' => $delivered, 'carrier' => $event->carrier,
                    'trackingNumber' => $event->tracking_number,
                    'trackingUrl' => $baseUrl . '/orders/' . $orderId . '/tracking',
                    'reviewUrl' => $baseUrl . '/orders/' . $orderId . '/reviews',
                ]);
                $mailer->viewBuilder()->setTemplate('order_status')->setLayout('order_status');
                $attempted = true;
                $mailer->deliver();
                if (
                    $updates->updateAll(
                        ['email_sent_at' => DateTime::now(), 'email_sending_at' => null],
                        ['id' => $eventId],
                    ) !== 1
                ) {
                    throw new RuntimeException('Could not record email acceptance.');
                }

                return self::SENT;
            });
        } catch (Throwable) {
            if (!$attempted) {
                $updates->updateAll(['email_sending_at' => null], ['id' => $eventId]);
            }
            // Do not log exception messages: SMTP exceptions can contain addresses or credentials.
            Log::error('Order notification failed for order ' . $orderId . ', update ' . $eventId . '.');

            return $attempted ? self::UNCERTAIN : self::FAILED;
        }
    }

    /** Reuse an existing cPanel SMTP profile in this environment without copying its secrets. */
    private function mailer(): Mailer
    {
        $mailer = new Mailer('orderStatus');
        $transport = $mailer->getTransport();
        if (
            get_class($transport) === DebugTransport::class
            && in_array($transport->getConfig('host'), [null, '', 'ssl://'], true)
            && Mailer::getConfig('passwordReset')
        ) {
            $existing = new Mailer('passwordReset');
            if ($existing->getTransport() instanceof SmtpTransport) {
                return $existing;
            }
        }

        return $mailer;
    }

    /** Lock and recheck the latest order state before claiming or submitting email. */
    private function currentOrder(OrderUpdate $event): Order
    {
        $order = $this->tables->get('Orders')->find()->where(['Orders.id' => $event->order_id])
            ->contain(['Customers' => function ($query) {
                return $query->select(['id', 'email', 'active']);
            }])->epilog('FOR UPDATE')->firstOrFail();
        $latest = $this->tables->get('OrderUpdates')->find()->where(['order_id' => $event->order_id])
            ->orderByDesc('id')->firstOrFail();
        if (
            !$event->email_required || $event->id !== $latest->id || $order->payment_status !== 'paid'
            || !in_array($event->fulfilment_status, ['shipped', 'delivered'], true)
            || $event->fulfilment_status !== $order->fulfilment_status
        ) {
            throw new ConflictException('This update has been replaced. Use the latest delivery update.');
        }

        return $order;
    }
}
