<?php $this->assign('title', 'Forgot password'); ?>
<section class="login-section"><div class="container">
        <?= $this->element('account_intro') ?><div class="login-card">
    <span class="eyebrow"><?= h(ucfirst($accountRole)) ?> account recovery · Step 1 of 3</span>
    <h1>Forgot password?</h1>
    <p>Enter your account email. We’ll send a six-digit code, valid for 15 minutes. Check your spam folder too.</p>
    <p class="required-note">Email and the security check are required.</p>
    <?= $this->Form->create(null) ?>
        <?= $this->Form->control('email', ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'maxlength' => 255]) ?>
        <div class="g-recaptcha" data-size="compact" data-sitekey="<?= h($recaptchaSiteKey) ?>" data-callback="resetRecaptchaVerified"></div>
        <?= $this->Form->button('Send verification code', ['id' => 'recovery-submit', 'disabled' => true]) ?>
    <?= $this->Form->end() ?>
    <p><?= $this->Html->link('Back to login', $recoveryBase . '/login') ?></p>
</div></div></section>
<?php $this->Html->script('https://www.google.com/recaptcha/api.js', ['block' => true, 'defer' => true]); ?>
<?php $this->Html->scriptStart(['block' => true]); ?>
window.resetRecaptchaVerified=function(){document.getElementById('recovery-submit').disabled=false};
<?php $this->Html->scriptEnd(); ?>
