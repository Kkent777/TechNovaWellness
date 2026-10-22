<?php $this->assign('title', 'Review your purchase'); ?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/orders/' . $orderId . '/reviews' . \App\Service\PageContext::suffix($this->request->getQueryParams()), 'label' => 'Back to purchased products']) ?>
    <h1>Review your purchase</h1>
    <p>Verified paid purchase: <?= h($item->product_name ?: 'Product #' . $item->product_id) ?>.</p>
    <?php if ($existing) : ?>
        <p>You have already reviewed this product.</p>
        <?= $this->element('review_visibility', ['status' => $existing->status, 'productAvailable' => $productAvailable]) ?>
        <p><strong>Your rating:</strong> <?= h((string)$existing->rating) ?>/5</p>
        <?php if (trim((string)$existing->body) !== '') : ?>
            <div class="panel">
                <h2>Your comment</h2>
                <div class="prose-text"><?= $this->PlainText->block($existing->body) ?></div>
            </div>
        <?php endif; ?>
    <?php else : ?>
        <p>Your rating and optional comment will appear on the product page after administrator approval.</p>
        <?= $this->Form->create(null, ['url' => '/orders/' . $orderId . '/items/' . $item->id . '/review' . \App\Service\PageContext::suffix($this->request->getQueryParams())]) ?>
            <?= $this->Form->control('rating', ['type' => 'select', 'label' => 'Rating',
                'options' => [1 => '1 star', 2 => '2 stars', 3 => '3 stars', 4 => '4 stars', 5 => '5 stars'],
                'empty' => 'Choose a rating', 'value' => $formRating, 'required' => true]) ?>
            <?= $this->Form->control('body', ['type' => 'textarea', 'label' => 'Comment (optional)',
                'maxlength' => 2000, 'value' => $formBody, 'required' => false, 'aria-describedby' => 'text-spacing-hint']) ?>
            <?= $this->element('text_spacing_hint') ?>
            <?= $this->Form->button('Submit review') ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
</div></section>
