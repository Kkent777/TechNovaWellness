<?php
$this->assign('title', $groupName . ' content');
$context = \App\Service\PageContext::suffix($this->request->getQueryParams());
?>
<section class="page-heading"><div class="container"><h1><?= h($groupName) ?> content</h1><p>Select a field to edit.</p></div></section>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/admin/content' . $context, 'label' => 'Back to website content']) ?>
    <div class="management-grid">
    <?php foreach ($fields as $key => $field) : ?>
        <section class="panel content-field">
            <h2><?= h($field[1]) ?></h2>
            <?php if ($field[2] === 'image') : ?>
                <?= $this->Html->image($values[$key], ['alt' => $field[1], 'class' => 'managed-image-preview']) ?>
            <?php else : ?>
                <div class="content-preview prose-text"><?php if ($field[2] === 'textarea') : ?>
                    <?= $this->PlainText->block($values[$key] ?: 'Not set') ?>
                <?php else : ?><p><?= $this->PlainText->inline($values[$key] ?: 'Not set') ?></p><?php endif; ?></div>
            <?php endif; ?>
            <?= $this->Html->link('Edit ' . $field[1], '/admin/content/' . $key . '/edit' . $context, ['class' => 'button small']) ?>
        </section>
    <?php endforeach; ?>
    </div>
</div></section>
