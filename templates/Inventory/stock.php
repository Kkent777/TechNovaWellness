<?php
$this->assign('title', 'Adjust stock');
$context = \App\Service\PageContext::suffix($this->request->getQueryParams());
$formQuery = \App\Service\PageContext::query($this->request->getQueryParams()) + ['view' => 'stock'];
?>
<section class="page-heading"><div class="container"><h1>Adjust stock</h1><p><?= h($product->name) ?></p></div></section>
<section class="section"><div class="container narrow">
    <?= $this->element('back_link', ['url' => '/admin/products/' . $product->id . '/edit' . $context, 'label' => 'Back to product details']) ?>
    <nav class="page-links" aria-label="Product management">
        <?= $this->Html->link('Product details', '/admin/products/' . $product->id . '/edit' . $context) ?>
        <?= $this->Html->link('Adjust stock', '/admin/products/' . $product->id . '/stock' . $context, ['aria-current' => 'page']) ?>
        <?= $this->Html->link('Stock history', '/admin/products/' . $product->id . '/history' . $context) ?>
    </nav>
    <div class="panel">
        <dl class="compact-summary">
            <div><dt>Physical stock</dt><dd><?= h((string)$product->stock_quantity) ?></dd></div>
            <div><dt>Reserved for payment</dt><dd><?= h((string)$product->reserved_quantity) ?></dd></div>
            <div><dt>Available</dt><dd><?= h((string)max(0, (int)$product->stock_quantity - (int)$product->reserved_quantity)) ?></dd></div>
        </dl>
        <?= $this->Form->create(null, ['url' => '/admin/products/' . $product->id . '/stock?' . http_build_query($formQuery)]) ?>
        <?= $this->Form->hidden('expected_stock', ['value' => (string)$product->stock_quantity]) ?>
        <?= $this->Form->hidden('expected_version', ['value' => (string)$product->inventory_version]) ?>
        <?= $this->Form->control('delta', ['label' => 'Change in units (negative to remove stock)', 'type' => 'number', 'min' => -1000000, 'max' => 1000000, 'required' => true]) ?>
        <?= $this->Form->control('reason', ['label' => 'Reason', 'required' => true, 'maxlength' => 500]) ?>
        <?= $this->Form->button('Record stock adjustment', ['class' => 'button']) ?>
        <?= $this->Form->end() ?>
    </div>
</div></section>
