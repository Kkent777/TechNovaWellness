<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\OrderSearch;
use App\Service\ReviewService;

class CustomerOrdersController extends CustomerAreaController
{
    /** Paginate this customer's orders, newest first, twenty per page. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $query = $this->fetchTable('Orders')->find()
            ->where(['Orders.customer_id' => $this->currentCustomerId])
            ->orderBy(['Orders.created' => 'DESC', 'Orders.id' => 'DESC']);
        $this->set(OrderSearch::apply($query, $this->request->getQueryParams()));
        $orders = $this->paginate($query, ['limit' => 20, 'maxLimit' => 20]);
        $this->set(compact('orders'));
    }

    /** Scope the lookup by ownership so another customer's id is also a 404. */
    public function view(int $id): void
    {
        $this->request->allowMethod(['get']);
        $order = $this->fetchTable('Orders')->find()
            ->where(['Orders.id' => $id, 'Orders.customer_id' => $this->currentCustomerId])
            ->contain(['OrderItems'])->firstOrFail();
        $this->set(compact('order'));
    }

    /** Paginate delivery updates only after establishing customer ownership. */
    public function tracking(int $id): void
    {
        $this->request->allowMethod(['get']);
        $order = $this->fetchTable('Orders')->find()
            ->where(['Orders.id' => $id, 'Orders.customer_id' => $this->currentCustomerId])->firstOrFail();
        $updates = $this->paginate(
            $this->fetchTable('OrderUpdates')->find()
                ->where(['OrderUpdates.order_id' => $order->id])
                ->orderBy(['OrderUpdates.created' => 'DESC', 'OrderUpdates.id' => 'DESC']),
            ['limit' => 10, 'maxLimit' => 10, 'scope' => 'history', 'sortableFields' => []],
        );
        $this->set(compact('order', 'updates'));
    }

    /** Present eligible purchased-product review entry points on their own page. */
    public function reviews(int $id): void
    {
        $this->request->allowMethod(['get']);
        $order = $this->fetchTable('Orders')->find()
            ->where(['Orders.id' => $id, 'Orders.customer_id' => $this->currentCustomerId])
            ->contain(['OrderItems'])->firstOrFail();
        $productIds = array_unique(array_map(static fn($item): int => (int)$item->product_id, $order->order_items));
        $reviewedProductIds = $productIds ? $this->fetchTable('ProductReviews')->find()
            ->select(['product_id'])->where(['customer_id' => $this->currentCustomerId, 'product_id IN' => $productIds])
            ->all()->extract('product_id')->toList() : [];
        $canReviewOrder = (new ReviewService($this->getTableLocator()))->canReviewOrder($order);
        $this->set(compact('order', 'reviewedProductIds', 'canReviewOrder'));
    }
}
