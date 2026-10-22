<?php
use App\Service\OrderTrackingService;
$states = ['unconfirmed', 'processing', 'shipped', 'delivered', 'new', 'processed'];
$state = in_array($status, $states, true) ? $status : 'unconfirmed';
$label = OrderTrackingService::LABELS[$state] ?? ucfirst($state);
?>
<span class="status-pill status-pill--<?= h($state) ?>">
    <?= $this->element('status_icon', ['status' => $state]) ?>
    <?= h($label) ?>
</span>
