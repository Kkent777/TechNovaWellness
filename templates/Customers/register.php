<?php
use App\Validation\PasswordPolicy;

$this->assign('title', 'Create account'); ?>
<section class="login-section">
    <div class="container">
        <?= $this->element('account_intro') ?>
        <div class="login-card">
            <span class="eyebrow">Customer account</span>
            <h1>Create your account</h1>
            <p>Create an account to shop and manage your orders. Add your delivery details before checkout.</p>
            <p class="required-note">All fields are required.</p>
            <?= $this->Form->create($customer) ?>
                <fieldset class="registration-fields">
                    <legend>Login details</legend>
                <p id="password-rules" class="required-note"><?= h(PasswordPolicy::MESSAGE) ?></p>
                <?= $this->Form->control('email', ['type' => 'email', 'autocomplete' => 'email', 'required' => true]) ?>
                <?= $this->Form->control('password', [
                    'type' => 'password',
                    'autocomplete' => 'new-password',
                    'aria-describedby' => 'password-rules',
                    'minlength' => 12,
                    'required' => true,
                ]) ?>
                <?= $this->Form->control('password_confirmation', [
                    'type' => 'password',
                    'label' => 'Confirm password',
                    'required' => true,
                    'autocomplete' => 'new-password',
                ]) ?>
                <label class="check">
                    <input type="checkbox" id="show-password" aria-controls="password password-confirmation"> Show password
                </label>
                </fieldset>
                <div class="g-recaptcha" data-size="compact" data-sitekey="<?= h($recaptchaSiteKey) ?>"
                     data-callback="customerRegistrationRecaptchaVerified"></div>
                <?= $this->Form->error('recaptcha') ?>
                <?= $this->Form->button('Create account', [
                    'id' => 'customer-registration-submit',
                    'disabled' => true,
                ]) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</section>
<?php $this->Html->script('https://www.google.com/recaptcha/api.js', ['block' => true, 'defer' => true]); ?>
<?php $this->Html->scriptStart(['block' => true]); ?>
window.customerRegistrationRecaptchaVerified=function(){document.getElementById('customer-registration-submit').disabled=false};
document.getElementById('show-password').addEventListener('change', function () {
    var type = this.checked ? 'text' : 'password';
    document.getElementById('password').type = type;
    document.getElementById('password-confirmation').type = type;
});
<?php $this->Html->scriptEnd(); ?>
