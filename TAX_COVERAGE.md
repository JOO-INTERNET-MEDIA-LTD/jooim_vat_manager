# Tax coverage and community testing

`jooim_vat_manager` 1.00.00 is a development preview for physical goods on PrestaShop 8.x and 9.x. The Back Office can verify a seller number through VIES (including XI) or Norway’s Business Register. The preview has one opt-in checkout integration and a separate tax decision engine for testing rules.

| Market | Available for testing | Checkout status |
| --- | --- | --- |
| EU | Domestic supply, intra-EU B2B, distance sales including OSS and the EUR 10,000 origin threshold, import including IOSS and conditional SME treatment. | Optional checkout treatment for eligible B2B deliveries from a warehouse in a supported EU VAT territory to another supported VAT territory. Requires a VIES-confirmed dispatch-country VAT number, an approved carrier and a verified buyer. Sellers can be established abroad. |
| Great Britain | Domestic supply, low-value direct imports including eligible B2B reverse charge, and import above the consignment limit. | A seller established in Great Britain may use an independently verified dispatch registration for a supported EU or Northern Ireland warehouse. Direct Great Britain consignments use configured PrestaShop tax rules. |
| Northern Ireland | Separate sample cases for EU goods movements, GB movements, imports and eligible IOSS. | Eligible B2B goods movements between Northern Ireland and the EU require a verified XI number on the Northern Ireland side and a BT address. The invoice identifies the applicable exemption or zero-rating basis for the dispatch territory. |
| Canada | Domestic GST or HST, relevant provincial components and import scenarios. | A Canadian seller may use a verified dispatch registration for an eligible warehouse. Direct Canadian consignments use configured PrestaShop tax rules. |
| Norway | Domestic MVA, imports and eligible VOEC, with the low-value limit per item. | A Norwegian seller may use a verified dispatch registration for an eligible warehouse. Direct Norwegian consignments use configured PrestaShop tax rules. |

The pilot retains a deliberately smaller scope for special territories. For Cyprus use an address within the EU VAT territory with a Cyprus Post postcode. Postal format checks support validation. The merchant must confirm the assigned warehouse, the actual carrier route and any applicable special-area rules. Known special postal ranges in Spain, Finland, France, Germany, Italy, Denmark and Greece are excluded from the pilot. Correct PrestaShop country, address and carrier configuration still matters. For an out-of-scope transaction, the shop’s existing PrestaShop settings determine the amount. Review those settings for any route you sell to. [European Commission territorial scope](https://taxation-customs.ec.europa.eu/taxation/vat/vat-directive/how-does-vat-work/territorial-scope_en) · [Åland Post](https://www.alandpost.ax/en/private/sending/postal-code-search) · [Greek Ministry of Education, Mount Athos](https://religiousaffairs.minedu.gov.gr/en/directorates/directorate-for-religious-education-and-interfaith-relations/department-for-ecclesiastical-and-religious-education/model-ecclesiastical-schools/school-units)

Full release coverage requires reviewed, effective-dated rate packs for supported product categories and jurisdictions, evidence for seller registrations and customer status, complete shipping and importer data, verified payment integrations, reconciliation with invoices and credit slips, and reporting workflows. Checkout confirmation and a VIES result are distinct from evidence of actual transport. Keep evidence for the applied regime and file applicable declarations with the competent authority. [EU cross-border VAT](https://europa.eu/youreurope/business/finance-and-tax/vat/cross-border-vat/) · [Slovak Financial Administration](https://www.financnasprava.sk/sk/podnikatelia/dane/dan-z-pridanej-hodnoty/dodanie-tovaru-do-zo-zahranici)

## Reproduce a rule without a store

From the Git checkout, run the bundled scenarios with PHP 8.1 or later.

```sh
php tools/check-tax-scenarios.php tests/fixtures/tax-scenarios.json
php tests/domain.php
```

Copy the JSON file and keep a single case when reporting an issue. Set `origin`, `destination`, `buyerType`, `date`, `mode`, `province` for Canada, and any route facts. Monetary fields that end in `Minor` are integers. The turnover values for the EU origin threshold are EUR cents exclusive of VAT across relevant sales channels, including the current sale in the current-year figure. Use `originThresholdEligible` only for confirmed non-monetary conditions, such as a sole EU establishment in the origin country and no election to tax at destination. A scenario can use `requiresTerritorialReview` to flag a special or ambiguous tax area.

The fixture rates and registration references are synthetic. `READY_FOR_RECONCILIATION` reports an offline calculation to compare with the expected result. `REVIEW_REQUIRED` includes a reason when facts or an approved matching rule are missing. Remove `approvalReference` to exercise routing without an amount. The checker makes no registry requests and writes nothing to PrestaShop.

## Report an issue

Open a GitHub issue describing the tax scenario or checkout discrepancy. Include a short synthetic reproduction, the exact module, PrestaShop and PHP versions, and a link to the official guidance supporting the expected outcome. For checkout reports, include the native payment module and whether totals differ between the cart, payment, order and invoice. Replace actual names, addresses, identifiers and logs with synthetic examples before posting. [Open a GitHub issue](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)

## Official sources

- [EU VAT Directive](https://taxation-customs.ec.europa.eu/taxation/vat/vat-directive_en) and [European Commission OSS and IOSS guidance](https://vat-one-stop-shop.ec.europa.eu/one-stop-shop_en).
- [HMRC overseas goods](https://www.gov.uk/guidance/vat-and-overseas-goods-sold-directly-to-customers-in-the-uk), [Northern Ireland and EU goods](https://www.gov.uk/guidance/vat-on-movements-of-goods-between-northern-ireland-and-the-eu) [IOSS eligibility](https://www.gov.uk/guidance/check-if-you-can-register-for-the-vat-import-one-stop-shop-scheme) and [HMRC VAT guide for the Isle of Man](https://www.gov.uk/guidance/vat-guide-notice-700).
- [Canada Revenue Agency place of supply](https://www.canada.ca/en/revenue-agency/services/tax/businesses/topics/gst-hst-businesses/charge-collect-place-supply.html) and [GST/HST rates and collection](https://www.canada.ca/en/revenue-agency/services/tax/businesses/topics/gst-hst-businesses/charge-collect-which-rate.html).
- [Norwegian Tax Administration VOEC](https://www.skatteetaten.no/en/business-and-organisation/vat-and-duties/vat/foreign/e-commerce-voec/) and [shipping goods under VOEC](https://www.skatteetaten.no/en/business-and-organisation/vat-and-duties/vat/foreign/e-commerce-voec/sending-goods-under-the-voec-scheme/).
