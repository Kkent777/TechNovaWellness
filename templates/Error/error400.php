<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;

$this->setLayout('error');
$statusCode = $this->getResponse()->getStatusCode();
$isNotFound = $statusCode === 404;

if (Configure::read('debug')) :
    $this->setLayout('dev_error');

    $this->assign('title', $message);
    $this->assign('templateName', 'error400.php');

    $this->start('file');
    echo $this->element('auto_table_warning');
    $this->end();
endif;
?>
<section class="error-page" aria-labelledby="error-title">
    <span class="error-code"><?= $isNotFound ? '404' : h((string)$statusCode) ?></span>
    <p class="eyebrow"><?= $isNotFound ? 'Page not found' : 'Something went wrong' ?></p>
    <h1 id="error-title">
        <?= $isNotFound ? 'We couldn’t find that page.' : h($message) ?>
    </h1>
    <p>
        <?= $isNotFound
            ? 'The link may be outdated or the page may have moved. '
                . 'You can return home or continue browsing our wellness products.'
            : 'Please return to the home page and try again.' ?>
    </p>
    <div class="button-row">
        <?= $this->Html->link('Return home', '/', ['class' => 'button']) ?>
        <?= $this->Html->link('Browse products', '/products', ['class' => 'button button-secondary']) ?>
    </div>
</section>
