<?php $this->assign('title', 'Contact and shipping details'); ?>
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
<section class="login-section">
    <div class="container">
        <?= $this->element('account_intro') ?>
        <div class="login-card">
            <span class="eyebrow">Before checkout</span>
            <h1>Contact and shipping details</h1>
            <p>Save your delivery details here. Next, review your cart and select Secure checkout to pay.</p>
            <p class="required-note">All fields are required except Address line 2.</p>
            <?= $this->Form->create($customer, ['url' => '/shipping']) ?>
                <fieldset class="registration-fields shipping-fields">
                    <legend>Contact details</legend>
                    <p class="required-note">Include your country calling code in the phone number, for example +61 400 123 456.</p>
                    <?= $this->Form->control('first_name', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'given-name']) ?>
                    <?= $this->Form->control('last_name', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'family-name']) ?>
                    <?= $this->Form->control('phone', ['type' => 'tel', 'required' => true, 'maxlength' => 30, 'autocomplete' => 'tel', 'help' => 'Include your country code, for example +61 400 123 456.']) ?>
                </fieldset>
                <fieldset class="registration-fields shipping-fields">
                    <legend>Delivery address</legend>
                    <?= $this->Form->control('address_line_1', ['label' => 'Address line 1', 'required' => true, 'maxlength' => 255, 'autocomplete' => 'address-line1']) ?>
                    <?= $this->Form->control('address_line_2', ['label' => 'Address line 2 (optional)', 'required' => false, 'maxlength' => 255, 'autocomplete' => 'address-line2']) ?>
                    <?= $this->Form->control('city', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'address-level2']) ?>
                    <?= $this->Form->control('state_province', ['label' => 'State / province', 'required' => true, 'maxlength' => 100, 'autocomplete' => 'address-level1']) ?>
                    <?= $this->Form->control('postal_code', ['label' => 'Postcode', 'required' => true, 'maxlength' => 30, 'autocomplete' => 'postal-code']) ?>
                    <?= $this->Form->control('country_code', ['type' => 'select', 'label' => 'Country', 'options' => $countries, 'required' => true, 'default' => 'AU', 'autocomplete' => 'country']) ?>
                </fieldset>
                <?= $this->Form->button('Save and review cart') ?>
            <?= $this->Form->end() ?>
            <p><?= $this->Html->link('Back to cart', '/cart') ?></p>
        </div>
    </div>
</section>
