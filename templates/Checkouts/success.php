<?php $this->assign('title', isset($order) ? 'Order confirmed' : 'Payment confirmation'); ?>
<section class="section"><div class="container">
<?php if (isset($order)) : ?>
    <h1>Thank you for your order</h1>
    <p>Order #<?= h((string)$order->id) ?></p>
    <?= $this->element('order_details', compact('order')) ?>
    <p><?= $preserved ? 'Your new or changed cart items have been kept. Please review them before your next checkout.' : 'Your purchased cart items have been cleared.' ?></p>
    <?= $this->Html->link('View order', '/orders/' . $order->id, ['class' => 'button']) ?>
<?php else : ?>
    <div class="panel confirmation-card confirmation-wrap">
    <h1><?= !empty($needsReview) ? 'Your payment needs review' : 'Your payment is being confirmed' ?></h1>
    <p>Your payment may already have succeeded. Do not pay again. Your cart will be updated only after the order is saved.</p>
    <p>Refresh this page to check again, or contact us if confirmation remains pending.</p>
    <?= $this->Html->link('My orders', '/orders', ['class' => 'button']) ?>
    <?= $this->Html->link('Contact support', '/contact', ['class' => 'button secondary']) ?>
    <p>If you contact us, include your checkout date and account email. Never send card details or passwords.</p>
    </div>
<?php endif; ?>
<p><?= $this->Html->link('Return to cart', '/cart') ?></p>
</div></section>
