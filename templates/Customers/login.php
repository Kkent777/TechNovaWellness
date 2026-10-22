<?php
$this->assign('title', 'Login');
$redirect = $this->request->getQuery('redirect');
?>
<section class="login-section">
    <div class="container">
        <?= $this->element('account_intro') ?>
        <div class="login-card">
            <span class="eyebrow">Account access</span>
            <h1>Login</h1>
            <p>Choose the account you want to use.</p>
            <div class="button-row" aria-label="Account type">
                <a class="button" href="#customer-login">Customer login</a>
                <?= $this->Html->link('Admin login', '/admin/login', ['class' => 'button button-secondary']) ?>
            </div>
            <div id="customer-login" class="login-choice">
                <h2>Customer login</h2>
                <p class="required-note">Email, password and the security check are required.</p>
                <?= $this->Form->create(null) ?>
                    <?php if (is_string($redirect) && $redirect !== '') : ?>
                        <?= $this->Form->hidden('redirect', ['value' => $redirect]) ?>
                    <?php endif; ?>
                    <?= $this->Form->control('email', ['type' => 'email', 'autocomplete' => 'email', 'required' => true]) ?>
                    <?= $this->Form->control('password', [
                        'type' => 'password',
                        'autocomplete' => 'current-password',
                        'required' => true,
                    ]) ?>
                    <label class="check">
                        <input type="checkbox" id="show-password" aria-controls="password"> Show password
                    </label>
                    <div class="g-recaptcha" data-size="compact" data-sitekey="<?= h($recaptchaSiteKey) ?>"
                         data-callback="customerRecaptchaVerified"></div>
                    <?= $this->Form->button('Log in', ['id' => 'customer-login-submit', 'disabled' => true]) ?>
                <?= $this->Form->end() ?>
                <p>New customer? <?= $this->Html->link('Create an account', '/register') ?></p>
                <p><?= $this->Html->link('Forgot password?', '/forgot-password') ?></p>
            </div>
        </div>
    </div>
</section>
<?php $this->Html->script('https://www.google.com/recaptcha/api.js', ['block' => true, 'defer' => true]); ?>
<?php $this->Html->scriptStart(['block' => true]); ?>
window.customerRecaptchaVerified=function(){document.getElementById('customer-login-submit').disabled=false};
document.getElementById('show-password').addEventListener('change', function () {
    document.getElementById('password').type = this.checked ? 'text' : 'password';
});
<?php $this->Html->scriptEnd(); ?>
