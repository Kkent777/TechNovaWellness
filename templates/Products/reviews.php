<?php
use App\Service\PageContext;
$query = PageContext::query($this->request->getQueryParams());
// This page uses ordinary pagination; its current page must not pin generated links.
unset($query['page']);
$this->Paginator->options(['url' => ['controller' => 'Products', 'action' => 'reviews',
    'id' => $product->id, '?' => $query]]);
$this->assign('title', 'Reviews — ' . $product->name);
?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/products/' . $product->id . \App\Service\PageContext::suffix($this->request->getQueryParams()), 'label' => 'Back to product']) ?>
    <div class="page-heading"><h1><?= h($product->name) ?></h1><p>Ratings and experiences from verified purchases.</p></div>
</div></section>
<?= $this->element('product_reviews', compact('reviewSummary', 'reviews')) ?>
