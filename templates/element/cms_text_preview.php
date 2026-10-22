<?php
// Render just this field in its real website layout. The iframe uses the same CSS.
// Keep preview assets separate from the outer layout's inclusion registry.
$previewHtml = clone $this->Html;
$isMultiline = $field[2] === 'textarea';
$isHero = in_array($key, ['hero_title', 'hero_eyebrow', 'hero_description'], true);
$isAbout = in_array($key, ['about_title', 'about_description'], true);
$isContact = in_array($key, ['contact_title', 'contact_description'], true);
$isFooter = in_array($key, ['footer_description', 'business_hours', 'contact_phone', 'contact_email'], true);
$tag = match ($key) {
    'hero_title', 'contact_title' => 'h1',
    'about_title' => 'h2',
    'hero_eyebrow', 'site_name' => 'span',
    default => $isMultiline ? 'div' : 'p',
};
$class = $isMultiline ? 'prose-text cms-copy' : match ($key) {
    'hero_eyebrow' => 'eyebrow', 'site_name' => 'brand-name', default => '',
};
ob_start();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?= $previewHtml->css(['app', 'refinements.css?v=20260914-checkout-center', 'wellness.css?v=20261009-text-layout'], ['once' => false]) ?>
</head><body class="cms-preview-document">
<?php if ($isHero) : ?><section class="home-hero"><div class="container hero-grid"><div class="hero-copy" data-preview-region>
<?php elseif ($isAbout) : ?><section class="section tint" id="about"><div class="container split about-grid"><div aria-hidden="true"></div><div data-preview-region>
<?php elseif ($isContact) : ?><section class="page-hero"><div class="container" data-preview-region>
<?php elseif ($isFooter) : ?><footer><div class="container footer-grid"><div data-preview-region>
<?php else : ?><div class="container"><div class="cms-label-preview" data-preview-region>
<?php endif; ?>
<?= $this->Html->tag($tag, $isMultiline ? $this->PlainText->block($previewValue) : $this->PlainText->inline($previewValue), [
    'class' => $class, 'id' => 'cms-preview-text', 'data-multiline' => $isMultiline ? 'true' : 'false',
]) ?>
</div></div><?php if ($isHero || $isAbout || $isContact) : ?></section><?php elseif ($isFooter) : ?></footer><?php endif; ?>
</body></html>
<?php $previewDocument = ob_get_clean(); ?>
<section class="cms-preview" data-text-preview aria-labelledby="cms-preview-heading">
    <div class="cms-preview-toolbar">
        <h2 id="cms-preview-heading">Text preview</h2>
        <div class="cms-preview-devices" role="group" aria-label="Preview screen size">
            <button type="button" class="button button-secondary small" data-preview-width="1440" aria-pressed="true">Desktop</button>
            <button type="button" class="button button-secondary small" data-preview-width="390" aria-pressed="false">Mobile</button>
        </div>
    </div>
    <?php if (str_ends_with($key, '_alt')) : ?>
    <p class="field-hint">This is alternative text for assistive technology, not a visible image caption. The preview shows how the text reads.</p>
    <?php elseif ($key === 'site_name') : ?>
    <p class="field-hint">Navigation brand style. The footer also uses this name in its own heading style.</p>
    <?php endif; ?>
    <p class="field-hint">Same font and text column as the website. Words wrap to fit; longer text adds lines, without changing the font size. Only this field is shown; surrounding content is omitted.</p>
    <div class="cms-preview-window">
        <div class="cms-preview-crop"><iframe title="Website text preview" sandbox="allow-same-origin" width="1440" height="1200" srcdoc="<?= h($previewDocument) ?>"></iframe></div>
    </div>
    <p class="field-hint" data-preview-metrics aria-live="polite">Preview of the current text. Live updates require JavaScript.</p>
</section>
