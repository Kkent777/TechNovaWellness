<?php
use App\Validation\PasswordPolicy;

$this->assign('title', 'Set a new password'); ?>
<section class="login-section"><div class="container">
        <?= $this->element('account_intro') ?><div class="login-card">
    <span class="eyebrow"><?= h(ucfirst($accountRole)) ?> account recovery · Step 3 of 3</span>
    <h1>Set a new password</h1>
    <p><?= h(PasswordPolicy::MESSAGE) ?></p>
    <p class="required-note">Both fields are required.</p>
    <?= $this->Form->create(null) ?>
        <?= $this->Form->control('password', ['type' => 'password', 'label' => 'New password', 'autocomplete' => 'new-password', 'minlength' => 12, 'required' => true]) ?>
        <?= $this->Form->control('password_confirmation', ['type' => 'password', 'label' => 'Confirm new password', 'autocomplete' => 'new-password', 'required' => true]) ?>
        <?= $this->Form->button('Save new password') ?>
    <?= $this->Form->end() ?>
</div></div></section>
