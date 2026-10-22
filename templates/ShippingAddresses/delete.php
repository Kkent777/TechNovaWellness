<?php $this->assign('title', 'Delete delivery address'); ?>
<section class="section">
    <div class="container address-book">
        <div class="section-heading">
            <span class="eyebrow">Your delivery addresses</span>
            <h1>Delete this address?</h1>
            <p>Check the address below before removing it from your address book.</p>
        </div>
        <article class="panel">
            <h2><?= h($address->label) ?></h2>
            <?= $this->element('shipping_address', compact('address')) ?>
            <?php if ($selected) : ?>
                <p>This is your currently selected address. After deleting it, select another saved address
                    or add a new one before your next checkout.</p>
            <?php endif; ?>
            <p>Existing orders and payments already started keep their original delivery details.</p>
            <p>This deletion cannot be undone. You can add the address again if needed.</p>
            <?= $this->Form->create(null, ['url' => '/shipping/' . $address->id . '/delete', 'type' => 'post']) ?>
                <div class="button-row">
                    <?= $this->Html->link('Cancel', '/shipping', ['class' => 'button button-secondary']) ?>
                    <?= $this->Form->button('Delete address', ['class' => 'button danger']) ?>
                </div>
            <?= $this->Form->end() ?>
        </article>
    </div>
</section>
