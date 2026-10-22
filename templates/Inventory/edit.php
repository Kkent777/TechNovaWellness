<?php
$this->assign('title', 'Edit product');
$context = \App\Service\PageContext::suffix($this->request->getQueryParams());
?>
<section class="page-heading"><div class="container"><span class="eyebrow">Administration</span><h1>Edit product</h1><p><?= h($product->name) ?></p></div></section>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/admin/products' . $context, 'label' => 'Back to products']) ?>
    <nav class="page-links" aria-label="Product management">
        <?= $this->Html->link('Product details', '/admin/products/' . $product->id . '/edit' . $context, ['aria-current' => 'page']) ?>
        <?= $this->Html->link('Adjust stock', '/admin/products/' . $product->id . '/stock' . $context) ?>
        <?= $this->Html->link('Stock history', '/admin/products/' . $product->id . '/history' . $context) ?>
    </nav>
    <div class="panel">
        <?= $this->Form->create($product, ['type' => 'post', 'enctype' => 'multipart/form-data']) ?>
        <?= $this->element('inventory_fields', ['newProduct' => false]) ?>
        <?= $this->Form->button('Save details', ['class' => 'button']) ?>
        <?= $this->Form->end() ?>
    </div>
</div></section>
