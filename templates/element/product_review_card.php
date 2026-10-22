<?php
$comment = trim(preg_replace('/\s+/u', ' ', (string)$review->body) ?? '');
$hasFullComment = mb_strlen($comment) > 240;
$rating = max(1, min(5, (int)$review->rating));
?>
<article class="panel review-card">
    <p class="review-rating">
        <span class="review-stars" aria-hidden="true"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></span>
        <strong><?= h((string)$rating) ?>/5</strong> · Verified purchase
    </p>
    <?php if ($hasFullComment) : ?>
        <p class="review-excerpt"><?= h(rtrim(mb_substr($comment, 0, 240))) ?>…</p>
        <details class="review-full-comment">
            <summary><span class="review-read-more">Read full comment</span><span class="review-show-less">Show less</span></summary>
            <div class="prose-text"><?= $this->PlainText->block($review->body) ?></div>
        </details>
    <?php elseif ($comment !== '') : ?>
        <div class="prose-text"><?= $this->PlainText->block($review->body) ?></div>
    <?php endif; ?>
    <p class="review-date"><?= h($this->AustralianDate->format($review->created, '')) ?></p>
</article>
