<?php $this->assign('title', 'Shop'); ?>
<?php $this->Html->script('catalogue-search', ['block' => true]); ?>

<section class="page-hero shop-hero">
    <div class="container">
        <span class="eyebrow">Wellness shop</span>
        <h1>Technology for thoughtful care</h1>
    </div>
</section>

<section class="section catalogue-section">
    <div class="container">
        <div class="catalogue-toolbar">
        <div class="catalogue-search-intro">
            <span class="eyebrow">Find a product</span>
            <h2>What are you looking for?</h2>
            <p>Search by product name or a simple keyword.</p>
        </div>
        <?= $this->Form->create(null, ['type' => 'get', 'class' => 'product-search', 'valueSources' => ['query']]) ?>
            <label class="visually-hidden" for="q">Search products</label>
            <?= $this->Form->text('q', ['value' => $search, 'placeholder' => 'Try “walking”, “pill” or “safe”', 'autocomplete' => 'off']) ?>
            <?= $this->Form->button('Search') ?>
        <?= $this->Form->end() ?>
        </div>

        <?php if ($products->isEmpty()) : ?>
            <div class="empty search-empty">
                <h2>No products found</h2>
                <p><?= $search !== '' ? 'No products found for “' . h($search) . '”. Try another search term.' : 'There are no products available right now.' ?></p>
                <?= $search !== '' ? $this->Html->link('Show all products', '/products', ['class' => 'button button-secondary']) : '' ?>
            </div>
        <?php else : ?>
            <div class="search-count">
                <span><?= $search !== '' ? h((string)$products->count()) . ' result' . ($products->count() === 1 ? '' : 's') . ' for “' . h($search) . '”' : 'Browse our current range.' ?></span>
                <?php if ($search !== '') : ?>
                    <?= $this->Html->link('View all products', '/products', ['class' => 'clear-search']) ?>
                <?php endif; ?>
            </div>
            <div class="cards product-catalogue">
                <?php foreach ($products as $p) : ?>
                    <article class="product-card">
                        <?php if ($p->image_path) : ?>
                            <div class="product-image product-image--card"><?= $this->Html->image($p->image_path, ['alt' => $p->name]) ?></div>
                        <?php else : ?>
                            <div class="image-placeholder image-placeholder--landscape"><strong>Product image</strong><small>Coming soon</small></div>
                        <?php endif; ?>
                        <div class="product-card__content">
                            <h2><?= h($p->name) ?></h2>
                            <p><?= h($p->short_description) ?></p>
                            <p class="price">$<?= number_format((float)$p->price, 2) ?></p>
                            <p class="product-stock"><?= max(0, (int)$p->stock_quantity - (int)$p->reserved_quantity) > 0 ? h((string)max(0, (int)$p->stock_quantity - (int)$p->reserved_quantity)) . ' available' : 'Out of stock' ?></p>
                        </div>
                        <div class="product-card__actions">
                            <?= $this->Html->link('Details', '/products/' . $p->id . \App\Service\PageContext::suffix($this->request->getQueryParams()), ['class' => 'button button-secondary']) ?>
                            <?php if (max(0, (int)$p->stock_quantity - (int)$p->reserved_quantity) > 0) : ?>
                                <?= $this->Form->postLink('Add to cart', '/cart/add/' . $p->id, ['class' => 'button']) ?>
                            <?php else : ?>
                                <span class="sold-out">Out of stock</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
