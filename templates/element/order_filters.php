<?php
use App\Service\OrderTrackingService;
$admin = $admin ?? false;
?>
<?= $this->Form->create(null, ['type' => 'get', 'class' => 'order-filters']) ?>
    <?= $this->Form->control('q', [
        'label' => $admin ? 'Order number, customer or tracking number' : 'Order or tracking number',
        'value' => $q, 'maxlength' => 100, 'type' => 'search',
    ]) ?>
    <?= $this->Form->control('status', [
        'label' => 'Delivery status', 'type' => 'select', 'empty' => 'All statuses',
        'options' => OrderTrackingService::LABELS, 'value' => $status,
    ]) ?>
    <div class="button-row">
        <?= $this->Form->button('Search orders') ?>
        <?= $this->Html->link('Clear filters', $admin ? '/admin/orders' : '/orders', ['class' => 'button button-secondary']) ?>
    </div>
<?= $this->Form->end() ?>
