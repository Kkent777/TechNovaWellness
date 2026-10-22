<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;
use Cake\Error\Debugger;

$this->setLayout('error');
$this->assign('title', 'Temporarily unavailable');

if (Configure::read('debug')) :
    $this->setLayout('dev_error');

    $this->assign('title', $message);
    $this->assign('templateName', 'error500.php');

    $this->start('file');
    ?>
    <?php if ($error instanceof Error) : ?>
        <?php $file = $error->getFile() ?>
        <?php $line = $error->getLine() ?>
    <strong>Error in: </strong>
        <?= $this->Html->link(sprintf('%s, line %s', Debugger::trimPath($file), $line), Debugger::editorUrl($file, $line)); ?>
    <?php endif; ?>
    <?php
    echo $this->element('auto_table_warning');

    $this->end();
endif;
?>
<?php if (Configure::read('debug')) : ?>
<h2><?= __d('cake', 'An Internal Error Has Occurred.') ?></h2>
<p class="error">
    <strong><?= __d('cake', 'Error') ?>: </strong>
    <?= h($message) ?>
</p>
<?php else : ?>
<section class="error-page" aria-labelledby="error-title">
    <span class="error-code">500</span>
    <p class="eyebrow">Temporarily unavailable</p>
    <h1 id="error-title">We couldn’t complete that request.</h1>
    <p>Please try again in a moment. If you were making a payment, check your orders before paying again.</p>
    <div class="button-row">
        <?= $this->Html->link('Return home', '/', ['class' => 'button']) ?>
        <?= $this->Html->link('Contact us', '/contact', ['class' => 'button button-secondary']) ?>
    </div>
</section>
<?php endif; ?>
