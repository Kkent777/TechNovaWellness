<?php $this->assign('title', 'Verify reset code'); ?>
<section class="login-section"><div class="container">
        <?= $this->element('account_intro') ?><div class="login-card">
    <span class="eyebrow"><?= h(ucfirst($accountRole)) ?> account recovery · Step 2 of 3</span>
    <h1>Check your email</h1>
    <p>Enter the six-digit code in this browser. It expires after 15 minutes and allows five attempts.</p>
    <?= $this->Form->create(null) ?>
        <?= $this->Form->control('code', ['type' => 'text', 'label' => 'Verification code (required)', 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'pattern' => '[0-9]{6}', 'minlength' => 6, 'maxlength' => 6, 'required' => true]) ?>
        <?= $this->Form->button('Verify code') ?>
    <?= $this->Form->end() ?>
    <p>No email? Check spam or <?= $this->Html->link('request a new code', $recoveryBase . '/forgot-password') ?>. A new code replaces the old one.</p>
</div></div></section>
