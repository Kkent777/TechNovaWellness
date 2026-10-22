<?php
use App\Service\PageContext;
$query = PageContext::query($this->getRequest()->getQueryParams());
$context = PageContext::suffix($query);
$this->Paginator->options(['url' => ['controller' => 'CustomerOrders', 'action' => 'tracking', $order->id, '?' => $query]]);
$this->assign('title', 'Tracking for order #' . $order->id);
?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/orders' . '/' . $order->id . $context, 'label' => 'Back to order']) ?>
    <header class="page-heading"><span class="eyebrow">Delivery</span><h1>Tracking for order #<?= h((string)$order->id) ?></h1></header>
    <?= $this->element('order_tracking', compact('order', 'updates')) ?>
    <?php if ($this->Paginator->total() > 1) : ?>
        <nav aria-label="Delivery update pages"><ul class="order-pagination"><?= $this->Paginator->prev('Previous') ?> <?= $this->Paginator->numbers() ?> <?= $this->Paginator->next('Next') ?></ul></nav>
    <?php endif; ?>
</div></section>
