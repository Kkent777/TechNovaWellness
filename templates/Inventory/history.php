<?php
$this->assign('title', 'Stock history');
$query = \App\Service\PageContext::query($this->request->getQueryParams());
$context = \App\Service\PageContext::suffix($query);
$this->Paginator->options(['url' => [
    'controller' => 'Inventory', 'action' => 'history', 'id' => $product->id, '?' => $query,
]]);
?>
<section class="page-heading"><div class="container"><h1>Stock history</h1><p><?= h($product->name) ?></p></div></section>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/admin/products/' . $product->id . '/edit' . $context, 'label' => 'Back to product details']) ?>
    <nav class="page-links" aria-label="Product management">
        <?= $this->Html->link('Product details', '/admin/products/' . $product->id . '/edit' . $context) ?>
        <?= $this->Html->link('Adjust stock', '/admin/products/' . $product->id . '/stock' . $context) ?>
        <?= $this->Html->link('Stock history', '/admin/products/' . $product->id . '/history' . $context, ['aria-current' => 'page']) ?>
    </nav>
    <div class="panel">
        <?php if ($history->items()->isEmpty()) : ?><p>No adjustments recorded yet.</p><?php else : ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Stock adjustment history, scroll horizontally on small screens">
        <table><thead><tr><th>When</th><th>Administrator</th><th>Before</th><th>Change</th><th>After</th><th>Reason</th></tr></thead><tbody>
        <?php foreach ($history as $entry) : ?>
            <tr><td><?= h($this->AustralianDate->format($entry->created, '')) ?></td><td><?= h($entry->admin?->display_name ?? ('#' . $entry->admin_id)) ?></td>
            <td><?= h((string)$entry->quantity_before) ?></td><td><?= h(($entry->delta > 0 ? '+' : '') . $entry->delta) ?></td>
            <td><?= h((string)$entry->quantity_after) ?></td><td><?= h($entry->reason) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if ($this->Paginator->total() > 1) : ?>
        <nav aria-label="Stock history pages"><ul class="order-pagination">
            <?= $this->Paginator->prev('Previous') ?><?= $this->Paginator->numbers() ?><?= $this->Paginator->next('Next') ?>
        </ul></nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div></section>
