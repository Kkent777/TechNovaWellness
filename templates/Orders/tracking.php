<?php
use App\Service\PageContext;
$query = PageContext::query($this->getRequest()->getQueryParams());
$context = PageContext::suffix($query);
$this->Paginator->options(['url' => ['controller' => 'Orders', 'action' => 'tracking', $order->id, '?' => $query]]);
$this->assign('title', 'Tracking for order #' . $order->id);
?>
<section class="section"><div class="container">
    <?= $this->element('back_link', ['url' => '/admin/orders' . '/' . $order->id . $context, 'label' => 'Back to order']) ?>
    <header class="page-heading"><span class="eyebrow">Delivery</span><h1>Tracking for order #<?= h((string)$order->id) ?></h1></header>
    <?= $this->element('order_tracking_form', ['order' => $order] + (isset($trackingError) ? compact('trackingError') : [])) ?>
    <?php $emailResult = $this->Flash->render('orderNotification_' . $order->id); ?>
    <?php if ($emailUpdate?->email_required || $emailResult) : ?>
    <section class="delivery-email" aria-labelledby="delivery-email-heading">
        <h2 id="delivery-email-heading">Customer notification</h2>
        <div class="order-email-result__message">
            <?= $emailResult ?>
        </div>
        <?php if ($emailUpdate?->email_required) : ?>
        <?php if ($emailUpdate->email_sent_at) : ?>
            <p>Email sent <?= h($this->AustralianDate->format($emailUpdate->email_sent_at)) ?>.</p>
        <?php elseif ($emailUpdate->email_sending_at) : ?>
            <?php if ($emailUpdate->email_sending_at < \Cake\I18n\DateTime::now()->subMinutes(5)) : ?>
                <p>The email result is unconfirmed. Check the customer’s inbox before resending.</p>
                <?= $this->Form->create(null, ['url' => '/admin/orders/' . $order->id . '/notifications/' . $emailUpdate->id . '/send' . $context]) ?>
                <?= $this->Form->control('confirm_resend', ['type' => 'checkbox', 'value' => '1', 'required' => true, 'label' => 'I checked the inbox and want to send again. This may send a duplicate email.']) ?>
                <?= $this->Form->button('Send again', ['class' => 'button button-secondary small']) ?>
                <?= $this->Form->end() ?>
            <?php else : ?>
                <p>Email submission is in progress. Check back in five minutes if the result is still unconfirmed.</p>
            <?php endif; ?>
        <?php else : ?>
            <p>The latest delivery email has not been sent yet.</p>
            <?= $this->Form->postButton('Retry email', '/admin/orders/' . $order->id . '/notifications/' . $emailUpdate->id . '/send' . $context, ['class' => 'button button-secondary small']) ?>
        <?php endif; ?>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?= $this->element('order_tracking', compact('order', 'updates')) ?>
    <?php if ($this->Paginator->total() > 1) : ?>
        <nav aria-label="Delivery update pages"><ul class="order-pagination"><?= $this->Paginator->prev('Previous') ?> <?= $this->Paginator->numbers() ?> <?= $this->Paginator->next('Next') ?></ul></nav>
    <?php endif; ?>
</div></section>
