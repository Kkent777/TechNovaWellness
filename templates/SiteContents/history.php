<?php
$this->assign('title', $field[1] . ' history');
$query = \App\Service\PageContext::query($this->request->getQueryParams());
$context = \App\Service\PageContext::suffix($query);
$this->Paginator->options(['url' => [
    'controller' => 'SiteContents', 'action' => 'history', 'key' => $key, '?' => $query,
]]);
?>
<section class="page-heading"><div class="container"><h1><?= h($field[1]) ?> history</h1><p><?= h($field[0]) ?> content revisions</p></div></section>
<section class="section"><div class="container narrow">
    <?= $this->element('back_link', ['url' => '/admin/content/' . $key . '/edit' . $context, 'label' => 'Back to edit ' . $field[1]]) ?>
    <div class="panel">
    <?php if ($history->items()->isEmpty()) : ?><p>No changes recorded yet.</p><?php else : ?>
        <?php foreach ($history as $revision) : ?>
            <article class="content-field">
                <p><?= h($this->AustralianDate->format($revision->created, '')) ?> · Administrator #<?= h((string)$revision->admin_id) ?></p>
                <p class="content-preview"><?= h($revision->new_value) ?></p>
            </article>
        <?php endforeach; ?>
        <?php if ($this->Paginator->total() > 1) : ?>
        <nav aria-label="Content history pages"><ul class="order-pagination">
            <?= $this->Paginator->prev('Previous') ?><?= $this->Paginator->numbers() ?><?= $this->Paginator->next('Next') ?>
        </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
    </div>
</div></section>
