<?php
$this->assign('title', 'Administrator login');
$loginUrl = ['controller' => 'Admins', 'action' => 'login'];
$redirect = $this->request->getQuery('redirect');
if (is_string($redirect) && $redirect !== '') {
    $loginUrl['?'] = ['redirect' => $redirect];
}
?>
<section class="login-section"><div class="container login-grid">
        <?= $this->element('account_intro') ?><div class="login-card"><span class="eyebrow">Secure administration</span><h1>Administrator login</h1><p>Authorised administrators only. Email, password and the security check are required.</p>
            <nav class="button-row" aria-label="Account type">
                <?= $this->Html->link('Customer login', '/login#customer-login', ['class' => 'button button-secondary']) ?>
                <?= $this->Html->link('Admin login', '#admin-login', ['class' => 'button', 'aria-current' => 'page']) ?>
            </nav>
            <?= $this->Form->create(null, ['url' => $loginUrl, 'id' => 'admin-login']) ?><?php if (is_string($redirect) && $redirect !== '') :
    ?><?= $this->Form->hidden('redirect', ['value' => $redirect]) ?><?php
                                                                                                                                                                                                             endif; ?><?= $this->Form->control('email', ['type' => 'email', 'autocomplete' => 'username', 'required' => true]) ?><?= $this->Form->control('password_hash', ['type' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password', 'id' => 'admin-password', 'required' => true]) ?><label class="check"><input type="checkbox" id="show-password"> Show password</label><div class="g-recaptcha" data-size="compact" data-sitekey="<?= h($recaptchaSiteKey) ?>" data-callback="recaptchaVerified"></div><?= $this->Form->button('Log in', ['class' => 'button full', 'id' => 'login-submit', 'disabled' => true]) ?><?= $this->Form->end() ?><p><?= $this->Html->link('Forgot password?', '/admin/forgot-password') ?></p></div><?= $this->element('image_placeholder', ['name' => 'admin-login-wellness-team.jpg', 'alt' => 'A calm workplace setting for an aged-care wellness team.', 'ratio' => 'portrait']) ?></div></section>
<?php $this->Html->script('https://www.google.com/recaptcha/api.js', ['block' => true, 'defer' => true]); ?>
<?php $this->Html->scriptStart(['block' => true]); ?>window.recaptchaVerified=function(){document.getElementById('login-submit').disabled=false};<?php $this->Html->scriptEnd(); ?>
<?php $this->Html->scriptStart(['block' => true]); ?>document.getElementById('show-password').addEventListener('change',function(){document.getElementById('admin-password').type=this.checked?'text':'password';});<?php $this->Html->scriptEnd(); ?>
