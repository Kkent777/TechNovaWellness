<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
$this->assign('title', 'Order #' . $order->id);
?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/admin/orders' . $context, 'label' => 'Back to orders']) ?>
    <header class="page-heading"><span class="eyebrow">Purchase details</span><h1>Order #<?= h((string)$order->id) ?></h1>
        <p><?= $this->element('status_badge', ['status' => $order->fulfilment_status]) ?></p>
    </header>
    <?php $emailResult = $this->Flash->render('orderNotification_' . $order->id); ?>
    <?php if ($emailResult) : ?>
        <section class="order-email-result" aria-labelledby="order-email-result-heading">
            <h2 id="order-email-result-heading">Customer email</h2>
            <?= $emailResult ?>
        </section>
    <?php endif; ?>
    <p>Customer email (current account): <?= h($order->customer?->email ?? 'Unavailable') ?></p>
    <nav class="page-links" aria-label="Order actions">
        <?= $this->Html->link('Manage tracking', '/admin/orders' . '/' . $order->id . '/tracking' . $context, ['class' => 'button']) ?>
    </nav>
    <?= $this->element('order_details', compact('order')) ?>
</div></section>
