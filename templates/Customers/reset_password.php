<?php
use App\Validation\PasswordPolicy;

$this->assign('title', 'Reset password'); ?>
<section class="login-section">
    <div class="container">
        <?= $this->element('account_intro') ?>
        <div class="login-card">
            <span class="eyebrow">Customer account</span>
            <h1>Reset password</h1>
            <p><?= h(PasswordPolicy::MESSAGE) ?></p>
            <?= $this->Form->create() ?>
                <?= $this->Form->control('password', [
                    'type' => 'password',
                    'autocomplete' => 'new-password',
                    'minlength' => 12,
                    'required' => true,
                ]) ?>
                <?= $this->Form->control('password_confirmation', [
                    'type' => 'password',
                    'label' => 'Confirm password',
                    'autocomplete' => 'new-password',
                    'minlength' => 12,
                    'required' => true,
                ]) ?>
                <?= $this->Form->button('Reset password') ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</section>
