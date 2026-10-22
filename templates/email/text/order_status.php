Order #<?= $orderId ?> <?= $delivered ? 'has arrived' : 'is on its way' ?>

<?= $delivered ? 'Your order has been marked as delivered.' : 'Your order has shipped. Here are your delivery details.' ?>

Carrier: <?= $carrier ?>

Tracking number: <?= $trackingNumber ?>

Track your order: <?= $trackingUrl ?>

Sign in with the account you used to place this order.
<?php if ($delivered) : ?>

How was your order? Leave a product review: <?= $reviewUrl ?>

<?php endif; ?>
Tech Nova Wellness
