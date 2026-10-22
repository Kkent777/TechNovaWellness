<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
$this->assign('title', 'Reviews for order #' . $order->id);
?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/orders/' . $order->id . $context, 'label' => 'Back to order']) ?>
    <header class="page-heading"><span class="eyebrow">Your purchase</span><h1>Reviews for order #<?= h((string)$order->id) ?></h1></header>
    <h2>Review purchased products</h2>
    <p>Rate products from your paid, delivered orders, with an optional comment. One review is allowed per product.</p>
    <?php if (!$canReviewOrder) : ?>
        <p>New ratings and comments are available after delivery of a paid order.</p>
    <?php endif; ?>
    <?php foreach ($order->order_items as $item) : ?>
        <p><?= h($item->product_name ?: 'Product #' . $item->product_id) ?>:
            <?php if (in_array((int)$item->product_id, $reviewedProductIds, true)) : ?>
                <?= $this->Html->link('View review', '/orders/' . $order->id . '/items/' . $item->id . '/review' . $context) ?>
            <?php elseif ($canReviewOrder) : ?>
                <?= $this->Html->link('Write review', '/orders/' . $order->id . '/items/' . $item->id . '/review' . $context) ?>
            <?php else : ?>
                <span>Review available after delivery.</span>
            <?php endif; ?>
        </p>
    <?php endforeach; ?>
</div></section>
