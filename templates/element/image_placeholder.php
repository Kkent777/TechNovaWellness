<?php
/**
 * `$name` is the approved local asset file name and `$alt` is its alternative text.
 * When an asset is unavailable, show a clear fallback instead of a broken image.
 */
$contentImages = [
    'hero-aged-care-technology.jpg' => 'hero_image',
    'about-wellness-conversation.jpg' => 'about_image',
    'contact-aged-care-wellness.jpg' => 'contact_image',
];
if (isset($contentImages[$name])) {
    $key = $contentImages[$name];
    $name = $this->Content->get($key);
    $alt = $this->Content->get($key . '_alt');
}
$assetPath = str_starts_with($name, '/img/')
    ? WWW_ROOT . ltrim($name, '/') : WWW_ROOT . 'img' . DS . $name;
?>
<div class="image-placeholder image-placeholder--<?= h($ratio) ?><?= is_file($assetPath) ? ' has-image' : '' ?>">
<?php if (is_file($assetPath)) : ?>
    <?= $this->Html->image($name, ['alt' => $alt, 'class' => 'image-placeholder__image']) ?>
<?php else : ?>
    <span class="image-placeholder__icon" aria-hidden="true">▧</span>
    <span class="image-placeholder__label">Image placeholder</span>
    <strong><?= h($name) ?></strong>
    <small>Recommended alt: <?= h($alt) ?></small>
<?php endif; ?>
</div>
