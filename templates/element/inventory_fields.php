<?php
$posted = $this->request->getData();
$fieldValue = static fn(string $field, mixed $fallback): string => is_string($posted[$field] ?? null)
    ? $posted[$field]
    : (string)$fallback;
?>
<?= $this->Form->control('name', ['label' => 'Product name', 'required' => true, 'maxlength' => 180, 'value' => $fieldValue('name', $product->name ?? '')]) ?>
<?= $this->Form->control('short_description', ['label' => 'Short description', 'type' => 'textarea', 'rows' => 2, 'maxlength' => 1000, 'value' => $fieldValue('short_description', $product->short_description ?? '')]) ?>
<?= $this->Form->control('description', ['label' => 'Detailed description', 'type' => 'textarea', 'rows' => 7, 'required' => true, 'maxlength' => 20000, 'help' => 'Up to 20,000 characters and 65,535 bytes. Emoji and some other characters use more than one byte.', 'value' => $fieldValue('description', $product->description ?? '')]) ?>
<?= $this->Form->control('price', ['label' => 'Price (AUD)', 'type' => 'number', 'min' => '0.01', 'step' => '0.01', 'required' => true, 'value' => $fieldValue('price', $product->price ?? '')]) ?>
<?= $this->Form->control('status', ['label' => 'Catalogue status', 'options' => ['active' => 'Active', 'inactive' => 'Inactive'], 'value' => $fieldValue('status', $product->status ?? 'active')]) ?>
<?php if (!$newProduct && $product->image_path) : ?>
    <p>Current image: <?= $this->Html->image($product->image_path, ['alt' => 'Current image of ' . $product->name, 'style' => 'max-width: 180px; height: auto']) ?></p>
<?php endif; ?>
<?= $this->Form->control('image', ['label' => 'Product image (JPEG, PNG or WebP, up to 5 MB)', 'type' => 'file', 'accept' => 'image/jpeg,image/png,image/webp']) ?>
