<?php
use App\Service\OrderTrackingService;
$allowed = match ($order->fulfilment_status) {
    'unconfirmed' => ['processing'],
    'processing' => ['processing', 'shipped'],
    'shipped' => ['shipped', 'delivered'],
    default => [],
};
?>
<?php if (isset($trackingError)) : ?>
    <div role="alert" class="message error"><?= h($trackingError) ?> The current saved details are shown below.</div>
<?php endif; ?>
<?php if ($allowed) : ?>
<section class="tracking-editor" aria-labelledby="update-delivery">
    <h2 id="update-delivery">Update delivery</h2>
    <p>Confirm processing, record dispatch, then mark delivery complete. Carrier and tracking number are required for dispatch.</p>
    <?= $this->Form->create(null, ['url' => '/admin/orders/' . $order->id . '/tracking' . \App\Service\PageContext::suffix($this->getRequest()->getQueryParams())]) ?>
        <?= $this->Form->hidden('tracking_version', ['value' => $order->tracking_version]) ?>
        <?= $this->Form->control('fulfilment_status', [
            'label' => 'Delivery status', 'type' => 'select',
            'options' => array_intersect_key(OrderTrackingService::LABELS, array_flip($allowed)),
            'value' => $order->fulfilment_status, 'required' => true,
        ]) ?>
        <?= $this->Form->control('carrier', [
            'label' => 'Carrier', 'value' => $order->carrier, 'maxlength' => 80,
        ]) ?>
        <?= $this->Form->control('tracking_number', [
            'label' => 'Tracking number', 'value' => $order->tracking_number, 'maxlength' => 100,
        ]) ?>
        <?= $this->Form->button('Save delivery update') ?>
    <?= $this->Form->end() ?>
</section>
<?php else : ?>
    <p>Delivery is complete. Its tracking history is retained.</p>
<?php endif; ?>
