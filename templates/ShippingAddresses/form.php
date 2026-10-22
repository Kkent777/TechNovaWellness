<?php $this->assign('title', $editing ? 'Edit delivery address' : 'Add a delivery address'); ?>
<?php
$countryCodes = preg_split(
    '/\s+/',
    'AU AF AX AL DZ AS AD AO AI AQ AG AR AM AW AT AZ BS BH BD BB BY BE BZ BJ BM BT BO BQ BA BW BV BR IO BN BG BF BI CV KH CM CA KY CF TD CL CN CX CC CO KM CG CD CK CR CI HR CU CW CY CZ DK DJ DM DO EC EG SV GQ ER EE SZ ET FK FO FJ FI FR GF PF TF GA GM GE DE GH GI GR GL GD GP GU GT GG GN GW GY HT HM VA HN HK HU IS IN ID IR IQ IE IM IL IT JM JP JE JO KZ KE KI KP KR KW KG LA LV LB LS LR LY LI LT LU MO MG MW MY MV ML MT MH MQ MR MU YT MX FM MD MC MN ME MS MA MZ MM NA NR NP NL NC NZ NI NE NG NU NF MK MP NO OM PK PW PS PA PG PY PE PH PN PL PT PR QA RE RO RU RW BL SH KN LC MF PM VC WS SM ST SA SN RS SC SL SG SX SK SI SB SO ZA GS SS ES LK SD SR SJ SE CH SY TW TJ TZ TH TL TG TK TO TT TN TR TM TC TV UG UA AE GB US UM UY UZ VU VE VN VG VI WF EH YE ZM ZW',
    -1,
    PREG_SPLIT_NO_EMPTY,
);
$countries = [];
foreach ($countryCodes as $countryCode) {
    $countries[$countryCode] = Locale::getDisplayRegion('und-' . $countryCode, 'en') ?: $countryCode;
}
?>
<?php
$groups = [
    'Recipient contact details' => [
        'first_name' => ['First name', 'Alex', 'Use the first name of the person receiving the delivery.', 'given-name', 100],
        'last_name' => ['Last name', 'Taylor', 'Use the recipient’s family name or surname.', 'family-name', 100],
        'phone' => ['Phone number', '+61 400 123 456', 'Include the country calling code so the courier can contact the recipient.', 'tel', 30],
    ],
    'Delivery address' => [
        'address_line_1' => ['Address line 1', '123 Collins Street', 'Enter the street number and street name.', 'address-line1', 255],
        'address_line_2' => ['Address line 2 (optional)', 'Apartment 5, Level 2', 'Add a unit, apartment, suite or building name if needed. Otherwise leave this blank.', 'address-line2', 255],
        'city' => ['Suburb / city', 'Melbourne', 'Enter the suburb, town or city for this address.', 'address-level2', 100],
        'state_province' => ['State / province', 'VIC', 'Use the state or province name or abbreviation, for example VIC or Victoria.', 'address-level1', 100],
        'postal_code' => ['Postcode / ZIP code', '3000', 'Use the postcode for this delivery address. International letters and spaces are accepted.', 'postal-code', 30],
    ],
];
?>
<section class="login-section">
    <div class="container">
        <?= $this->element('account_intro') ?>
        <div class="login-card">
            <span class="eyebrow">Your address book</span>
            <h1><?= $editing ? 'Edit delivery address' : 'Add a delivery address' ?></h1>
            <p>Use the recipient’s details, even if you are ordering for someone else. Examples are hints, not pre-filled answers.</p>
            <p class="required-note">All fields are required except Address name and Address line 2.</p>
            <?= $this->Form->create($address, ['url' => $editing ? '/shipping/' . $address->id . '/edit' : '/shipping/add']) ?>
                <div class="shipping-field">
                    <?= $this->Form->control('label', ['label' => 'Address name (optional)', 'maxlength' => 50, 'required' => false, 'placeholder' => 'Home, Work or Mum’s place', 'aria-describedby' => 'address-label-hint']) ?>
                    <p id="address-label-hint" class="field-hint">Give this address a name to recognise it later. If left blank, it will be called “Saved address”.</p>
                </div>
                <?php foreach ($groups as $legend => $fields) : ?>
                    <fieldset class="registration-fields shipping-fields">
                        <legend><?= h($legend) ?></legend>
                        <?php foreach ($fields as $field => [$label, $example, $hint, $autocomplete, $max]) : ?>
                            <div class="shipping-field">
                                <?= $this->Form->control($field, [
                                    'label' => $label,
                                    'type' => $field === 'phone' ? 'tel' : 'text',
                                    'required' => $field !== 'address_line_2',
                                    'maxlength' => $max,
                                    'autocomplete' => $autocomplete,
                                    'placeholder' => $example,
                                    'aria-describedby' => $field . '-hint',
                                ]) ?>
                                <p id="<?= h($field) ?>-hint" class="field-hint"><?= h($hint) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
                <div class="shipping-field">
                    <?= $this->Form->control('country_code', ['type' => 'select', 'label' => 'Country', 'options' => $countries, 'required' => true, 'default' => 'AU', 'autocomplete' => 'country', 'aria-describedby' => 'country-hint']) ?>
                    <p id="country-hint" class="field-hint">Choose the country where this address is located. Australia is selected initially.</p>
                </div>
                <?= $this->Form->control('use_for_checkout', ['type' => 'checkbox', 'value' => '1', 'checked' => $this->request->getData('use_for_checkout', '1') === '1', 'label' => 'Use this address for my next checkout']) ?>
                <?= $this->Form->button('Save address') ?>
            <?= $this->Form->end() ?>
            <p><?= $this->Html->link('Back to saved addresses', '/shipping') ?></p>
        </div>
    </div>
</section>
