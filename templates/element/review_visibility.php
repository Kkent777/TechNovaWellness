<?php
$visibility = [
    'approved' => ['Published', 'Visible on the product reviews page.'],
    'hidden' => ['Hidden', 'Not visible to customers.'],
    'pending' => ['Pending', 'Awaiting moderation; not visible to customers.'],
];
[$label, $description] = $visibility[$status] ?? $visibility['pending'];
if ($status === 'approved' && !($productAvailable ?? true)) {
    $description = 'Product is unavailable in the shop; this review is not currently visible.';
}
?>
<div class="review-visibility">
    <span class="badge review-state review-state--<?= h($status) ?>"><?= h($label) ?></span>
    <p><?= h($description) ?></p>
</div>
