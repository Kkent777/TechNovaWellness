<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
$this->assign('title', 'Checkout review');
?>
<section class="admin-heading"><div class="container"><span class="eyebrow">Administration</span>
<h1>Checkout review</h1><p>Pending payments and checkouts requiring manual review. Refresh to check for updates.</p></div></section>
<section class="section"><div class="container">
<?php if ($checkouts->items()->isEmpty()) : ?>
<p>No checkouts awaiting confirmation or review.</p>
<?php else : ?>
<div class="table-wrap" tabindex="0" role="region" aria-label="Checkout review queue, scroll horizontally on small screens">
<table><thead><tr><th>Checkout</th><th>Customer</th><th>Started</th><th>Status</th><th>Total</th><th>Reason</th><th>Details</th></tr></thead><tbody>
<?php foreach ($checkouts as $checkout) : ?>
<tr><td>#<?= h((string)$checkout->id) ?></td><td>#<?= h((string)$checkout->customer_id) ?></td>
<td><?= h($this->AustralianDate->format($checkout->created, 'Unavailable')) ?></td>
<td><?= h(ucfirst((string)$checkout->status)) ?></td><td><?= h(strtoupper((string)$checkout->currency)) ?> $<?= number_format((float)$checkout->total_amount, 2) ?></td>
<td><?= h($reasons[$checkout->failure_code] ?? ($checkout->status === 'review' ? 'Manual review required' : 'Awaiting payment confirmation')) ?></td><td><?= $this->Html->link('View checkout', '/admin/checkouts/' . $checkout->id . $context, ['class' => 'button small']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($this->Paginator->total() > 1) : ?>
<nav aria-label="Checkout pages"><ul class="order-pagination"><?= $this->Paginator->prev('Previous') ?> <?= $this->Paginator->numbers() ?> <?= $this->Paginator->next('Next') ?></ul></nav>
<?php endif; ?>
<?php endif; ?>
</div></section>
