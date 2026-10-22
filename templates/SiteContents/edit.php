<?php
$this->assign('title', 'Edit ' . $field[1]);
$previewValue = is_string($this->request->getData('value')) ? $this->request->getData('value') : $content->value;
$wordLimit = \App\Service\SiteContentService::WORD_LIMITS[$key] ?? null;
$context = \App\Service\PageContext::suffix($this->request->getQueryParams());
?>
<section class="page-heading"><div class="container"><h1><?= h($field[1]) ?></h1><p><?= h($field[0]) ?> content</p></div></section>
<section class="section"><div class="container <?= $field[2] === 'image' ? 'narrow' : 'cms-editor' ?>">
    <?= $this->element('back_link', ['url' => '/admin/content/group/' . $group . $context, 'label' => 'Back to ' . $field[0] . ' content']) ?>
    <nav class="page-links" aria-label="Content field actions">
        <?= $this->Html->link('Change history', '/admin/content/' . $key . '/history' . $context) ?>
    </nav>
    <div class="cms-editor-grid">
    <div class="panel">
        <?php if (!empty($contentError)) : ?><p class="message error" role="alert"><?= h($contentError) ?></p><?php endif; ?>
        <?= $this->Form->create(null, ['type' => 'file']) ?>
        <?= $this->Form->hidden('version', ['value' => $formVersion]) ?>
        <?php if ($field[2] === 'image') : ?>
            <?= $this->Html->image($content->value, ['alt' => 'Current ' . $field[1], 'class' => 'managed-image-preview']) ?>
            <?= $this->Form->control('image', ['type' => 'file', 'label' => 'Choose replacement image', 'accept' => 'image/jpeg,image/png,image/webp', 'required' => true]) ?>
            <p>JPEG, PNG or WebP. Maximum 5 MB, 4096 pixels per side and 12 megapixels.</p>
        <?php else : ?>
            <?= $this->Form->control('value', ['type' => $field[2], 'label' => $field[1], 'value' => $previewValue, 'id' => 'cms-value', 'aria-describedby' => 'cms-format-hint cms-character-count', 'rows' => $field[2] === 'textarea' ? 6 : null, 'data-word-limit' => $wordLimit, 'maxlength' => $field[4], 'required' => $key !== 'contact_phone']) ?>
            <p id="cms-character-count" class="field-hint" data-character-count><?= h((string)mb_strlen($previewValue)) ?> / <?= h((string)$field[4]) ?> characters</p>
            <p class="field-hint" data-word-count><?= h((string)\App\Service\SiteContentService::wordCount($previewValue)) ?> / <?= h((string)$wordLimit) ?> words</p>
            <?php if ($field[2] === 'textarea') : ?>
                <?= $this->element('text_spacing_hint', ['hintId' => 'cms-format-hint']) ?>
            <?php else : ?>
                <p id="cms-format-hint" class="field-hint">Keep this field on one line while editing. The website wraps it automatically within its fixed text column. Extra spaces are reduced when displayed.</p>
            <?php endif; ?>
            <p class="field-hint">Plain text only. Font sizes follow the website design. Changes appear after saving.</p>
        <?php endif; ?>
        <?= $this->Form->button('Save content', ['class' => 'button']) ?>
        <?= $this->Form->end() ?>
    </div>
    <?php if ($field[2] !== 'image') : ?>
        <?= $this->element('cms_text_preview', compact('key', 'field', 'previewValue')) ?>
        <?= $this->Html->script('text-preview.js?v=20261012', ['block' => true]) ?>
    <?php endif; ?>
    </div>
</div></section>
