<?php
use App\Model\Table\CustomerFeedbackTable;
$this->assign('title', 'Send feedback');
?>
<section class="section"><div class="container">
    <span class="eyebrow">Your account</span>
    <h1>Send feedback</h1>
    <p>Tell us about your experience. For questions that need a direct reply, please use the <?= $this->Html->link('contact form', '/contact') ?>.</p>
    <div class="panel">
        <?= $this->Form->create($feedback, ['url' => '/feedback/add']) ?>
            <?= $this->Form->control('category', ['type' => 'select', 'label' => 'Category', 'options' => CustomerFeedbackTable::CATEGORIES, 'empty' => 'Choose a category', 'required' => true]) ?>
            <?= $this->Form->control('subject', ['label' => 'Subject', 'required' => true, 'minlength' => 3, 'maxlength' => 180]) ?>
            <?= $this->Form->control('body', ['type' => 'textarea', 'label' => 'Your feedback', 'required' => true, 'minlength' => 10, 'maxlength' => 5000, 'rows' => 8, 'aria-describedby' => 'text-spacing-hint']) ?>
            <?= $this->element('text_spacing_hint') ?>
            <?= $this->Form->button('Submit feedback', ['class' => 'button']) ?>
        <?= $this->Form->end() ?>
    </div>
    <p><?= $this->Html->link('Back to my feedback', '/feedback') ?></p>
</div></section>
