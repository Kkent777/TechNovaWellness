<?php
use App\Service\Money;

$this->assign('title', 'Cart');
?>
<section class="section">
    <div class="container cart-layout">
        <div class="section-heading">
            <span class="eyebrow">Your selections</span>
            <h1>Shopping cart</h1>
        </div>
        <?php if ($cart['items'] === []) : ?>
            <div class="empty">
                <h2>Your cart is empty</h2>
                <p>Browse the wellness shop to find helpful everyday products.</p>
                <?= $this->Html->link('Browse products', '/products', ['class' => 'button']) ?>
            </div>
        <?php else : ?>
            <?php foreach ($cart['issues'] as $issue) : ?>
                <p class="message error" role="alert"><?= h($issue) ?></p>
            <?php endforeach; ?>
            <div class="cart-grid" data-live-cart>
                <div class="cart-items">
                    <?php foreach ($cart['items'] as $line) : ?>
                        <?php $product = $line['product']; ?>
                        <article class="panel cart-product" data-product-id="<?= h($line['id']) ?>"
                                 data-unit-cents="<?= h($line['unit_cents']) ?>">
                            <div class="cart-product__image">
                                <?php if ($product?->image_path) : ?>
                                    <?= $this->Html->image($product?->image_path, ['alt' => $line['name']]) ?>
                                <?php else : ?>
                                    <span>Product image coming soon</span>
                                <?php endif; ?>
                            </div>
                            <div class="cart-product__content">
                                <h2><?= h($line['name']) ?></h2>
                                <p class="price" data-unit-price>$<?= h(Money::toDecimal($line['unit_cents'])) ?> each</p>
                                <p>Subtotal: <strong data-line-subtotal>$<?= h(Money::toDecimal($line['subtotal_cents'])) ?></strong></p>
                                <div class="cart-actions">
                                    <?= $this->Form->create(null, ['url' => '/cart/update/' . $line['id'], 'data-cart-update' => 'true']) ?>
                                        <?= $this->Form->control('quantity', [
                                            'type' => 'number',
                                            'id' => 'cart-quantity-' . $line['id'],
                                            'required' => true,
                                            'step' => 1,
                                            'aria-describedby' => 'cart-save-status',
                                            'min' => 0,
                                            'max' => $line['available'],
                                            'value' => $line['quantity'],
                                            'label' => 'Quantity',
                                        ]) ?>
                                        <?= $this->Form->button(
                                            'Update quantity',
                                            ['class' => 'button button-secondary'],
                                        ) ?>
                                    <?= $this->Form->end() ?>
                                    <?= $this->Form->postLink(
                                        'Remove',
                                        '/cart/remove/' . $line['id'],
                                        [
                                            'class' => 'danger',
                                            'data-cart-remove' => 'true',
                                            'confirm' => 'Remove this product from your cart?',
                                        ],
                                    ) ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <aside class="panel cart-summary" aria-labelledby="cart-total">
                    <span class="eyebrow">Order summary</span>
                    <p data-cart-status id="cart-save-status" role="status" aria-live="polite">Use Update quantity to save changes.</p>
                    <p>Items: <span data-cart-subtotal>AUD $<?= h(Money::toDecimal($cart['subtotal_cents'])) ?></span></p>
                    <p>Delivery: AUD $0.00 (Free delivery)</p>
                    <h2 id="cart-total">Total</h2>
                    <p class="cart-total" data-cart-total>AUD $<?= h(Money::toDecimal($cart['total_cents'])) ?></p>
                    <?php if ($this->request->getSession()->read('Auth.role') === 'customer') : ?>
                        <?php if ($shippingAddress) : ?>
                            <div class="checkout-address">
                                <h3>Deliver to</h3>
                                <?= $this->element('shipping_address', ['address' => $shippingAddress]) ?>
                            </div>
                        <?php else : ?>
                            <p>Choose a complete delivery address before payment.</p>
                        <?php endif; ?>
                        <p><?= $this->Html->link('Choose or add a delivery address', '/shipping') ?></p>
                        <?= $this->Html->link(
                            'Review checkout',
                            '/checkout/review',
                            ['class' => 'button checkout-button'],
                        ) ?>
                        <p class="checkout-note">
                            Payment is processed by Stripe in Test Mode. No real charge is made.
                        </p>
                    <?php else : ?>
                        <?= $this->Html->link(
                            'Log in to checkout',
                            '/login?redirect=' . rawurlencode('/cart'),
                            ['class' => 'button checkout-button'],
                        ) ?>
                        <p class="checkout-note">Your cart stays saved while you log in or create an account.</p>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?= $this->Html->script('cart-live.js?v=20261004-1', ['block' => true, 'defer' => true]) ?>
