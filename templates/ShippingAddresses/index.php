<?php $this->assign('title', 'Your delivery addresses'); ?>
<section class="section">
    <div class="container address-book">
        <div class="section-heading">
            <span class="eyebrow">Before checkout</span>
            <h1>Your delivery addresses</h1>
            <p>Save addresses for home, work or another recipient. Choose the one to use for your next checkout.</p>
            <p>Your previous orders keep the delivery details used when they were placed.</p>
        </div>
        <div class="button-row address-book-actions">
            <?= $this->Html->link('Add a new address', '/shipping/add', ['class' => 'button']) ?>
            <?= $this->Html->link('Back to cart', '/cart', ['class' => 'button button-secondary']) ?>
        </div>
        <?php if ($addresses->isEmpty()) : ?>
            <div class="empty">
                <h2>No saved addresses yet</h2>
                <p>Add the recipient’s contact details and delivery address. You can save more than one and choose before payment.</p>
            </div>
        <?php else : ?>
            <?= $this->Form->create(null, ['url' => '/shipping/select']) ?>
                <fieldset class="address-options">
                    <legend>Select a delivery address</legend>
                    <?php foreach ($addresses as $address) : ?>
                        <?php $selected = (int)$customer->selected_shipping_address_id === (int)$address->id; ?>
                        <article class="panel address-card<?= $selected ? ' address-card--selected' : '' ?>">
                            <div class="address-choice">
                                <input type="radio" name="address_id" value="<?= h((string)$address->id) ?>"
                                       id="delivery-address-<?= h((string)$address->id) ?>" required
                                       <?= $selected ? 'checked' : '' ?>
                                       aria-describedby="address-summary-<?= h((string)$address->id) ?>">
                                <label for="delivery-address-<?= h((string)$address->id) ?>">
                                    <?= h($address->label) ?>
                                    <?php if ($selected) : ?><span class="address-status"><?= $selectedAddress ? 'Currently selected' : 'Needs completion' ?></span><?php endif; ?>
                                </label>
                            </div>
                            <div id="address-summary-<?= h((string)$address->id) ?>">
                                <?= $this->element('shipping_address', compact('address')) ?>
                            </div>
                            <div class="button-row">
                                <?= $this->Html->link(
                                    'Edit address',
                                    '/shipping/' . $address->id . '/edit',
                                    ['class' => 'button button-secondary small'],
                                ) ?>
                                <?= $this->Html->link(
                                    'Delete address',
                                    '/shipping/' . $address->id . '/delete',
                                    ['class' => 'button danger small'],
                                ) ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </fieldset>
                <p class="required-note">Selecting a radio button alone does not save your choice. Confirm below before returning to the cart.</p>
                <?= $this->Form->button('Use selected address and review cart') ?>
            <?= $this->Form->end() ?>
        <?php endif; ?>
    </div>
</section>
