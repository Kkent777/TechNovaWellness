<?php
use App\Model\Table\CustomerFeedbackTable;
$this->assign('title', 'My feedback');
?>
<section class="section"><div class="container">
    <span class="eyebrow">Your account</span>
    <h1>My feedback</h1>
    <p>Share an idea or report an issue with our website or service. Your submissions and their progress appear here.</p>
    <p><?= $this->Html->link('Send feedback', '/feedback/add', ['class' => 'button']) ?></p>
    <?php if ($feedback->items()->isEmpty()) : ?>
        <div class="empty"><h2>No feedback yet</h2><p>When you send feedback, you can follow its progress here.</p></div>
    <?php else : ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="My feedback submissions">
            <table><thead><tr><th>Subject</th><th>Category</th><th>Status</th><th>Submitted</th><th>Details</th></tr></thead><tbody>
            <?php foreach ($feedback as $item) : ?>
                <tr><td><?= h($item->subject) ?></td><td><?= h(CustomerFeedbackTable::CATEGORIES[$item->category] ?? 'Other') ?></td>
                    <td><?= h(CustomerFeedbackTable::STATUSES[$item->status] ?? 'Pending') ?></td>
                    <td><?= h($this->AustralianDate->format($item->created)) ?></td>
                    <td><?= $this->Html->link('View feedback #' . $item->id, '/feedback/' . $item->id, ['class' => 'button small']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php if ($this->Paginator->total() > 1) : ?>
            <nav aria-label="Feedback pages"><ul class="order-pagination"><?= $this->Paginator->prev('Previous') ?> <?= $this->Paginator->numbers() ?> <?= $this->Paginator->next('Next') ?></ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div></section>
