<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
?>
<?php
use App\Model\Table\CustomerFeedbackTable;
$this->assign('title', 'Customer feedback #' . $feedback->id);
?>
<section class="admin-heading"><div class="container"><span class="eyebrow">Administration</span><h1><?= h($feedback->subject) ?></h1><p>Customer feedback #<?= h((string)$feedback->id) ?></p></div></section>
<section class="section"><div class="container">
    <p><?= $this->Html->link('Back to customer feedback', '/admin/feedback' . $context, ['class' => 'button button-secondary']) ?></p>
    <div class="panel">
        <p><strong>Customer:</strong> <?= h(trim(($feedback->customer->first_name ?? '') . ' ' . ($feedback->customer->last_name ?? ''))) ?> (<?= h($feedback->customer->email ?? '') ?>)</p>
        <p><strong>Category:</strong> <?= h(CustomerFeedbackTable::CATEGORIES[$feedback->category] ?? 'Other') ?></p>
        <p><strong>Status:</strong> <?= h(CustomerFeedbackTable::STATUSES[$feedback->status] ?? 'Pending') ?></p>
        <p><strong>Submitted:</strong> <?= h($this->AustralianDate->format($feedback->created)) ?></p>
        <h2>Customer message</h2><div class="prose-text"><?= $this->PlainText->block($feedback->body) ?></div>
    </div>
    <div class="panel">
        <h2>Handle feedback</h2>
        <p>The handling note is private to administrators.</p>
        <?= $this->Form->create(null, ['url' => '/admin/feedback/' . $feedback->id . '/process' . $context]) ?>
            <?= $this->Form->control('status', ['type' => 'select', 'label' => 'Status', 'options' => CustomerFeedbackTable::STATUSES, 'value' => $feedback->status, 'required' => true]) ?>
            <?= $this->Form->control('handling_note', ['type' => 'textarea', 'label' => 'Private handling note', 'value' => $feedback->handling_note ?? '', 'maxlength' => 2000, 'rows' => 6, 'aria-describedby' => 'text-spacing-hint', 'required' => false]) ?>
            <?= $this->Form->hidden('version', ['value' => $feedback->version]) ?>
            <?= $this->element('text_spacing_hint') ?>
            <?= $this->Form->button('Save handling update', ['class' => 'button']) ?>
        <?= $this->Form->end() ?>
    </div>
</div></section>
