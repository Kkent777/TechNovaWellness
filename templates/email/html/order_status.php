<p style="margin:0 0 16px;color:#58675e;font-size:14px">Order #<?= h((string)$orderId) ?></p>
<h1 style="margin:0 0 20px;color:#183e36;font-size:30px;line-height:1.2;font-weight:600"><?= $delivered ? 'Your order has arrived' : 'Your order is on its way' ?></h1>
<p style="margin:0 0 24px"><?= $delivered ? 'Your order has been marked as delivered.' : 'Your order has shipped. Here are your delivery details.' ?></p>
<table role="presentation" style="width:100%;border-collapse:collapse;margin:0 0 28px;text-align:left">
    <tr><td style="padding:12px 0;border-top:1px solid #dce3d6;color:#58675e">Carrier</td><td style="padding:12px 0;border-top:1px solid #dce3d6"><?= h($carrier) ?></td></tr>
    <tr><td style="padding:12px 0;border-block:1px solid #dce3d6;color:#58675e">Tracking number</td><td style="padding:12px 0;border-block:1px solid #dce3d6"><?= h($trackingNumber) ?></td></tr>
</table>
<p style="margin:0 0 22px"><a href="<?= h($trackingUrl) ?>" style="display:inline-block;padding:12px 22px;background:#24584f;color:white;border-radius:6px;text-decoration:none;font-weight:600">Track your order</a></p>
<p style="font-size:14px;color:#58675e">Sign in with the account you used to place this order.</p>
<?php if ($delivered) : ?>
<p style="margin-top:24px">How was your order? <a href="<?= h($reviewUrl) ?>" style="color:#24584f">Leave a product review</a>.</p>
<?php endif; ?>
