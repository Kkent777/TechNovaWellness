<?php
$this->assign('title', 'Manage products');
$context = \App\Service\PageContext::suffix($this->request->getQueryParams());
?>
<section class="page-heading"><div class="container">
    <span class="eyebrow">Administration</span><h1>Manage products</h1>
    <p>Maintain the catalogue and review available stock.</p>
</div></section>
<section class="section"><div class="container">
    <section class="inventory-alerts" aria-labelledby="stock-alert-heading">
        <h2 id="stock-alert-heading">Stock alerts</h2>
        <p>Available stock is physical stock minus reserved units, with a minimum of zero.
            Alerts count active products across all pages.</p>
        <div class="inventory-alert-grid">
            <a class="inventory-alert-card inventory-alert-low"
               href="<?= $this->Url->build('/admin/products?stock=low') ?>">
                <strong class="inventory-alert-count"><?= h((string)$stockSummary['low']) ?></strong>
                <span>Low stock</span><small>1–<?= h((string)$lowStockThreshold) ?> available</small>
            </a>
            <a class="inventory-alert-card inventory-alert-out"
               href="<?= $this->Url->build('/admin/products?stock=out') ?>">
                <strong class="inventory-alert-count"><?= h((string)$stockSummary['out']) ?></strong>
                <span>Out of stock</span><small>0 available</small>
            </a>
        </div>
    </section>
    <div class="inventory-toolbar">
        <p><?= $this->Html->link('Add product', '/admin/products/add' . $context, ['class' => 'button']) ?></p>
        <?= $this->Form->create(null, [
            'type' => 'get', 'url' => '/admin/products', 'class' => 'inventory-stock-filter',
        ]) ?>
        <?= $this->Form->control('stock', [
            'label' => 'Stock filter', 'value' => $stockFilter,
            'options' => ['all' => 'All products', 'low' => 'Low stock', 'out' => 'Out of stock'],
        ]) ?>
        <?= $this->Form->button('Apply filter', ['class' => 'button secondary']) ?>
        <?= $this->Form->end() ?>
    </div>
    <?php if ($products->items()->isEmpty()) : ?>
        <?php if ($stockFilter === 'all') : ?>
            <div class="empty"><h2>No products yet</h2><p>Add the first product to start the catalogue.</p></div>
        <?php else : ?>
            <div class="empty"><h2>No products match this stock filter</h2>
                <p><?= $this->Html->link('View all products', '/admin/products') ?></p>
            </div>
        <?php endif; ?>
    <?php else : ?>
        <div class="table-wrap" tabindex="0" role="region"
             aria-label="Products table, scroll horizontally on small screens">
        <table><thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Reserved</th>
            <th>Stock status</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        <?php foreach ($products as $product) : ?>
            <?php
            $available = max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity);
            if ($product->status !== 'active') {
                $stockState = 'inactive';
                $stockLabel = 'Not monitored';
            } elseif ($available === 0) {
                $stockState = 'out';
                $stockLabel = 'Out of stock';
            } elseif ($available <= $lowStockThreshold) {
                $stockState = 'low';
                $stockLabel = 'Low stock';
            } else {
                $stockState = 'ok';
                $stockLabel = 'In stock';
            }
            ?>
            <tr><td><?= h($product->name) ?></td><td>$<?= h(number_format((float)$product->price, 2)) ?></td>
            <td><?= h((string)$product->stock_quantity) ?></td><td><?= h((string)$product->reserved_quantity) ?></td>
            <td><span class="inventory-stock-status inventory-stock-<?= h($stockState) ?>">
                <?= h($stockLabel) ?></span><br><?= h((string)$available) ?> available</td>
            <td><?= h(ucfirst($product->status)) ?></td><td>
                <?= $this->Html->link(
                    'Edit ' . $product->name,
                    '/admin/products/' . $product->id . '/edit' . $context,
                    ['class' => 'button small'],
                ) ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if ($this->Paginator->total() > 1) : ?>
            <nav aria-label="Product pages"><ul class="order-pagination">
                <?= $this->Paginator->prev('Previous') ?>
                <?= $this->Paginator->numbers() ?>
                <?= $this->Paginator->next('Next') ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div></section>
