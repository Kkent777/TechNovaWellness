<?php
use App\Service\OrderTrackingService;
$updates = $updates ?? $order->order_updates;
$hasUpdates = $updates instanceof \Cake\Datasource\Paging\PaginatedInterface
    ? !$updates->items()->isEmpty() : !empty($updates);
$status = (string)$order->fulfilment_status;
$steps = ['processing' => ['Processing', 'We’re preparing your order'],
    'shipped' => ['Shipped', 'Your order is on its way'], 'delivered' => ['Delivered', 'Your order has arrived']];
$current = array_search($status, array_keys($steps), true);
?>
<section class="order-tracking" aria-labelledby="delivery-progress">
    <p class="tracking-caption">Delivery progress</p>
    <h2 id="delivery-progress"><?= h(OrderTrackingService::LABELS[$status] ?? 'Awaiting update') ?></h2>
    <?php if ($status === 'unconfirmed') : ?>
        <p>This historical order has no recorded delivery progress yet. Our team will confirm its status.</p>
    <?php endif; ?>
    <ol class="tracking-steps">
        <?php foreach ($steps as $key => [$label, $description]) : ?>
            <?php $reached = $current !== false && array_search($key, array_keys($steps), true) <= $current; ?>
            <li class="<?= $reached ? 'is-reached' : '' ?>" <?= $key === $status ? 'aria-current="step"' : '' ?>>
                <span class="tracking-step-marker"><?= $this->element('status_icon', ['status' => $key]) ?></span>
                <strong><?= h($label) ?></strong><span class="tracking-step-description"><?= h($description) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if ($order->carrier || $order->tracking_number) : ?>
        <dl class="tracking-details">
            <dt>Carrier</dt><dd><?= h($order->carrier ?? 'Not provided') ?></dd>
            <dt>Tracking number</dt><dd><?= h($order->tracking_number ?? 'Not provided') ?></dd>
        </dl>
        <p class="required-note">Use this number on the carrier’s website. Progress here is updated by our team.</p>
    <?php endif; ?>
    <?php if ($order->tracking_updated_at) : ?>
        <p>Last updated: <?= h($this->AustralianDate->format($order->tracking_updated_at)) ?></p>
    <?php endif; ?>
    <h3>Updates</h3>
    <?php if (!$hasUpdates) : ?>
        <p>No delivery updates recorded yet.</p>
    <?php else : ?>
        <ol class="tracking-history">
            <?php foreach ($updates as $update) : ?>
                <li>
                    <strong><?= h(OrderTrackingService::LABELS[$update->fulfilment_status] ?? 'Update') ?></strong>
                    <time datetime="<?= h($update->created->format(DATE_ATOM)) ?>">
                        <?= h($this->AustralianDate->format($update->created)) ?>
                    </time>
                    <?php if ($update->tracking_number) : ?>
                        <span><?= h($update->carrier) ?> · <?= h($update->tracking_number) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
