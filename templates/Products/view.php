<?php $this->assign('title', $product->name); ?>
<section class="section">
    <div class="container"><?= $this->element('back_link', ['url' => '/products' . \App\Service\PageContext::suffix($this->request->getQueryParams()), 'label' => 'Back to all products']) ?></div>
    <div class="container detail-grid product-detail">
        <?php if ($product->image_path) : ?>
            <div class="product-image product-image--detail">
                <?= $this->Html->image($product->image_path, ['alt' => $product->name]) ?>
            </div>
        <?php else : ?>
            <div class="image-placeholder image-placeholder--portrait">
                <strong>Product image</strong><small>Coming soon</small>
            </div>
        <?php endif; ?>
        <div>
            <span class="eyebrow">Wellness shop</span>
            <h1><?= h($product->name) ?></h1>
            <p class="price">AUD $<?= number_format((float)$product->price, 2) ?></p>
            <?= $this->element('expandable_text', ['text' => $product->description]) ?>
            <?php if (max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity) > 0) : ?>
                <p class="product-stock"><?= h((string)max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity)) ?> available</p>
                <?= $this->Form->create(null, ['url' => '/cart/add/' . $product->id]) ?>
                    <?= $this->Form->control('quantity', [
                        'type' => 'number',
                        'min' => 1,
                        'max' => max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity),
                        'value' => 1,
                    ]) ?>
                    <?= $this->Form->button('Add to cart') ?>
                <?= $this->Form->end() ?>
            <?php else : ?>
                <p class="sold-out">Currently out of stock</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<section class="section review-summary"><div class="container">
    <h2 id="product-reviews-heading">Customer reviews</h2>
    <?php if ($reviewSummary['count'] > 0) : ?>
        <p>Average rating: <?= h(number_format((float)$reviewSummary['average'], 1)) ?>/5 from <?= h((string)$reviewSummary['count']) ?> verified purchases.</p>
    <?php else : ?><p>No approved reviews yet.</p><?php endif; ?>
    <?php foreach ($reviews as $review) : ?>
        <?= $this->element('product_review_card', compact('review')) ?>
    <?php endforeach; ?>
    <?= $this->Html->link('Read all customer reviews', '/products/' . $product->id . '/reviews' . \App\Service\PageContext::suffix($this->request->getQueryParams()), ['class' => 'button button-secondary']) ?>
</div></section>
