<section class="section" aria-labelledby="product-reviews-heading"><div class="container">
    <h2 id="product-reviews-heading">Customer reviews</h2>
    <?php if ($reviewSummary['count'] > 0) : ?>
        <p>Average rating: <?= h(number_format((float)$reviewSummary['average'], 1)) ?>/5 from
            <?= h((string)$reviewSummary['count']) ?>
            verified purchase<?= $reviewSummary['count'] === 1 ? '' : 's' ?>.</p>
    <?php else : ?>
        <p>No approved reviews yet.</p>
    <?php endif; ?>
    <?php foreach ($reviews as $review) : ?>
        <?= $this->element('product_review_card', compact('review')) ?>
    <?php endforeach; ?>
    <?php if ($reviewSummary['count'] > 20) : ?>
        <nav aria-label="Review pages"><ul class="order-pagination">
            <?= $this->Paginator->prev('Previous') ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next('Next') ?>
        </ul></nav>
    <?php endif; ?>
</div></section>
