<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
?>
<?php
use App\Model\Table\CustomerFeedbackTable;
$this->assign('title', 'Customer feedback');
?>
<section class="admin-heading"><div class="container"><span class="eyebrow">Administration</span><h1>Customer feedback</h1><p>Review customer ideas and issues.</p></div></section>
<section class="section"><div class="container">
    <form method="get" class="filters" aria-label="Filter customer feedback">
        <div><label for="status">Status</label><select id="status" name="status"><option value="">All statuses</option>
            <?php foreach (CustomerFeedbackTable::STATUSES as $value => $label) : ?>
                <option value="<?= h($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select></div>
        <button class="button" type="submit">Apply</button>
        <?= $this->Html->link('Clear', '/admin/feedback', ['class' => 'button button-secondary']) ?>
    </form>
    <?php if ($feedback->items()->isEmpty()) : ?>
        <div class="empty"><h2>No feedback found</h2><p>Try another status or check back later.</p></div>
    <?php else : ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Customer feedback queue">
            <table><thead><tr><th>Subject</th><th>Customer</th><th>Category</th><th>Status</th><th>Submitted</th><th>Details</th></tr></thead><tbody>
            <?php foreach ($feedback as $item) : ?>
                <tr><td><?= h($item->subject) ?></td><td>#<?= h((string)$item->customer_id) ?></td>
                    <td><?= h(CustomerFeedbackTable::CATEGORIES[$item->category] ?? 'Other') ?></td>
                    <td><?= h(CustomerFeedbackTable::STATUSES[$item->status] ?? 'Pending') ?></td>
                    <td><?= h($this->AustralianDate->format($item->created)) ?></td>
                    <td><?= $this->Html->link('View', '/admin/feedback/' . $item->id . $context, ['class' => 'button small']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php if ($this->Paginator->total() > 1) : ?>
            <nav aria-label="Feedback pages"><ul class="order-pagination"><?= $this->Paginator->prev('Previous') ?> <?= $this->Paginator->numbers() ?> <?= $this->Paginator->next('Next') ?></ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div></section>
