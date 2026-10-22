<?php $this->assign('title', 'Add product'); ?>
<section class="page-heading"><div class="container"><span class="eyebrow">Administration</span><h1>Add product</h1></div></section>
<section class="section"><div class="container panel">
    <?= $this->element('back_link', [
        'url' => '/admin/products' . \App\Service\PageContext::suffix($this->request->getQueryParams()),
        'label' => 'Back to products',
    ]) ?>
    <?= $this->Form->create($product, ['type' => 'post', 'enctype' => 'multipart/form-data']) ?>
    <?= $this->element('inventory_fields', ['newProduct' => true]) ?>
    <?php $stockQuantity = $this->request->getData('stock_quantity'); ?>
    <?php $stockReason = $this->request->getData('stock_reason'); ?>
    <?= $this->Form->control('stock_quantity', ['label' => 'Opening stock quantity', 'type' => 'number', 'min' => 0, 'max' => 1000000, 'value' => is_string($stockQuantity) ? $stockQuantity : '0', 'required' => true]) ?>
    <?= $this->Form->control('stock_reason', ['label' => 'Reason for opening stock', 'value' => is_string($stockReason) ? $stockReason : '', 'required' => true, 'maxlength' => 500]) ?>
    <?= $this->Form->button('Add product', ['class' => 'button']) ?>
    <?= $this->Form->end() ?>
</div></section>
