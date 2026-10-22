<?php
$this->assign('title', 'Website content');
$context = \App\Service\PageContext::suffix($this->request->getQueryParams());
?>
<section class="page-heading"><div class="container"><h1>Website content</h1><p>Choose a section to update its words and images.</p></div></section>
<section class="section"><div class="container">
    <nav class="page-links" aria-label="Website preview">
        <?= $this->Html->link('View website', '/', ['target' => '_blank', 'rel' => 'noopener']) ?>
    </nav>
    <div class="management-grid">
    <?php foreach ($groups as $slug => $name) : ?>
        <a class="panel category-card" href="<?= h($this->Url->build('/admin/content/group/' . $slug . $context)) ?>">
            <h2><?= h($name) ?></h2><p>Manage <?= h(strtolower($name)) ?> content</p><span>View fields →</span>
        </a>
    <?php endforeach; ?>
    </div>
</div></section>
