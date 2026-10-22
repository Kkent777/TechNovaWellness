<address class="shipping-address">
    <strong><?= h(trim((string)$address->first_name . ' ' . (string)$address->last_name)) ?></strong><br>
    <?= h($address->address_line_1) ?><br>
    <?php if ($address->address_line_2) : ?><?= h($address->address_line_2) ?><br><?php endif; ?>
    <?= h(implode(', ', array_filter([$address->city, $address->state_province, $address->postal_code]))) ?><br>
    <?= h(Locale::getDisplayRegion('und-' . (string)$address->country_code, 'en') ?: $address->country_code) ?><br>
    <span>Phone: <?= h($address->phone) ?></span>
</address>
