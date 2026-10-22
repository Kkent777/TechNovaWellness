<?php if ($order->payment_status === 'paid' && in_array($order->fulfilment_status, ['shipped', 'delivered'], true)) : ?>
<div class="order-delivery-update" role="group" aria-label="Delivery update">
    <span class="order-delivery-update__icon">
        <?= $this->element('status_icon', ['status' => $order->fulfilment_status]) ?>
    </span>
    <div>
        <p><strong><?= $order->fulfilment_status === 'delivered' ? 'Your order has arrived' : 'Your order is on its way' ?></strong></p>
        <p><?= $order->fulfilment_status === 'delivered'
            ? 'You can now review your purchased products.'
            : 'Track your order for the latest delivery details.' ?></p>
        <?php if ($order->tracking_updated_at) : ?>
            <p class="order-delivery-update__details">
                Updated <time datetime="<?= h($order->tracking_updated_at->format(DATE_ATOM)) ?>">
                    <?= h($this->AustralianDate->format($order->tracking_updated_at)) ?>
                </time>
            </p>
        <?php endif; ?>
        <?php if ($order->tracking_number) : ?>
            <p class="order-delivery-update__details"><?= h($order->carrier) ?> · <?= h($order->tracking_number) ?></p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
