<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
$this->assign('title', 'Checkout #' . $checkout->id);
?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/admin/checkouts' . $context, 'label' => 'Back to checkout review']) ?>
    <header class="page-heading"><span class="eyebrow">Payment review</span><h1>Checkout #<?= h((string)$checkout->id) ?></h1></header>
    <div class="panel">
        <h2>Checkout details</h2>
        <dl class="order-summary">
            <dt>Customer</dt><dd>#<?= h((string)$checkout->customer_id) ?></dd>
            <dt>Status</dt><dd><?= h(ucfirst((string)$checkout->status)) ?></dd>
            <?php if ($checkout->status === 'expired' && $checkout->failure_code === 'admin_cancelled') : ?>
                <dt>Closure</dt><dd>Cancelled by an administrator after Stripe confirmed the checkout was unpaid and expired.</dd>
            <?php endif; ?>
            <dt>Stock reservation</dt><dd><?= h(ucfirst((string)$checkout->reservation_status)) ?></dd>
            <dt>Total</dt><dd><?= h(strtoupper((string)$checkout->currency)) ?> $<?= number_format((float)$checkout->total_amount, 2) ?></dd>
            <dt>Started</dt><dd><?= h($this->AustralianDate->format($checkout->created, 'Unavailable')) ?></dd>
            <dt>Completed</dt><dd><?= h($this->AustralianDate->format($checkout->completed_at, 'Unavailable')) ?></dd>
        </dl>
    </div>
    <div class="panel">
        <h2>Verify payment</h2>
        <p>Check the existing Stripe Test payment. An order is recorded only after Stripe confirms payment and all checkout details match.</p>
        <?php if ($canCheck) : ?>
            <?= $this->Form->create(null, ['url' => '/admin/checkouts/' . $checkout->id . '/check' . $context]) ?>
                <?= $this->Form->button('Check payment status', ['class' => 'button']) ?>
            <?= $this->Form->end() ?>
        <?php elseif (in_array($checkout->status, ['fulfilled', 'expired', 'failed'], true)) : ?>
            <p>This checkout is closed. Its saved details are retained.</p>
        <?php else : ?>
            <p>No existing payment session is available. Check the Stripe Test dashboard before taking further action. This page will not start a new payment or release reserved stock without confirmation.</p>
        <?php endif; ?>
    </div>
    <?php if ($canCancel || $checkout->status === 'processing') : ?>
        <div class="panel">
            <h2><?= $canCancel ? 'Cancel unpaid checkout' : 'Cancellation unavailable' ?></h2>
            <?php if ($canCancel) : ?>
                <p>Close an unpaid checkout so the customer can try again. Stripe is checked first. Reserved stock is released only after Stripe confirms closure. A paid order cannot be cancelled here.</p>
                <?= $this->Form->postLink('Cancel unpaid checkout', '/admin/checkouts/' . $checkout->id . '/cancel' . $context, [
                    'class' => 'button danger',
                    'confirm' => 'Cancel this unpaid checkout? Stock will be released only after Stripe confirms it is closed. Paid or processing payments will not be cancelled.',
                ]) ?>
            <?php else : ?>
                <p>Payment is processing. Cancellation is unavailable while the payment result is pending. Use Check payment status above; its stock reservation will be kept.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div></section>
