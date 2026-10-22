<?php
use App\Service\Money;
$this->assign('title', 'Review checkout');
?>
<section class="section"><div class="container">
<h1>Review your order</h1>
<?php if ($active) : ?>
    <div class="panel"><h2>Existing checkout</h2>
    <p>Your previous checkout keeps its original items, prices and delivery address. To use changed selections, cancel it first.</p>
    <p>Status: <?= h(ucfirst($active->status)) ?></p>
    <div class="table-wrap"><table><thead><tr><th>Reserved product</th><th>Quantity</th><th>Purchase unit price (AUD)</th></tr></thead><tbody>
    <?php foreach ((array)json_decode($active->cart_json, true) as $line) : ?>
        <tr><td><?= h($line['name'] ?? ('Product #' . $line['id'])) ?></td><td><?= h((string)$line['quantity']) ?></td>
        <td>$<?= h(Money::toDecimal((int)$line['unit_amount'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <p>Delivery: AUD $0.00 (Free delivery)</p>
    <p><strong>Reserved total: AUD $<?= h((string)$active->total_amount) ?></strong></p>
    <h3>Reserved delivery address</h3>
    <address><?= h(trim($active->shipping_first_name . ' ' . $active->shipping_last_name)) ?><br>
        <?= h($active->shipping_address_line_1) ?><br>
        <?php if ($active->shipping_address_line_2) : ?><?= h($active->shipping_address_line_2) ?><br><?php endif; ?>
        <?= h(implode(', ', [$active->shipping_city, $active->shipping_state_province, $active->shipping_postal_code])) ?><br>
        <?= h($active->shipping_country_code) ?><br>Phone: <?= h($active->shipping_phone) ?>
    </address>
    <?php if (in_array($active->status, ['creating', 'open'], true)) : ?>
        <?= $this->Form->postLink('Continue existing payment', '/checkout/start', ['class' => 'button']) ?>
    <?php endif; ?>
    <?= $this->Form->postLink('Cancel this checkout', '/checkout/' . $active->id . '/cancel', ['class' => 'button button-secondary']) ?>
    <p>If confirmation is pending, do not pay again. <?= $this->Html->link('Check my orders', '/orders') ?></p>
    </div>
<?php else : ?>
    <?php foreach ($quote['issues'] as $issue) : ?><p role="alert"><?= h($issue) ?></p><?php endforeach; ?>
    <?php if ($quote['items'] === []) : ?><p>Your cart is empty.</p><?php endif; ?>
    <div class="table-wrap"><table><thead><tr><th>Product</th><th>Quantity</th><th>Unit price (AUD)</th><th>Subtotal (AUD)</th></tr></thead><tbody>
    <?php foreach ($quote['items'] as $line) : ?>
    <tr><td><?= h($line['name']) ?></td><td><?= h((string)$line['quantity']) ?></td><td>$<?= h(Money::toDecimal($line['unit_cents'])) ?></td><td>$<?= h(Money::toDecimal($line['subtotal_cents'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <p>Items: AUD $<?= h(Money::toDecimal($quote['subtotal_cents'])) ?></p>
    <p>Delivery: AUD $0.00 (Free delivery)</p>
    <p><strong>Total: AUD $<?= h(Money::toDecimal($quote['total_cents'])) ?></strong></p>
    <?php if ($shippingAddress) : ?>
        <h2>Deliver to</h2><?= $this->element('shipping_address', ['address' => $shippingAddress]) ?>
    <?php else : ?><p role="alert">Choose a complete delivery address before payment.</p><?php endif; ?>
    <?= $this->Html->link('Choose delivery address', '/shipping') ?>
    <?php if ($shippingAddress && $quote['items'] !== [] && $quote['issues'] === []) : ?>
        <?= $this->Form->create(null, ['url' => '/checkout/start']) ?>
        <?= $this->Form->hidden('review_token', ['value' => $reviewToken]) ?>
        <?= $this->Form->button('Continue to Stripe Test payment', ['class' => 'button']) ?>
        <?= $this->Form->end() ?>
        <p>Stock is reserved when you continue. No real charge is made. Payment expires in approximately 30 minutes.</p>
    <?php endif; ?>
<?php endif; ?>
<p><?= $this->Html->link('Return to cart', '/cart') ?></p>
</div></section>
