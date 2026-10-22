<?php if ($notices) : ?>
<aside class="container order-status-notices" aria-labelledby="order-status-notices-heading">
    <header class="delivery-notices-heading">
        <h2 id="order-status-notices-heading">Your deliveries</h2>
        <?= $this->Html->link('All orders', '/orders') ?>
    </header>
    <ul class="delivery-notices-list">
    <?php foreach ($notices as $notice) : ?>
        <li class="delivery-notice">
            <span class="delivery-notice-icon"><?= $this->element('status_icon', ['status' => $notice->fulfilment_status]) ?></span>
            <div class="delivery-notice-body">
            <h3><?= $notice->fulfilment_status === 'delivered' ? 'Your order has arrived' : 'Your order is on its way' ?></h3>
            <p class="delivery-notice-meta">Order #<?= h((string)$notice->id) ?>
                <time datetime="<?= h($notice->tracking_updated_at?->format(DATE_ATOM) ?? '') ?>"><?= h($this->AustralianDate->format($notice->tracking_updated_at, '')) ?></time></p>
            <?php if ($notice->tracking_number) : ?>
                <p class="delivery-notice-tracking"><?= h($notice->carrier) ?> <span><?= h($notice->tracking_number) ?></span></p>
            <?php endif; ?>
            </div>
            <div class="delivery-notice-actions">
            <?= $this->Html->link('Track order', '/orders/' . $notice->id . '/tracking', ['class' => 'button button-secondary small']) ?>
            <?php if ($notice->fulfilment_status === 'delivered') : ?>
                <?= $this->Html->link('Review purchased products', '/orders/' . $notice->id . '/reviews') ?>
            <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
    </ul>
</aside>
<?php endif; ?>
