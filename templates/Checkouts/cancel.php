<?php $this->assign('title', 'Payment not completed'); ?>
<section class="section"><div class="container confirmation-wrap"><div class="panel confirmation-card checkout-cancelled">
<span class="confirmation-icon" aria-hidden="true">↩</span>
<h1>You returned from payment</h1>
<p>Your cart has been kept. Returning here does not cancel an active payment or release reserved stock.</p>
<p>Review your checkout to continue or explicitly cancel it. If payment is being confirmed, do not pay again.</p>
<?= $this->Html->link('Review checkout', '/checkout/review', ['class' => 'button']) ?>
</div></div></section>
