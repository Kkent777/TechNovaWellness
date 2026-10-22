<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
$this->assign('title', 'My orders'); ?>
<section class="section"><div class="container">
<header class="page-heading"><span class="eyebrow">Your purchases</span><h1>My orders</h1><p>Your confirmed orders, newest first, with 20 orders per page.</p></header>
<?= $this->element('order_filters', ['q' => $q, 'status' => $status, 'admin' => false]) ?>
<?php if ($orders->items()->isEmpty()) : ?>
    <?php if ($q !== '' || $status !== '') : ?>
        <div class="empty"><h2>No matching orders</h2><p>Try another search or clear the filters.</p></div>
    <?php else : ?>
    <div class="empty"><h2>No confirmed orders yet</h2><p>Your orders appear after payment is confirmed.</p><?= $this->Html->link('Browse products', '/products', ['class' => 'button']) ?></div>
<?php endif; ?>
<?php else : ?>
<div class="order-list">
<?php foreach ($orders as $order) : ?>
    <article class="order-card" aria-labelledby="order-<?= h((string)$order->id) ?>">
        <header class="order-card__meta">
            <div><span class="eyebrow">Confirmed purchase</span><h2 id="order-<?= h((string)$order->id) ?>">Order #<?= h((string)$order->id) ?></h2>
                <p><?= h($this->AustralianDate->format($order->created, 'Date unavailable')) ?></p></div>
            <?= $this->element('status_badge', ['status' => $order->fulfilment_status]) ?>
        </header>
        <p><strong><?= h(strtoupper((string)($order->currency ?: 'AUD'))) ?> $<?= number_format((float)$order->total_amount, 2) ?></strong> · <?= h(ucfirst((string)$order->payment_status)) ?></p>
        <?= $this->element('order_delivery_update', compact('order')) ?>
        <nav class="page-links" aria-label="Actions for order #<?= h((string)$order->id) ?>">
            <?= $this->Html->link('View order #' . $order->id, '/orders/' . $order->id . $context, ['class' => 'button small']) ?>
            <?= $this->Html->link('Track order', '/orders/' . $order->id . '/tracking' . $context, ['class' => 'button button-secondary small']) ?>
            <?php if ($order->payment_status === 'paid' && $order->fulfilment_status === 'delivered') : ?>
                <?= $this->Html->link(
                    'Review purchased products',
                    '/orders/' . $order->id . '/reviews' . $context,
                    ['class' => 'button button-secondary small'],
                ) ?>
            <?php endif; ?>
        </nav>
    </article>
<?php endforeach; ?>
</div>
<?php if ($this->Paginator->total() > 1) : ?>
<nav aria-label="My order pages"><ul class="order-pagination"><?= $this->Paginator->prev('Previous') ?> <?= $this->Paginator->numbers() ?> <?= $this->Paginator->next('Next') ?></ul></nav>
<?php endif; ?>
<?php endif; ?>
</div></section>
