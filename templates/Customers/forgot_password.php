<?php $this->assign('title', 'Forgot password'); ?>
<section class="login-section">
    <div class="container">
        <?= $this->element('account_intro') ?>
        <div class="login-card">
            <span class="eyebrow">Customer account</span>
            <h1>Forgot password</h1>
            <p>Enter your email address. If it matches an active account, we will send reset instructions.</p>
            <?= $this->Form->create() ?>
                <?= $this->Form->control('email', [
                    'type' => 'email',
                    'autocomplete' => 'email',
                    'required' => true,
                ]) ?>
                <div class="g-recaptcha" data-sitekey="<?= h($recaptchaSiteKey) ?>"
                     data-callback="customerResetRecaptchaVerified"></div>
                <?= $this->Form->button('Send reset instructions', [
                    'id' => 'customer-reset-submit',
                    'disabled' => true,
                ]) ?>
            <?= $this->Form->end() ?>
            <p><?= $this->Html->link('Back to customer login', '/login') ?></p>
        </div>
    </div>
</section>
<?php $this->Html->script('https://www.google.com/recaptcha/api.js', ['block' => true, 'defer' => true]); ?>
<?php $this->Html->scriptStart(['block' => true]); ?>
window.customerResetRecaptchaVerified=function(){document.getElementById('customer-reset-submit').disabled=false};
<?php $this->Html->scriptEnd(); ?>
