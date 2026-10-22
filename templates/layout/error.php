<?php
/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @since         0.10.0
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 * @var \App\View\AppView $this
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title') ?: 'Page not found') ?> | Tech Nova Wellness</title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->css(['app', 'refinements.css?v=20260914-404-center']) ?>
    <?= $this->Html->css('wellness.css?v=20261008-unified') ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="error-layout">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="container header-inner">
            <?= $this->Html->link(
                $this->Html->image('/img/tech-nova-wellness-logo.png', [
                    'alt' => 'Tech Nova Wellness home',
                    'class' => 'brand-logo',
                ]) . '<span class="brand-name">Tech Nova Wellness</span>',
                '/',
                ['class' => 'brand', 'escape' => false],
            ) ?>
            <nav aria-label="Primary navigation" class="primary-nav">
                <?= $this->Html->link('Home', '/') ?>
                <?= $this->Html->link('Shop', '/products') ?>
                <?= $this->Html->link('Contact', '/contact') ?>
            </nav>
        </div>
    </header>
    <main id="main-content" class="error-main">
        <div class="container">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </div>
    </main>
</body>
</html>
