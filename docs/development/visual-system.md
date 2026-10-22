# Tech Nova Wellness visual system

Updated 2026-10-08. The shared theme covers public shopping, customer accounts,
management screens and public error states. Keep new routes in this system.

## Source and presentation

The visual references are MotionSites' Wellness Balance, Luxury Botanical and
Modern Dental Clinic public previews. These previews informed product imagery,
spacing, heading hierarchy and care-led presentation. Paid source code and complete
external sites were not accessible and were not copied. Only existing local project
images and bundled Raleway fonts are used.

## Shared implementation

- `webroot/css/wellness.css` owns the current tokens and component presentation;
  it loads after the structural base and refinements. Avoid additional page themes.
- The shared layout supplies `data-page="Controller-action"` for limited component
  sizing, active navigation, cart counts and the administrator workspace navigation.
- Use deep teal `#24584f`, pale sage `#eaf0e6`, off-white `#fafbf7`, dark text
  `#213c34` and secondary text `#58675e`. These standard text combinations exceed
  4.5:1 contrast. Warning states retain textual labels in addition to colour.
- Use local Wellness Sans for controls and operational content. Georgia display
  headings belong to the home, product presentation and account introduction.
- Share `.panel`, `.page-links`, `.back-link`, `.table-wrap`, `.order-pagination`,
  form controls and button variants. Primary and secondary actions remain distinct.
- `templates/element/account_intro.php` is shared by account and password forms.
  Its photograph and supporting prose collapse on small screens.
- Four-column catalogue grids become three, two and one column. Long management
  tables scroll inside their labelled region; the document does not scroll sideways.
- Split detail pages retain their existing safe parent return routes and query context.
- Public 404 and 500 responses use the same theme. Development error diagnostics
  retain CakePHP's existing development layout.

## Verification boundary

Testing uses isolated synthetic records. Visual checks do not establish real Stripe
payments, provider CAPTCHA operation or hosted deployment. No migrations are added by
this visual change. Release still requires the environment workflow and explicit scope.
