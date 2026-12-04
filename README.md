# VAT Number Verification

Verify VAT numbers through VIES and recalculate VAT for eligible cross-border business purchases.

**Community preview · 1.00.01**

Targets PrestaShop 8.x from 8.0.0 and PrestaShop 9.x. The module requires 64-bit PHP 8.1 or later. Use a PHP version supported by your PrestaShop release. The EU business checkout is an opt-in community preview. [PrestaShop 8 requirements](https://devdocs.prestashop-project.org/8/basics/installation/system-requirements/) · [PrestaShop 9 requirements](https://devdocs.prestashop-project.org/9/basics/installation/system-requirements/)

Authorized Back Office employees can manage multiple seller and location profiles for each shop. EU business checkout is disabled by default. When enabled with an eligible cart, PrestaShop calculates the checkout, order and invoice without VAT.

The development tax engine selects dated, shop-bound rules for the EU, Great Britain, Northern Ireland, Canada's provinces and territories, and Norway. These calculations are exercised with synthetic fixtures outside checkout. The checkout scope below uses the official VIES registry and merchant-selected compatible payment methods. Other jurisdiction policies remain available for development fixtures.

See [Tax coverage and community testing](TAX_COVERAGE.md) for the jurisdiction matrix, offline scenario checker and GitHub issue instructions.

## User guides by language

Select a guide for installation, VIES VAT number verification, eligible B2B orders, and reviewing orders in Back Office.

[English](README.md) · [Български](README.bg.md) · [Čeština](README.cs.md) · [Dansk](README.da.md) · [Deutsch](README.de.md) · [Ελληνικά](README.el.md) · [Español](README.es.md)
[Eesti](README.et.md) · [Suomi](README.fi.md) · [Français](README.fr.md) · [Gaeilge](README.ga.md) · [Hrvatski](README.hr.md) · [Magyar](README.hu.md) · [Íslenska](README.is.md)
[Italiano](README.it.md) · [Lëtzebuergesch](README.lb.md) · [Lietuvių](README.lt.md) · [Latviešu](README.lv.md) · [Malti](README.mt.md) · [Norsk bokmål](README.nb.md) · [Nederlands](README.nl.md)
[Polski](README.pl.md) · [Português](README.pt.md) · [Română](README.ro.md) · [Slovenčina](README.sk.md) · [Slovenščina](README.sl.md) · [Svenska](README.sv.md) · [Українська](README.uk.md)

## Local verification

```sh
php tests/domain.php
php tools/check-tax-scenarios.php tests/fixtures/tax-scenarios.json
php tests/platform.php 8.0.0
php tests/platform.php 8.1.0
php tests/platform.php 8.2.3
php tests/platform.php 9.0.0
php tests/platform.php 9.1.0
php tests/platform.php 9.2.1
php tests/platform.php 1.7.8.11 --unsupported
php tests/platform.php 10.0.0 --unsupported
python3 tools/build-candidate.py
```

The platform tests use doubles and in-memory SQLite. They cover the module lifecycle contract, Back Office validation and shop-scoped storage. The checkout pilot also has a separate local integration check with synthetic buyer and seller verification data. Use the same theme, delivery rules and payment configuration as the intended shop during staging acceptance.

## Installation and updates

1. Download the installation ZIP and matching `.zip.sha256` file from **Assets** in the [GitHub release](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases). Put both files in the same directory and verify the checksum with `shasum -a 256 -c jooim_vat_manager-v1.00.00.zip.sha256` on macOS, or `sha256sum -c` with the same file on Linux.
2. Upload the installation ZIP in **Module Manager**. In multishop, switch to an individual shop before configuring checkout or managing profiles. Changes apply only to the selected shop.
3. When replacing an earlier candidate with the same version, open **Settings** in each configured shop to register the order review hooks. Save enabled EU checkout settings again in each participating shop. Retest the configured carrier and each enabled payment method.

Use a staging copy and synthetic customer data for tests. Use the named installation ZIP from **Assets** for Module Manager. Before updating or removing the module, back up its profile and audit tables with the shop's orders. These tables are retained on uninstall.

## Back Office

The settings screen follows the JOObox portfolio layout. **Settings** lists the draft profiles for the selected shop. Use **Add profile** or the edit icon to open a separate form. The delete icon opens a confirmation dialog. The profile uses PrestaShop country and shop currency lists and displays the shop time zone. Establishments, warehouses and tax registrations use optional sections with structured fields. **Manual** explains each field and how to manage profiles.

The profile can store a VAT number. **Save and verify VAT number** checks the number in VIES for the EU and Northern Ireland (XI), or in the Norwegian Business Register. The profile keeps the result and time of the check. For Slovakia, follow the link to the Financial Administration's register for domestic VAT payer status. The editor also links to the official UK and Canadian services for manual checks. Verification results are displayed in Back Office.

The update check shows the installed version, latest public GitHub release, last check and status. **Check now** requests a refresh once the cached result is five minutes old. The module expects the installation ZIP and its matching `.zip.sha256` file in the release assets. Update installation is manual.

An older development build with one profile per shop is migrated in place when an authorized employee first opens Settings. Existing profiles, revisions and audit records are retained.

## Languages

English is the source language. The module bundles native PrestaShop translations for 38 locales covering 28 languages. The catalogues include the settings, manual, order review, storefront and invoice wording. Belgium includes Dutch, French and German, Luxembourg includes Luxembourgish, French and German, Canada includes English and French, and Ireland includes Irish and English. Norwegian Bokmål is bundled for both `nb-NO` and `no-NO`. Some regional catalogues share terminology from the corresponding base language.

Install the required PrestaShop language packs before selecting the language in the employee profile or storefront. Merchant wording can be edited in **International → Translations → Installed modules translations**. The invoice uses the language recorded on the order.

## EU business checkout

1. Select the shop to configure. Add exactly one dispatch warehouse to the seller profile and enter its country and postcode. Verify the seller VAT number for that territory in VIES and renew verification every 30 days. A seller established elsewhere can enter a separate VAT number in the warehouse section, including a UK, Canadian or Norwegian seller with an EU warehouse. For a Northern Ireland warehouse use a BT postcode and XI registration. The profile table shows checkout readiness. An incomplete profile includes the concrete reason and a link to the relevant field. The seller selector offers ready profiles.
2. In **Settings → EU business checkout**, choose the verified profile and the delivery carrier. Confirm that the carrier dispatches ordinary goods from that warehouse abroad and keep evidence of actual delivery. In **Payment methods for EU business checkout**, select one or more compatible methods. The module supports native PrestaShop bank transfer (`ps_wirepayment`), cheque (`ps_checkpayment`) and cash on delivery (`ps_cashondelivery`), JOObox Cash on Delivery with its fee integration, and compatible GP webpay. An unavailable option shows the technical name of its installed module. Other installed payment modules can still serve ordinary orders.
3. Check **Checkout status** before testing. It identifies blockers such as unavailable selected payment methods, stale seller verification or an unavailable carrier. The module retains submitted selections when validation fails. A complete configuration blocked by shop prerequisites is stored as a draft and only activates after you explicitly enable and save it again. Enter the company and VAT number, confirm the addresses, choose delivery within the buyer’s VAT territory and outside the warehouse VAT territory, and confirm the configured carrier. The checkout recalculates after confirmation of the carrier. The billing and delivery street addresses can differ.
4. Check the total and confirm payment. The module revalidates the signed quote, cart, tax decision and amount before the payment module creates the order. For GP webpay the linked native order is also checked before the charge request is sent. The order retains a linked audit decision and the invoice shows the applicable legal basis and the VAT numbers used for the transaction. Test each enabled method in staging and compare checkout, order, invoice and gateway totals.

Changing the route, choosing local pickup or losing a valid VIES result removes the automatic exemption. The checkout falls back to the shop’s tax rules. The first implementation covers a single parcel, ordinary physical goods and the classic multistep PrestaShop checkout. Cart-level scopes with eco-tax, gift wrapping, packs, virtual items, external carriers or complex tax and payment integrations remain outside this pilot. Keep evidence of dispatch and delivery and submit the required declarations. Direct shipments from Great Britain, Canada or Norway and deliveries outside the supported VAT territories follow the shop’s configured tax rules. Export, import and cross-border reporting decisions for those routes require a separate workflow. See [tax coverage](TAX_COVERAGE.md).

### Troubleshoot checkout

| Symptom | What to check |
| --- | --- |
| The seller profile is missing from the selector | Open **Checkout readiness** in the profile table. Check the legal name, exactly one eligible dispatch warehouse with its postcode, and a VIES-confirmed VAT number for its territory. A check from a domestic registry alone does not qualify the profile for checkout. |
| VAT verification is pending, unconfirmed or unavailable | Use **Save and verify VAT number** for an automatic check. For an unconfirmed result, check the number and its issuing territory, including whether it is enabled for EU transactions. For an unavailable result, retry when the service recovers. [European Commission VIES guidance](https://europa.eu/youreurope/business/finance-and-tax/vat/check-vat-number-vies/index_en.htm) |
| The enable checkbox clears after saving | Read **Checkout status**. A complete configuration can be saved as a draft if shop taxation is disabled, legacy VAT-number handling is enabled, the shipping and wrapping tax mode uses the cart's average tax rate, or another enabled module supplies the tax manager. Resolve the reported condition, explicitly enable the feature and save again. |
| A payment option is missing | Check the reason next to the method in **Settings**, and verify the method's PrestaShop restrictions for the shop, customer, carrier and currency. Select at least one compatible method for the exempt checkout. Other methods remain available for ordinary checkouts according to the shop's payment settings. |
| The cart or catalogue still shows VAT | The calculation runs in classic checkout after an eligible carrier is confirmed. A login or a VAT number alone does not change catalogue prices. Billing and delivery may have different street addresses, but their VAT territories must match and differ from the warehouse territory. If the route is ineligible or VIES does not confirm the buyer, the shop tax rules apply. |
| Checkout asks for payment confirmation again | Review the displayed amount and confirm again. Changes to items, addresses, shipping or payment can invalidate the existing quote. A quote is valid for up to ten minutes, or until the buyer verification expires if that comes first. |
| Checkout stops after a seller profile edit | Reopen the profile and renew VIES verification if required. Save checkout settings again to apply the new profile revision. |
| The VAT review column or action is missing | Open **Settings** in the affected shop after replacing an earlier candidate. Check the employee's access to the shop and order view or edit permissions. The review action requires an order with a linked exemption audit. |

### Staging acceptance and rollback

| Test order | Expected result |
| --- | --- |
| Verified company on an eligible route with the configured carrier | The total recalculates at the payment step. Compare the amount in checkout, the order, the PDF invoice, and the payment provider for every enabled method. Confirm that the VAT review action records the review. |
| Domestic delivery, mismatched VAT territories, an invalid number or unavailable VIES | The shop's standard tax calculation applies. |
| Change the address, carrier, cart or payment after the payment step appears | Review the updated total. Confirm that an earlier quote cannot create an order at the previous amount. |
| Second shop or ordinary retail checkout | Check that the selected profile, carrier and payment methods apply only to the configured shop and that ordinary purchases keep the shop's regular tax and payment settings. |

To pause automated exemptions, clear **Enable EU business checkout in this shop** and save **Checkout settings**. Repeat for each affected shop. Keep existing orders, invoices and audit data together. If a card payment is already in progress, reconcile it in the provider and PrestaShop before deciding what action to take.

### Review exempt orders

Back Office **Orders** shows a **VAT review** column. An order linked to an exemption decision starts at **VAT exempt · Review required**, including earlier orders with a linked audit decision. Open the order to see the VAT numbers and the VAT territories recorded at checkout. Verify the company details and delivery evidence before dispatch, then select **Mark VAT review complete**. The module records the employee and UTC time. Payment and fulfilment continue to use PrestaShop's order statuses. In multishop, open the settings once in each shop after replacing an earlier candidate to register the order review hooks.

### Compatible offline module versions

| Module | Compatible versions |
| --- | --- |
| `ps_checkpayment` | 2.0.6 and 2.1.0, plus 2.0.0–2.0.5 on PrestaShop 8. |
| `ps_cashondelivery` | 2.0.0 and 2.0.1, plus 3.0.0 on PrestaShop 8.2 and later. |

Select an unpaid order status and enable the method in the shop's payment settings. The unmodified PrestaShop Checkout (`ps_checkout`) requires a separate integration for creating and confirming PayPal payments, including their asynchronous notifications.

### Payment integration for other providers

Payment modules can implement the version 1 contract using `jooimVatCheckoutController(int $contractVersion): ?string` and `supportsJooimVatCheckout(Cart $cart): bool`. Return the lowercase controller name for version 1 and `null` for other versions. Report eligibility for the actual cart, including method configuration, currency, carrier and customer restrictions. This check must work before the exemption is applied and must not create remote payment attempts.

Register a native `paymentOptions` option with an action equal to `Link::getModuleLink($name, $entry, [], true)` and let classic checkout send a local POST. Use a standard `ModuleFrontController` entry. VAT Manager binds the `jooim_vat_quote` hidden input to the selected module and verifies it in the server request before order creation. A provider receiving that parameter must require `jooimVatApprovedAmount($cart, $name)` to return a payable amount, fail closed for absent approval, and check the amount and currency against the provider’s exact representation before charging. Version 1 expects the provider to create a pending native order first and verify the exemption audit with `jooimVatOrderIsExempt($order)`. Use that order’s amount and currency for the provider request, and reconcile the provider’s signed response against the stored attempt and order. The exemption is never determined again from callback input. An embedded form or external action URL cannot receive a version 1 quote.

JOObox Cash on Delivery uses contract version 2. VAT Manager checks its amount restrictions with the exempt cart. The COD controller adds the signed fee through native cart APIs, validates its own checkout signature and asks VAT Manager to verify and record the actual amount before creating the order. The regular payment rules continue to govern local pickup.

## Support and license

Distributed under the [Joobox Module License 1.0](LICENSE). Each storefront using the module must retain a visible, clickable footer link with the anchor text `joobox.eu` pointing to `https://joobox.eu/`. The module uses the shared JOObox footer attribution protocol to display a single credit alongside other JOObox modules.

[JOObox support](https://support.joobox.eu) · [GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager)
