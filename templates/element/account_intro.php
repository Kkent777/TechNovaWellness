<?php
$adminAccount = $this->request->getSession()->read('Auth.role') === 'admin'
    || str_starts_with($this->request->getPath(), '/admin/');
?>
<aside class="account-intro" aria-label="<?= $adminAccount ? 'Administration' : 'Your account' ?>">
    <span class="eyebrow">Tech Nova Wellness</span>
    <h2><?= $adminAccount ? 'Care, thoughtfully managed.' : 'Your care, connected.' ?></h2>
    <p><?= $adminAccount
        ? 'A shared space to manage products, orders, enquiries and website content.'
        : 'Keep your purchases, delivery details and support together in one place.' ?></p>
    <?= $this->element('image_placeholder', [
        'name' => $adminAccount ? 'admin-login-wellness-team.jpg' : 'about-wellness-conversation.jpg',
        'alt' => $adminAccount
            ? 'A care team working together in a welcoming environment.'
            : 'A care professional listening to an older adult.',
        'ratio' => 'landscape',
    ]) ?>
</aside>
