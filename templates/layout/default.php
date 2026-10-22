<?php
$role = $this->request->getSession()->read('Auth.role');
$isAdmin = $role === 'admin';
$path = $this->request->getPath();
$page = $this->request->getParam('controller') . '-' . $this->request->getParam('action');
$cartCount = $this->Cart->itemCount();
$isCustomer = $this->request->getSession()->read('Auth.role') === 'customer';
?>
<!doctype html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title') ?: 'Tech Nova Wellness') ?></title>
    <?= $this->Html->css('app') ?>
    <?= $this->Html->css('refinements.css?v=20260914-checkout-center') ?>
    <?= $this->Html->css('wellness.css?v=20261012-iteration-feedback') ?>
    <?= $this->fetch('css') ?>
</head>
<body class="<?= $isAdmin ? 'admin-workspace' : 'storefront' ?>" data-page="<?= h($page) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header">
    <div class="container header-inner">
        <?= $this->Html->link(
            $this->Html->image($this->Content->get('site_logo'), ['alt' => $this->Content->get('site_name') . ' home', 'class' => 'brand-logo'])
                . '<span class="brand-name">' . $this->PlainText->inline($this->Content->get('site_name')) . '</span>',
            '/',
            ['class' => 'brand', 'escape' => false],
        ) ?>
        <?php if ($isAdmin && $this->request->getAttribute('identity')) : ?>
            <span class="workspace-label">Admin workspace</span>
        <?php endif; ?>
        <nav aria-label="Primary navigation" class="primary-nav">
            <?php if ($isAdmin && $this->request->getAttribute('identity')) : ?>
                <?= $this->Html->link('Enquiries', '/admin/enquiries', ['aria-current' => str_starts_with($this->request->getPath(), '/admin/enquiries') ? 'page' : null]) ?>
                <?= $this->Html->link('Orders', '/admin/orders', ['aria-current' => str_starts_with($this->request->getPath(), '/admin/orders') ? 'page' : null]) ?>
                <?= $this->Html->link('Products', '/admin/products', ['aria-current' => str_starts_with($this->request->getPath(), '/admin/products') ? 'page' : null]) ?>
                <?= $this->Html->link('Reviews', '/admin/reviews', ['aria-current' => str_starts_with($this->request->getPath(), '/admin/reviews') ? 'page' : null]) ?>
                <?= $this->Html->link('Feedback', '/admin/feedback', ['aria-current' => str_starts_with($this->request->getPath(), '/admin/feedback') ? 'page' : null]) ?>
                <?= $this->Html->link('Website content', '/admin/content', ['aria-current' => str_starts_with($this->request->getPath(), '/admin/content') ? 'page' : null]) ?>
                <?= $this->Html->link('Checkout review', '/admin/checkouts', ['aria-current' => str_starts_with($this->request->getPath(), '/admin/checkouts') ? 'page' : null]) ?>
                <?= $this->Form->postLink('Log out', '/admin/logout', ['class' => 'nav-button']) ?>
            <?php else : ?>
                <?= $this->Html->link('Home', '/', ['aria-current' => $path === '/' ? 'page' : null]) ?>
                <?= $this->Html->link('Shop', '/products', ['aria-current' => str_starts_with($path, '/products') ? 'page' : null]) ?>
                <?= $this->Html->link('Contact', '/contact', ['aria-current' => str_starts_with($path, '/contact') ? 'page' : null]) ?>
                <?= $this->Html->link(
                    '<span class="cart-label">Cart</span> <span class="cart-count" data-cart-count aria-hidden="true">' . $cartCount . '</span>',
                    '/cart',
                    ['escape' => false, 'data-cart-link' => true,
                        'aria-current' => $path === '/cart' ? 'page' : null,
                        'aria-label' => 'Cart, ' . $cartCount . ($cartCount === 1 ? ' item' : ' items')],
                ) ?>
                <?php if ($isCustomer) : ?>
                    <?= $this->Html->link('Shipping details', '/shipping', ['aria-current' => str_starts_with($path, '/shipping') ? 'page' : null]) ?>
                    <?= $this->Html->link('My orders', '/orders', ['aria-current' => str_starts_with($path, '/orders') ? 'page' : null]) ?>
                    <?= $this->Html->link('Feedback', '/feedback', ['aria-current' => str_starts_with($path, '/feedback') ? 'page' : null]) ?>
                    <?= $this->Form->postLink('Log out', '/logout', ['class' => 'nav-button']) ?>
                <?php else : ?>
                    <?= $this->Html->link('Login', '/login', ['class' => 'admin-login-link']) ?>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main-content">
    <div class="container flash-wrap"><?= $this->Flash->render() ?></div>
    <?= $this->fetch('content') ?>
</main>
<footer><div class="container footer-grid"><div><strong><?= $this->PlainText->inline($this->Content->get('site_name')) ?></strong><div class="prose-text cms-copy"><?= $this->PlainText->block($this->Content->get('footer_description')) ?></div><small>&copy; <?= date('Y') ?> <?= $this->PlainText->inline($this->Content->get('site_name')) ?></small></div><div><strong>Contact</strong><p><a href="mailto:<?= h($this->Content->get('contact_email')) ?>"><?= h($this->Content->get('contact_email')) ?></a><?php if ($this->Content->get('contact_phone') !== '') : ?><br><?= $this->PlainText->inline($this->Content->get('contact_phone')) ?><?php endif; ?><br><?= $this->PlainText->inline($this->Content->get('business_hours')) ?></p></div><nav class="footer-nav" aria-label="Footer navigation"><strong>Explore</strong><?= $this->Html->link('Home', '/') ?><?= $this->Html->link('Shop', '/products') ?><?= $this->Html->link('Cart', '/cart') ?><?= $this->Html->link('Contact', '/contact') ?><?php if (!$isCustomer && !$isAdmin) : ?><?= $this->Html->link('Login', '/login') ?><?php endif; ?></nav></div></footer>
<script nonce="<?= h($this->getRequest()->getAttribute('cspScriptNonce')) ?>">
// Choose Google's supported horizontal widget when the form has enough room.
// This runs before the deferred reCAPTCHA loader; narrow forms keep compact mode.
document.querySelectorAll('.g-recaptcha').forEach(function (widget) {
    var parent = widget.parentElement;
    var style = window.getComputedStyle(parent);
    var available = parent.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
    var wide = available >= 304;
    widget.dataset.size = wide ? 'normal' : 'compact';
    widget.style.width = wide ? '304px' : '164px';
});
</script>
<?= $this->fetch('script') ?>
</body>
</html>
