<?php $this->assign('title', 'Moderate reviews'); ?>
<section class="section"><div class="container">
    <h1>Product reviews</h1>
    <?php if ($reviews->items()->isEmpty()) : ?>
        <p>No reviews yet.</p>
    <?php endif; ?>
    <?php foreach ($reviews as $review) : ?>
        <article class="panel review-card">
            <h2><?= h($review->product->name ?? 'Product #' . $review->product_id) ?></h2>
            <p><strong><?= h((string)$review->rating) ?>/5</strong> · Verified purchase</p>
            <?= $this->element('review_visibility', ['status' => $review->status, 'productAvailable' => ($review->product->status ?? null) === 'active']) ?>
            <?php if (trim((string)$review->body) !== '') : ?>
                <div class="prose-text"><?= $this->PlainText->block($review->body) ?></div>
            <?php endif; ?>
            <p>Submitted <?= h($this->AustralianDate->format($review->created, '')) ?></p>
            <div class="review-actions">
            <?php foreach (['approved' => 'Approve', 'hidden' => 'Hide'] as $status => $label) : ?>
                <?= $this->Form->create(null, ['url' => '/admin/reviews/' . $review->id . '/moderate']) ?>
                    <?= $this->Form->hidden('status', ['value' => $status]) ?>
                    <?= $this->Form->hidden('version', ['value' => (string)$review->moderation_version]) ?>
                    <?= $this->Form->button($review->status === $status ? ($status === 'approved' ? 'Already published' : 'Already hidden') : $label, ['disabled' => $review->status === $status]) ?>
                <?= $this->Form->end() ?>
            <?php endforeach; ?>
                <?php if (($review->product->status ?? null) === 'active') : ?>
                <?= $this->Html->link('View product reviews', '/products/' . $review->product_id . '/reviews#product-reviews-heading', ['class' => 'review-product-link']) ?>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if ($this->Paginator->total() > 1) : ?>
    <nav aria-label="Review pages"><ul class="order-pagination">
        <?= $this->Paginator->prev('Previous') ?>
        <?= $this->Paginator->numbers() ?>
        <?= $this->Paginator->next('Next') ?>
    </ul></nav>
    <?php endif; ?>
</div></section>
