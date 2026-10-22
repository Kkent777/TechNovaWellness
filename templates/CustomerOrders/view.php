<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
$this->assign('title', 'Order #' . $order->id);
?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/orders' . $context, 'label' => 'Back to my orders']) ?>
    <header class="page-heading"><span class="eyebrow">Purchase details</span><h1>Order #<?= h((string)$order->id) ?></h1>
        <p><?= $this->element('status_badge', ['status' => $order->fulfilment_status]) ?></p>
    </header>
    <?= $this->element('order_delivery_update', compact('order')) ?>
    <nav class="page-links" aria-label="Order actions">
        <?= $this->Html->link('Track order', '/orders' . '/' . $order->id . '/tracking' . $context, ['class' => 'button']) ?>
        <?php if ($order->payment_status === 'paid' && in_array($order->fulfilment_status, ['shipped', 'delivered'], true)) : ?>
        <?= $this->Html->link('Review purchased products', '/orders/' . $order->id . '/reviews' . $context, ['class' => 'button button-secondary']) ?>
            <?php if ($order->fulfilment_status === 'shipped') : ?><p>Reviews are available after delivery.</p><?php endif; ?>
        <?php endif; ?>
    </nav>
    <?= $this->element('order_details', compact('order')) ?>
</div></section>
