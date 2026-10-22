<?php
use App\Service\Money;
$currency = strtoupper((string)($order->currency ?: 'AUD'));
?>
<p>Placed: <?= h($this->AustralianDate->format($order->created, 'Unavailable')) ?></p>
<p>Payment: <?= h(ucfirst((string)$order->payment_status)) ?></p>
<section class="panel" aria-labelledby="purchased-items"><h2 id="purchased-items">Purchased items</h2>
<p>Names, quantities and prices are saved at purchase. Legacy items without a saved name are identified by product number.</p>
<div class="table-wrap" tabindex="0" role="region" aria-label="Purchased items, scroll horizontally on small screens">
<table><thead><tr><th>Product at purchase</th><th>Quantity</th><th>Unit price (<?= h($currency) ?>)</th><th>Line subtotal (<?= h($currency) ?>)</th></tr></thead><tbody>
<?php foreach ($order->order_items as $item) : ?>
    <tr><td><?= h($item->product_name ?: ('Legacy Product #' . $item->product_id . ' — name unavailable')) ?></td>
    <td><?= h((string)$item->quantity) ?></td><td>$<?= h(Money::toDecimal(Money::toCents((string)$item->unit_price))) ?></td>
    <td>$<?= h(Money::toDecimal(Money::toCents((string)$item->unit_price) * (int)$item->quantity)) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<dl>
    <dt>Subtotal</dt><dd><?= $order->subtotal_amount !== null ? h($currency) . ' $' . h(Money::toDecimal(Money::toCents((string)$order->subtotal_amount))) : 'Unavailable for legacy order' ?></dd>
    <dt>Shipping</dt><dd><?= $order->shipping_amount !== null ? h($currency) . ' $' . h(Money::toDecimal(Money::toCents((string)$order->shipping_amount))) : 'Unavailable for legacy order' ?></dd>
    <dt>Total paid</dt><dd><?= h($currency) ?> $<?= h(Money::toDecimal(Money::toCents((string)$order->total_amount))) ?></dd>
</dl>
</section>
<section class="panel" aria-labelledby="checkout-delivery"><h2 id="checkout-delivery">Delivery details at checkout</h2>
<p>These saved details do not change when the customer edits their address book.</p>
<?php if ($order->shipping_address_line_1) : ?>
<address style="font-style:normal">
    <?= h(trim($order->shipping_first_name . ' ' . $order->shipping_last_name)) ?><br>
    <?= h($order->shipping_address_line_1) ?><br>
    <?php if ($order->shipping_address_line_2) : ?><?= h($order->shipping_address_line_2) ?><br><?php endif; ?>
    <?= h(implode(', ', array_filter([$order->shipping_city, $order->shipping_state_province, $order->shipping_postal_code]))) ?><br>
    <?= h($order->shipping_country_code) ?><br>
    Phone: <?= h($order->shipping_phone) ?>
</address>
<?php else : ?><p>No delivery snapshot is available for this legacy order.</p><?php endif; ?>

</section>
