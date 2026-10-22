<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\OrderNotificationService;
use App\Service\OrderSearch;
use App\Service\OrderTrackingService;
use App\Service\PageContext;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Response;
use InvalidArgumentException;

class OrdersController extends AdminAreaController
{
    /** List confirmed orders newest first, without loading customer credentials. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $query = $this->Orders->find()->contain(['Customers' => function ($query) {
            return $query->select(['id', 'email']);
        }])->orderBy(['Orders.created' => 'DESC', 'Orders.id' => 'DESC']);
        $this->set(OrderSearch::apply($query, $this->request->getQueryParams(), true));
        $this->set('orders', $this->paginate($query, ['limit' => 20, 'maxLimit' => 20]));
    }

    /** Display immutable purchase snapshots alongside editable delivery progress. */
    public function view(int $id): void
    {
        $this->request->allowMethod(['get']);
        $order = $this->Orders->get($id, contain: [
            'Customers' => function ($query) {
                return $query->select(['id', 'email']);
            },
            'OrderItems',
        ]);
        $this->set(compact('order'));
    }

    /** Display delivery history and accept protected delivery updates from active administrators. */
    public function tracking(int $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        if ($this->request->is('post')) {
            try {
                $eventId = (new OrderTrackingService($this->getTableLocator()))->update(
                    $id,
                    (int)$this->request->getSession()->read('Auth.id'),
                    (array)$this->request->getData(),
                );
                $result = $eventId ? (new OrderNotificationService($this->getTableLocator()))->send($id, $eventId)
                    : OrderNotificationService::SENT;
                if (in_array($result, [OrderNotificationService::UNCERTAIN, OrderNotificationService::SENDING], true)) {
                    $this->Flash->error(
                        'Delivery status saved. We could not confirm whether the email was sent. '
                        . 'Check the customer’s inbox before sending again.',
                        ['key' => 'orderNotification_' . $id, 'clear' => true],
                    );
                } elseif ($result === OrderNotificationService::FAILED) {
                    $this->Flash->error(
                        'Delivery status saved. The email was not sent. Open Manage tracking to retry.',
                        ['key' => 'orderNotification_' . $id, 'clear' => true],
                    );
                } else {
                    $this->Flash->success('Delivery details updated.');
                }

                return $this->redirect('/admin/orders/' . $id
                    . PageContext::suffix($this->request->getQueryParams()));
            } catch (InvalidArgumentException | ConflictException $exception) {
                $status = $exception instanceof ConflictException ? 409 : 422;
                $this->setResponse($this->getResponse()->withStatus($status));
                $this->set('trackingError', $exception->getMessage());
            }
        }
        $order = $this->Orders->get($id);
        $emailUpdate = $this->fetchTable('OrderUpdates')->find()->where(['order_id' => $id])
            ->orderByDesc('id')->first();
        $updates = $this->paginate(
            $this->fetchTable('OrderUpdates')->find()
                ->where(['OrderUpdates.order_id' => $order->id])
                ->orderBy(['OrderUpdates.created' => 'DESC', 'OrderUpdates.id' => 'DESC']),
            ['limit' => 10, 'maxLimit' => 10, 'scope' => 'history', 'sortableFields' => []],
        );
        $this->set(compact('order', 'updates', 'emailUpdate'));

        return null;
    }

    /** Retry only the order's latest notification through a protected administrator action. */
    public function sendNotification(int $id, int $eventId): Response
    {
        $this->request->allowMethod(['post']);
        $result = (new OrderNotificationService($this->getTableLocator()))->send(
            $id,
            $eventId,
            $this->request->getData('confirm_resend') === '1',
        );
        if ($result === OrderNotificationService::SENT) {
            $this->Flash->success('Customer email sent.', ['key' => 'orderNotification_' . $id, 'clear' => true]);
        } elseif (in_array($result, [OrderNotificationService::UNCERTAIN, OrderNotificationService::SENDING], true)) {
            $this->Flash->error(
                'We could not confirm whether the email was sent. Check the customer’s inbox before sending again.',
                ['key' => 'orderNotification_' . $id, 'clear' => true],
            );
        } else {
            $this->Flash->error(
                'Email could not be sent. Check the mail settings, or wait five minutes if a send is in progress.',
                ['key' => 'orderNotification_' . $id, 'clear' => true],
            );
        }

        return $this->redirect('/admin/orders/' . $id . '/tracking'
            . PageContext::suffix($this->request->getQueryParams()));
    }
}
