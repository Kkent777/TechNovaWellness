<?php
use App\Service\OrderTrackingService;
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
$this->assign('title', 'Orders'); ?>
<section class="admin-heading"><div class="container">
    <span class="eyebrow">Administration</span><h1>Orders</h1>
    <p>Confirmed paid orders, newest first. Unpaid or abandoned checkouts are not orders. Refresh to see new orders.</p>
</div></section>
<section class="section"><div class="container">
<?= $this->element('order_filters', ['q' => $q, 'status' => $status, 'admin' => true]) ?>
<?php if ($orders->items()->isEmpty()) : ?>
    <?php if ($q !== '' || $status !== '') : ?>
        <div class="empty"><h2>No matching orders</h2><p>Try another search or clear the filters.</p></div>
    <?php else : ?>
    <div class="empty"><h2>No confirmed orders yet</h2><p>Orders appear after server-side payment confirmation.</p></div>
<?php endif; ?>
<?php else : ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Orders table, scroll horizontally on small screens">
    <table><thead><tr><th>Order</th><th>Placed</th><th>Customer email</th><th>Recipient</th><th>Total paid</th><th>Payment</th><th>Delivery</th><th>Details</th></tr></thead><tbody>
    <?php foreach ($orders as $order) : ?>
        <tr><td>#<?= h((string)$order->id) ?></td><td><?= h($this->AustralianDate->format($order->created, 'Unavailable')) ?></td>
        <td><?= h($order->customer?->email ?? 'Unavailable') ?></td>
        <td><?= h(trim($order->shipping_first_name . ' ' . $order->shipping_last_name)) ?></td>
        <td><?= h(strtoupper((string)($order->currency ?: 'AUD'))) ?> $<?= number_format((float)$order->total_amount, 2) ?></td><td><?= h(ucfirst($order->payment_status)) ?></td>
        <td><?= h(OrderTrackingService::LABELS[$order->fulfilment_status] ?? 'Awaiting update') ?></td>
<td><?= $this->Html->link('View order #' . $order->id, '/admin/orders/' . $order->id . $context, ['class' => 'button small']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php if ($this->Paginator->total() > 1) : ?>
    <nav aria-label="Order pages"><ul class="order-pagination"><?= $this->Paginator->prev('Previous') ?> <?= $this->Paginator->numbers() ?> <?= $this->Paginator->next('Next') ?></ul></nav>
    <?php endif; ?>
<?php endif; ?>
</div></section>
