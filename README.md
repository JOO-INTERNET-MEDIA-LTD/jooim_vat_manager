# JOObox VAT Manager – International Tax Compliance

**Community preview · 1.00.00**

Targets PrestaShop 8.x from 8.0.0 and PrestaShop 9.x. The module requires 64-bit PHP 8.1 or later. Use a PHP version supported by your PrestaShop release. The EU business checkout is an opt-in staging candidate.

Authorized Back Office employees can manage multiple seller and location profiles for each shop. EU business checkout is disabled by default. When enabled with an eligible cart, PrestaShop calculates the checkout, order and invoice without VAT.

The development tax engine selects dated, shop-bound rules for the EU, Great Britain, Northern Ireland, Canada's provinces and territories, and Norway. These calculations are exercised with synthetic fixtures outside checkout. The checkout scope below uses the official VIES registry and merchant-selected compatible payment methods. Other jurisdiction policies remain available for development fixtures.

See [Tax coverage and community testing](TAX_COVERAGE.md) for the jurisdiction matrix, offline scenario checker and GitHub issue instructions.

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

## Installation for isolated testing

Use the candidate ZIP and verify its SHA256 before uploading it in PrestaShop Module Manager. If replacing an earlier candidate with the same version, open the settings for the intended shop and save the enabled EU checkout settings again to register the checkout hook. In multishop, select an individual shop before managing its profiles. Use synthetic profile data in staging and keep credentials out of profiles. The draft tables are retained on uninstall.

## Back Office

The settings screen follows the JOObox portfolio layout. **Settings** lists the draft profiles for the selected shop. Use **Add profile** or the edit icon to open a separate form. The delete icon opens a confirmation dialog. The profile uses PrestaShop country and shop currency lists and displays the shop time zone. Establishments, warehouses and tax registrations use optional sections with structured fields. **Manual** explains each field and how to manage profiles.

The profile can store a VAT number. **Save and verify VAT number** checks the number in VIES for the EU and Northern Ireland (XI), or in the Norwegian Business Register. The profile keeps the result and time of the check. For Slovakia, follow the link to the Financial Administration's register for domestic VAT payer status. The editor also links to the official UK and Canadian services for manual checks. Verification results are displayed in Back Office.

The update check shows the installed version, latest public GitHub release, last check and status. **Check now** refreshes the result. A private repository must be opened on GitHub with an authorized account. Install only the release asset ZIP and verify its SHA256.

An older development build with one profile per shop is migrated in place when an authorized employee first opens Settings. Existing profiles, revisions and audit records are retained.

## Languages

English is the source language. The module bundles native PrestaShop translations for 38 locales covering 28 languages. The catalogues include the settings, manual, order review, storefront and invoice wording. Belgium includes Dutch, French and German, Luxembourg includes Luxembourgish, French and German, Canada includes English and French, and Ireland includes Irish and English. Norwegian Bokmål is bundled for both `nb-NO` and `no-NO`. Some regional catalogues share terminology from the corresponding base language.

Install the required PrestaShop language packs before selecting the language in the employee profile or storefront. Merchant wording can be edited in **International → Translations → Installed modules translations**. The invoice uses the language recorded on the order.

## EU business checkout

1. Select the shop to configure. Add exactly one dispatch warehouse to the seller profile and enter its country and postcode. Verify the seller VAT number for that territory in VIES and renew verification every 30 days. A seller established elsewhere can enter a separate VAT number in the warehouse section, including a UK, Canadian or Norwegian seller with an EU warehouse. For a Northern Ireland warehouse use a BT postcode and XI registration. The profile table shows checkout readiness. An incomplete profile includes the concrete reason and a link to the relevant field. The seller selector offers ready profiles.
2. In **Settings → EU business checkout**, choose the verified profile and the delivery carrier. Confirm that the carrier dispatches ordinary goods from that warehouse abroad and keep evidence of actual delivery. In **Payment methods for EU business checkout**, select one or more compatible methods. The module supports native PrestaShop bank transfer (`ps_wirepayment`), cheque (`ps_checkpayment`) and cash on delivery (`ps_cashondelivery`), JOObox Cash on Delivery with its fee integration, compatible GP webpay, and the locally adapted eCard VÚB 1.7.8 (`ecardvub`). An unavailable option shows the technical name of its installed module. Other installed payment modules can still serve ordinary orders.
3. Check **Checkout status** before testing. It identifies blockers such as unavailable selected payment methods, stale seller verification or an unavailable carrier. The module retains submitted selections when validation fails. A complete configuration blocked by shop prerequisites is stored as a draft and only activates after you explicitly enable and save it again. Enter the company and VAT number, confirm the addresses, choose delivery within the buyer’s VAT territory and outside the warehouse VAT territory, and confirm the configured carrier. The checkout recalculates after confirmation of the carrier. The billing and delivery street addresses can differ.
4. Check the total and confirm payment. The module revalidates the signed quote, cart, tax decision and amount before the payment module creates the order. For GP webpay the linked native order is also checked before the charge request is sent. The order retains a linked audit decision and the invoice shows the applicable legal basis and the VAT numbers used for the transaction. Test each enabled method in staging and compare checkout, order, invoice and gateway totals.

Changing the route, choosing local pickup or losing a valid VIES result removes the automatic exemption. The checkout falls back to the shop’s tax rules. The first implementation covers a single parcel, ordinary physical goods and the classic multistep PrestaShop checkout. Cart-level scopes with eco-tax, gift wrapping, packs, virtual items, external carriers or complex tax and payment integrations remain outside this pilot. Keep evidence of dispatch and delivery and submit the required declarations. Direct shipments from Great Britain, Canada or Norway and deliveries outside the supported VAT territories follow the shop’s configured tax rules. Export, import and cross-border reporting decisions for those routes require a separate workflow. See [tax coverage](TAX_COVERAGE.md).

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

### eCard VÚB 1.7.8

Install the compatible local build of your licensed Caleydon module and the matching VAT Manager build. In eCard, select **Create the order before payment**, **3D PayHosting**, **Hash Version 2** and **Auth**. Keep the module's debugging option off and use the bank's test endpoint for your test transactions. Map an unpaid waiting state and a paid, valid success state. Keep VAT Manager installed while eCard VAT orders are pending.

The adapter preserves the bank callback URL. It saves the pending order, exact two-decimal amount, currency and request nonce before redirection. The bank return must match the signed order and nonce and the saved amount and currency before the module updates the order. The original eCard module remains a separately licensed dependency. The public VAT Manager ZIP includes only the JOObox integration code. Test successful, rejected and cancelled card payments in the bank sandbox before production use.

## Support and license

Distributed under the [Joobox Module License 1.0](LICENSE). Each storefront using the module must retain a visible, clickable footer link with the anchor text `joobox.eu` pointing to `https://joobox.eu/`. The module uses the shared JOObox footer attribution protocol to display a single credit alongside other JOObox modules.

[JOObox support](https://support.joobox.eu) · [GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager)
