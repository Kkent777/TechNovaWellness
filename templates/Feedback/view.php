<?php
use App\Model\Table\CustomerFeedbackTable;
$this->assign('title', 'Feedback #' . $feedback->id);
?>
<section class="section"><div class="container">
    <p><?= $this->Html->link('Back to my feedback', '/feedback', ['class' => 'button button-secondary']) ?></p>
    <span class="eyebrow">Your feedback</span>
    <h1><?= h($feedback->subject) ?></h1>
    <div class="panel">
        <p><strong>Category:</strong> <?= h(CustomerFeedbackTable::CATEGORIES[$feedback->category] ?? 'Other') ?></p>
        <p><strong>Status:</strong> <?= h(CustomerFeedbackTable::STATUSES[$feedback->status] ?? 'Pending') ?></p>
        <p><strong>Submitted:</strong> <?= h($this->AustralianDate->format($feedback->created)) ?></p>
        <h2>Your message</h2>
        <div class="prose-text"><?= $this->PlainText->block($feedback->body) ?></div>
    </div>
</div></section>
