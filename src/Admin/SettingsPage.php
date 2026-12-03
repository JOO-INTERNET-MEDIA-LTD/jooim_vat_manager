<?php

namespace Joobox\VatManager\Admin;

use Joobox\VatManager\Domain\TaxContext;
use Joobox\VatManager\Infrastructure\EuCheckout;
use Joobox\VatManager\Infrastructure\GithubReleaseCheck;
use Joobox\VatManager\Infrastructure\MerchantProfile;
use Joobox\VatManager\Infrastructure\MerchantVatRegistry;

final class SettingsPage
{
    public function __construct(
        private readonly \Module $module,
        private readonly string $path,
        private readonly string $url,
        private readonly int $shop,
        private readonly string $token
    ) {
    }

    public function render(string $tab, string $content, array $update, bool $canRefresh, string $message): string
    {
        $shell = $this->asset('views/css/portfolio-admin.css');
        $css = $this->asset('views/css/admin.css');
        $script = $this->asset('views/js/admin.js');
        $html = '<link rel="stylesheet" href="' . $shell . '"><link rel="stylesheet" href="' . $css . '"><script defer src="' . $script . '"></script>';
        $html .= '<div class="joobox-admin jooim-vat-admin">' . $message . $this->support() . $this->updates($update, $canRefresh, $tab);
        $html .= '<section class="panel jb-settings"><div class="jb-heading">';
        $html .= '<img class="jooim-vat-module-icon" src="' . $this->asset('logo.png') . '" width="64" height="64" alt=""><div><h2>'
            . self::escape($this->module->displayName) . '</h2><span class="jb-version">v'
            . self::escape($this->module->version) . '</span></div></div>';
        $html .= '<nav class="jb-tabs" aria-label="' . $this->trans('Module sections', [], 'Modules.Jooimvatmanager.Admin') . '">';
        foreach (['settings' => $this->trans('Settings', [], 'Modules.Jooimvatmanager.Admin'), 'manual' => $this->trans('Manual', [], 'Modules.Jooimvatmanager.Admin')] as $id => $label) {
            $html .= '<a href="' . self::escape($this->tabUrl($id)) . '"' . ($tab === $id ? ' aria-current="page"' : '') . '>' . $label . '</a>';
        }
        return $html . '</nav><div class="jb-tab-content">' . $content . '</div></section></div>';
    }

    public function tabUrl(string $tab): string
    {
        return $tab === 'manual' ? $this->urlWith('vat_tab=manual') : $this->url;
    }

    private function asset(string $file): string
    {
        return self::escape($this->path . $file . '?v=' . substr(hash_file('sha256', dirname(__DIR__, 2) . '/' . $file), 0, 12));
    }

    private function support(): string
    {
        return '<section class="panel jb-support"><h3>' . $this->trans('Joobox support for this module', [], 'Modules.Jooimvatmanager.Admin') . '</h3><p>'
            . $this->trans('This free GitHub module is provided without individual technical support. Installation, configuration, production testing, updates and troubleshooting are available to customers of Joobox PrestaShop Cloud or another paid service expressly agreed with JOO INTERNET MEDIA LTD.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p><a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="https://support.joobox.eu">'
            . $this->trans('Get Joobox support', [], 'Modules.Jooimvatmanager.Admin') . '</a> <a class="btn btn-default" target="_blank" rel="noopener noreferrer" href="' . GithubReleaseCheck::REPOSITORY
            . '">GitHub</a></section>';
    }

    private function updates(array $release, bool $canRefresh, string $tab): string
    {
        $status = match ($release['status']) {
            'ok' => version_compare($release['version'], $this->module->version, '>')
                ? $this->trans('A new module version is available.', [], 'Modules.Jooimvatmanager.Admin')
                : $this->trans('The module is up to date.', [], 'Modules.Jooimvatmanager.Admin'),
            'missing_assets' => $this->trans('The release has no installation ZIP and SHA-256 assets.', [], 'Modules.Jooimvatmanager.Admin'),
            'unavailable' => $this->trans('No public release is available yet, or the repository is not publicly accessible.', [], 'Modules.Jooimvatmanager.Admin'),
            'unchecked' => $this->trans('The latest version has not been checked yet.', [], 'Modules.Jooimvatmanager.Admin'),
            default => $this->trans('Unable to verify the latest version from GitHub. Check releases manually.', [], 'Modules.Jooimvatmanager.Admin'),
        };
        $latest = $release['version'] !== '' ? self::escape($release['version']) : '—';
        $checked = $release['checked'] > 0 ? gmdate('Y-m-d H:i:s', $release['checked']) . ' UTC' : '—';
        $html = '<section class="panel jb-updates"><h3>' . $this->trans('Update check', [], 'Modules.Jooimvatmanager.Admin') . '</h3><div class="jb-update-metadata">';
        foreach ([
            $this->trans('Current module version', [], 'Modules.Jooimvatmanager.Admin') => self::escape($this->module->version),
            $this->trans('Latest version on GitHub', [], 'Modules.Jooimvatmanager.Admin') => $latest,
            $this->trans('Last checked', [], 'Modules.Jooimvatmanager.Admin') => $checked,
        ] as $label => $value) {
            $html .= '<p>' . $label . ': ' . $value . '</p>';
        }
        $html .= '</div><p class="jb-update-status" role="status"><strong>' . $this->trans('Update status', [], 'Modules.Jooimvatmanager.Admin') . ': ' . $status . '</strong></p>'
            . '<p class="jb-update-help">' . $this->trans('For PrestaShop installation, do not use GitHub automatic "Source code ZIP". Use only the installation ZIP file from the release assets.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p>';
        if ($canRefresh) {
            $html .= '<form method="post" action="' . self::escape($this->tabUrl($tab)) . '">' . $this->hidden('refresh')
                . '<button class="btn btn-default" type="submit">' . $this->trans('Check now', [], 'Modules.Jooimvatmanager.Admin') . '</button></form>';
        }
        return $html . '</section>';
    }

    public function checkoutSettings(
        array $settings,
        array $profiles,
        array $carriers,
        ?string $issue,
        array $paymentChoices,
        ?array $input = null,
        string $error = ''
    ): string
    {
        $form = $input ?? $settings;
        $choices = [];
        $savedProfile = null;
        $now = time();
        foreach ($profiles as $record) {
            $id = $record['id'];
            if ($id === $settings['profile']) {
                $savedProfile = $record;
            }
            if (EuCheckout::sellerEligible($record['profile'], $now)) {
                $choices[$id] = $record['profile']['legalName'];
            }
        }
        $enabled = $settings['enabled'];
        $paymentIssue = EuCheckout::paymentIssue($settings['payments'], $paymentChoices);
        $html = '<section class="jooim-vat-checkout" aria-labelledby="jooim-vat-checkout-heading"><h3 id="jooim-vat-checkout-heading">'
            . $this->trans('EU business checkout', [], 'Modules.Jooimvatmanager.Admin') . '</h3><p>'
            . $this->trans('For ordinary physical goods shipped from one warehouse in the EU VAT area or Northern Ireland. Checkout recalculates after confirmation of an approved carrier.', [], 'Modules.Jooimvatmanager.Admin') . '</p>';
        $status = match (true) {
            $issue === 'tax_manager_conflict', $issue === 'legacy_vat' => $this->trans('Another VAT calculation feature is active. Check the native VAT settings and tax modules.', [], 'Modules.Jooimvatmanager.Admin'),
            $issue === 'shipping_tax_mode' => $this->trans('Proportional shipping tax is enabled. This checkout requires the standard shipping tax calculation.', [], 'Modules.Jooimvatmanager.Admin'),
            $issue === 'tax_disabled' => $this->trans('PrestaShop taxes are disabled for this shop.', [], 'Modules.Jooimvatmanager.Admin'),
            $enabled && $savedProfile === null => $this->trans('The saved seller profile is missing. Select a ready profile and save the checkout settings.', [], 'Modules.Jooimvatmanager.Admin'),
            $enabled && !isset($choices[$settings['profile']]) => $this->trans('The saved seller profile needs attention. Correct it in the profile table or select another ready profile, then save.', [], 'Modules.Jooimvatmanager.Admin'),
            $enabled && $savedProfile['revision'] !== $settings['revision'] => $this->trans('The saved seller profile is ready and has changed. Save the checkout settings to apply the updated profile.', [], 'Modules.Jooimvatmanager.Admin'),
            $enabled && $paymentIssue !== null => $this->checkoutPaymentIssue($paymentIssue),
            !$enabled && !array_filter(array_column($paymentChoices, 'entry'))
                => $this->trans('No compatible payment method is available. Enable and configure a compatible payment module for this shop.', [], 'Modules.Jooimvatmanager.Admin'),
            $choices === [] => $this->trans('No seller profile is ready for EU business checkout.', [], 'Modules.Jooimvatmanager.Admin'),
            !$enabled && $settings['profile'] > 0 => $this->trans('Checkout settings are saved as a draft. Enable VAT exemption and save when the shop is ready.', [], 'Modules.Jooimvatmanager.Admin'),
            !$enabled => $this->trans('VAT exemption is disabled for this shop. Select the seller and carrier, confirm the dispatch conditions and save.', [], 'Modules.Jooimvatmanager.Admin'),
            !isset($carriers[$settings['carrier']]) => $this->trans('The saved carrier is unavailable. Select an active PrestaShop carrier and save again.', [], 'Modules.Jooimvatmanager.Admin'),
            default => $this->trans('VAT exemption is enabled. In checkout, confirm the addresses and the configured carrier to recalculate the total.', [], 'Modules.Jooimvatmanager.Admin'),
        };
        $html .= '<p class="jooim-vat-state" role="status"><strong>' . $this->trans('Checkout status', [], 'Modules.Jooimvatmanager.Admin') . '</strong> ' . $status . '</p>';
        $html .= $this->checkoutFormError($error);
        if ($choices === []) {
            $html .= '<p><a href="#jooim-vat-profiles">' . $this->trans('See what is missing in seller profiles', [], 'Modules.Jooimvatmanager.Admin') . '</a></p>';
        }
        $html .= '<form method="post" action="' . self::escape($this->url) . '">' . $this->hidden('checkout');
        $html .= '<p><label><input type="checkbox" name="vat_checkout_enabled" value="1"' . ($form['enabled'] ? ' checked' : '') . '> '
            . $this->trans('Enable EU business checkout for this shop', [], 'Modules.Jooimvatmanager.Admin') . '</label></p><div class="jooim-vat-grid">';
        $html .= $this->field('jooim-vat-checkout-profile', $this->trans('Seller profile', [], 'Modules.Jooimvatmanager.Admin'),
            $this->select('jooim-vat-checkout-profile', 'vat_checkout_profile', $choices, (string) $form['profile'],
                $choices ? $this->trans('Select a ready seller profile', [], 'Modules.Jooimvatmanager.Admin') : $this->trans('No profiles ready for checkout', [], 'Modules.Jooimvatmanager.Admin'), disabled: !$choices));
        $html .= $this->field('jooim-vat-checkout-carrier', $this->trans('Carrier for deliveries to EU businesses', [], 'Modules.Jooimvatmanager.Admin'),
            $this->select('jooim-vat-checkout-carrier', 'vat_checkout_carrier', $carriers, (string) $form['carrier'], $this->trans('Select a carrier', [], 'Modules.Jooimvatmanager.Admin'))
            . (!$carriers ? '<p class="help-block">' . $this->trans('No active standard PrestaShop carrier is available for this shop.', [], 'Modules.Jooimvatmanager.Admin') . '</p>' : ''));
        $html .= '</div>' . $this->checkoutPaymentChoices($paymentChoices, $form['payments']);
        $html .= '<p><label><input type="checkbox" name="vat_checkout_attest" value="1"' . ($form['confirmed'] ? ' checked' : '') . '> '
            . $this->trans('I confirm the seller is VAT registered where the goods are dispatched, the selected carrier delivers from this warehouse within the supported VAT territories, and the shop keeps transport evidence and files the required declarations.', [], 'Modules.Jooimvatmanager.Admin')
            . '</label></p><button type="submit" class="btn btn-primary">' . $this->trans('Save checkout settings', [], 'Modules.Jooimvatmanager.Admin') . '</button></form></section>';
        return $html;
    }

    private function checkoutPaymentChoices(array $choices, array $selected): string
    {
        $html = '<fieldset class="jooim-vat-payments"><legend>' . $this->trans('Payment methods for EU business checkout', [], 'Modules.Jooimvatmanager.Admin') . '</legend><p class="help-block">'
            . $this->trans('Choose one or more compatible methods for orders with VAT exemption. Other orders use the normal PrestaShop payment settings.', [], 'Modules.Jooimvatmanager.Admin') . '</p>';
        foreach ($selected as $name) {
            $choices[$name] ??= ['label' => $name, 'entry' => null];
        }
        foreach ($choices as $name => $choice) {
            $available = $choice['entry'] !== null;
            $html .= '<label><input type="checkbox" name="vat_checkout_payments[]" value="' . self::escape($name) . '"'
                . ($available ? '' : ' disabled') . (in_array($name, $selected, true) ? ' checked' : '') . '> '
                . self::escape($choice['label']) . ($available ? '' : ' <small>' . $this->checkoutPaymentReason($name)
                    . ' <code>' . self::escape($name) . '</code></small>') . '</label>';
        }
        return $html . '</fieldset>';
    }

    private function checkoutPaymentReason(string $name): string
    {
        return match ($name) {
            EuCheckout::WIRE => $this->trans('Configure the standard bank transfer module for this shop.', [], 'Modules.Jooimvatmanager.Admin'),
            EuCheckout::COD => $this->trans('Install the cash-on-delivery module with VAT Manager support.', [], 'Modules.Jooimvatmanager.Admin'),
            EuCheckout::NATIVE_COD, EuCheckout::CHEQUE => $this->trans('Use a supported version of the PrestaShop payment module and configure its unpaid order status.', [], 'Modules.Jooimvatmanager.Admin'),
            'ps_checkout' => $this->trans('PrestaShop Checkout requires an integration for its PayPal order and payment confirmation flow.', [], 'Modules.Jooimvatmanager.Admin'),
            'jooim_gpwebpay' => $this->trans('Install the GP webpay module with VAT Manager support.', [], 'Modules.Jooimvatmanager.Admin'),
            'ecardvub' => $this->trans('Use the compatible eCard VÚB 1.7.8 build. It requires the order-before-payment mode, Hash Version 2, Auth, valid order states and debugging off.', [], 'Modules.Jooimvatmanager.Admin'),
            'cm_ecardvub', 'cm_nestpay', 'nestpay' => $this->trans('The installed NestPay module requires a VAT Manager integration.', [], 'Modules.Jooimvatmanager.Admin'),
            default => $this->trans('This payment module does not provide a compatible VAT checkout integration.', [], 'Modules.Jooimvatmanager.Admin'),
        };
    }

    private function checkoutPaymentIssue(string $issue): string
    {
        return $issue === 'choose_payment' ? $this->trans('Choose at least one compatible payment method.', [], 'Modules.Jooimvatmanager.Admin')
            : $this->trans('A selected payment method is unavailable for VAT-exempt checkout. Check the installed payment modules and save the selection again.', [], 'Modules.Jooimvatmanager.Admin');
    }

    private function checkoutFormError(string $error): string
    {
        if ($error === '') {
            return '';
        }
        $message = match ($error) {
            'choose_profile' => $this->trans('Select a seller profile before enabling the VAT exemption.', [], 'Modules.Jooimvatmanager.Admin'),
            'profile_unavailable' => $this->trans('The selected seller profile needs attention. Follow the instruction in the profile table and save the checkout settings again.', [], 'Modules.Jooimvatmanager.Admin'),
            'choose_carrier' => $this->trans('Select a carrier for deliveries to EU businesses.', [], 'Modules.Jooimvatmanager.Admin'),
            'carrier_unavailable' => $this->trans('The selected carrier is unavailable. Choose an active standard PrestaShop carrier.', [], 'Modules.Jooimvatmanager.Admin'),
            'confirm_dispatch' => $this->trans('Confirm the dispatch conditions before enabling the VAT exemption.', [], 'Modules.Jooimvatmanager.Admin'),
            'choose_payment', 'payment_unavailable' => $this->checkoutPaymentIssue($error),
            default => $this->trans('Unable to save the checkout settings. Try again.', [], 'Modules.Jooimvatmanager.Admin'),
        };
        return '<p class="alert alert-danger" role="alert">' . $message . '</p>';
    }

    private function checkoutReadiness(array $record, int $now): string
    {
        $profile = $record['profile'];
        $issue = EuCheckout::sellerIssue($profile, $now);
        if ($issue === null) {
            return '<strong class="jooim-vat-readiness-ready">' . $this->trans('Ready for checkout', [], 'Modules.Jooimvatmanager.Admin') . '</strong>';
        }

        $usesDispatchNumber = $profile['dispatchVatNumber'] !== '';
        $vatCheck = $usesDispatchNumber ? $profile['dispatchVatCheck'] : $profile['vatCheck'];
        $warehouse = $profile['warehouses'][0] ?? [];
        $warehouseCountry = $warehouse['country'] ?? '';
        $warehouseNeedsPostcode = ($warehouse['postcode'] ?? '') === ''
            && (TaxContext::isEu($warehouseCountry) || ($warehouse['region'] ?? '') === 'GB-NIR');

        [$message, $section, $action] = match ($issue) {
            'seller_name' => [$this->trans('Enter the official name of the seller.', [], 'Modules.Jooimvatmanager.Admin'), 'name', $this->trans('Enter seller name', [], 'Modules.Jooimvatmanager.Admin')],
            'no_warehouse' => [$this->trans('The profile is missing the warehouse from which orders are shipped.', [], 'Modules.Jooimvatmanager.Admin'), 'warehouses', $this->trans('Add warehouse', [], 'Modules.Jooimvatmanager.Admin')],
            'multiple_warehouses' => [$this->trans('Select a profile with one warehouse for this checkout, or edit this profile to keep one warehouse.', [], 'Modules.Jooimvatmanager.Admin'), 'warehouses', $this->trans('Edit warehouses', [], 'Modules.Jooimvatmanager.Admin')],
            'warehouse_country' => [
                $warehouseNeedsPostcode ? $this->trans('Enter the postcode of the dispatch warehouse.', [], 'Modules.Jooimvatmanager.Admin') : $this->trans('Check the dispatch country and postcode. This checkout requires a warehouse in a supported VAT territory.', [], 'Modules.Jooimvatmanager.Admin'),
                'warehouses', $this->trans('Edit warehouse', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            'seller_registration' => $warehouseCountry === $profile['seatCountry'] && $profile['vatNumber'] === ''
                ? [$this->trans('Enter the seller VAT number and use Save and verify VAT number.', [], 'Modules.Jooimvatmanager.Admin'), 'number', $this->trans('Enter VAT number', [], 'Modules.Jooimvatmanager.Admin')]
                : [$this->trans('Enter the VAT number for the warehouse territory and verify it in VIES.', [], 'Modules.Jooimvatmanager.Admin'), 'warehouses', $this->trans('Edit dispatch VAT number', [], 'Modules.Jooimvatmanager.Admin')],
            'seller_unverified' => [
                match ($vatCheck['status'] ?? '') {
                    'not_confirmed' => $this->trans('VIES did not confirm this VAT number. Check it and verify again.', [], 'Modules.Jooimvatmanager.Admin'),
                    'unavailable' => $this->trans('VIES did not return a result. Verify the VAT number again when the service is available.', [], 'Modules.Jooimvatmanager.Admin'),
                    default => $this->trans('Use Save and verify VAT number to obtain a VIES result for the warehouse territory.', [], 'Modules.Jooimvatmanager.Admin'),
                },
                $usesDispatchNumber ? 'warehouses' : 'number', $this->trans('Verify VAT number', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            'seller_verification_expired' => [$this->trans('The VIES check is more than 30 days old. Verify the VAT number again.', [], 'Modules.Jooimvatmanager.Admin'), $usesDispatchNumber ? 'warehouses' : 'number', $this->trans('Verify VAT number', [], 'Modules.Jooimvatmanager.Admin')],
        };

        return '<strong class="jooim-vat-readiness-pending">' . $this->trans('Action required', [], 'Modules.Jooimvatmanager.Admin') . '</strong>'
            . '<span class="jooim-vat-readiness-detail">' . $message . '</span><a class="jooim-vat-readiness-action" href="'
            . $this->link('edit', $record['id'], $section) . '">' . $action . '</a>';
    }

    public function profiles(array $records, ProfileForm $form): string
    {
        $html = '<div id="jooim-vat-profiles" class="jooim-vat-list-heading"><h3>' . $this->trans('Draft profiles', [], 'Modules.Jooimvatmanager.Admin') . '</h3><a class="btn btn-primary jooim-vat-add-profile" href="'
            . $this->link('new') . '"><i class="icon-plus" aria-hidden="true"></i> ' . $this->trans('Add profile', [], 'Modules.Jooimvatmanager.Admin') . '</a></div><p>'
            . $this->trans('Complete a seller profile here first. Profiles marked Ready for checkout appear in the seller dropdown.', [], 'Modules.Jooimvatmanager.Admin') . '</p>';
        $html .= '<div class="jooim-vat-table-wrap" tabindex="0" role="region" aria-label="' . $this->trans('Draft profiles', [], 'Modules.Jooimvatmanager.Admin')
            . '"><table class="table jooim-vat-table"><thead><tr>';
        foreach ([$this->trans('Legal name', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Checkout readiness', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Country of establishment', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Reporting currency', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('VAT verification', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Actions', [], 'Modules.Jooimvatmanager.Admin')] as $heading) {
            $html .= '<th scope="col">' . $heading . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        if (!$records) {
            $html .= '<tr><td class="jooim-vat-empty" colspan="6">' . $this->trans('There are no draft profiles for this shop.', [], 'Modules.Jooimvatmanager.Admin') . '</td></tr>';
        }
        $now = time();
        foreach ($records as $record) {
            $id = $record['id'];
            $profile = $record['profile'];
            $name = $profile['legalName'] !== '' ? self::escape($profile['legalName']) : $this->trans('Unnamed profile', [], 'Modules.Jooimvatmanager.Admin') . ' #' . $id;
            $html .= '<tr><th scope="row">' . $name . '</th><td class="jooim-vat-readiness">'
                . $this->checkoutReadiness($record, $now) . '</td>';
            $country = $profile['seatCountry'];
            $currency = $profile['reportingCurrency'];
            $html .= '<td>' . self::escape($form->countries[$country] ?? ($country ?: '—')) . '</td>';
            $html .= '<td>' . self::escape($form->currencies[$currency] ?? ($currency ?: '—')) . '</td>';
            $html .= '<td>' . $this->vatStatus($profile) . '</td><td><div class="jooim-vat-row-actions">'
                . $this->iconLink($this->link('edit', $id), 'pencil', $this->trans('Edit profile', [], 'Modules.Jooimvatmanager.Admin'))
                . $this->iconLink($this->link('delete', $id), 'trash', $this->trans('Delete profile', [], 'Modules.Jooimvatmanager.Admin'), $id, $record['revision'])
                . '</div></td></tr>';
        }
        $html .= '</tbody></table></div>';
        if ($records) {
            $html .= '<dialog class="jooim-vat-dialog" data-vat-delete-dialog aria-labelledby="jooim-vat-delete-title">'
                . '<h3 id="jooim-vat-delete-title">' . $this->trans('Delete draft profile?', [], 'Modules.Jooimvatmanager.Admin') . '</h3>' . $this->deleteForm() . '</dialog>';
        }
        return $html;
    }

    private function iconLink(string $url, string $icon, string $label, int $id = 0, int $revision = 0): string
    {
        $attrs = $id === 0 ? '' : ' data-vat-delete="' . $id . '" data-vat-revision="' . $revision . '"';
        return '<a class="btn btn-default jooim-vat-icon-action" href="' . $url . '" aria-label="' . $label . '" title="' . $label . '"'
            . $attrs . '><i class="icon-' . $icon . '" aria-hidden="true"></i></a>';
    }

    public function editor(?array $record, ?array $input, string $creationKey, ProfileForm $form, bool $openWarehouses = false): string
    {
        $id = $record['id'] ?? 0;
        $profile = $record['profile'] ?? MerchantProfile::empty();
        $html = $this->back() . '<h3>' . ($id ? $this->trans('Edit profile', [], 'Modules.Jooimvatmanager.Admin') : $this->trans('Add profile', [], 'Modules.Jooimvatmanager.Admin')) . '</h3>';
        $html .= '<form class="jooim-vat-editor" method="post" action="' . self::escape($this->url) . '">'
            . $this->hidden('save', $id, $record['revision'] ?? 0)
            . '<input type="hidden" name="creation_key" value="' . self::escape($creationKey) . '"><div class="jooim-vat-grid">';
        $html .= $this->field('vat-legalName', $this->trans('Legal name', [], 'Modules.Jooimvatmanager.Admin'),
            $this->input('vat-legalName', 'legalName', self::value($input, 'legalName', $profile['legalName'])));
        $country = self::value($input, 'seatCountry', $profile['seatCountry'] ?: $form->defaultCountry);
        $html .= $this->field('vat-seatCountry', $this->trans('Country of establishment', [], 'Modules.Jooimvatmanager.Admin'),
            $this->select('vat-seatCountry', 'seatCountry', $form->countries, $country,
                $this->trans('Select a country', [], 'Modules.Jooimvatmanager.Admin'), $profile['seatCountry']));
        $html .= $this->field('vat-reportingCurrency', $this->trans('Reporting currency', [], 'Modules.Jooimvatmanager.Admin'),
            $this->select('vat-reportingCurrency', 'reportingCurrency', $form->currencies,
                self::value($input, 'reportingCurrency', $profile['reportingCurrency'] ?: $form->defaultCurrency),
                $this->trans('Select a currency', [], 'Modules.Jooimvatmanager.Admin'), $profile['reportingCurrency']));
        $html .= $this->field('vat-timezone', $this->trans('Shop time zone', [], 'Modules.Jooimvatmanager.Admin'),
            '<input id="vat-timezone" class="form-control" value="' . self::escape($form->timezone) . '" readonly>');
        $html .= '</div>' . $this->vatSection($country, $profile, $input) . '<div class="jooim-vat-editor-groups">';
        $groups = $this->groups();
        foreach (['warehouses', 'establishments', 'registrations'] as $key) {
            [$title, $description, $add] = $groups[$key];
            $saved = $profile[$key];
            $previous = array_column($saved, null, 'id');
            $rows = array_map(static function (array $row): array {
                return ['location' => ProfileForm::locationKey($row)] + $row;
            }, $saved);
            if ($input !== null) {
                $posted = is_array($input[$key] ?? null) ? $input[$key] : [];
                $rows = array_values(array_filter(array_slice($posted, 0, ProfileForm::MAX_ROWS), 'is_array'));
            }
            $open = $input !== null || ($key === 'warehouses' && ($openWarehouses || !$rows));
            $html .= '<details id="vat-' . $key . '" class="jooim-vat-editor-group" data-vat-group data-vat-limit="' . ProfileForm::MAX_ROWS . '"'
                . ($open ? ' open' : '') . '><summary>' . $title . '</summary><p>' . $description . '</p><div data-vat-rows'
                . ($rows || $key === 'warehouses' ? '' : ' data-vat-fallback') . '>';
            foreach ($rows ?: [[]] as $index => $row) {
                $old = $previous[self::value($row, 'id', '')] ?? null;
                $html .= $this->row($key, (string) $index, $row, $form, $old === null ? '' : ProfileForm::locationKey($old));
            }
            $html .= '</div><template data-vat-row-template>' . $this->row($key, '__INDEX__', [], $form, '') . '</template>'
                . '<button type="button" class="btn btn-default" data-vat-add-row hidden>' . $add . '</button>';
            if ($key === 'warehouses') {
                $number = self::value($input, 'dispatchVatNumber', $profile['dispatchVatNumber']);
                $html .= '<div class="jooim-vat-number-section">'
                    . $this->field('vat-dispatch-number', $this->trans('VAT number for the dispatch warehouse (optional)', [], 'Modules.Jooimvatmanager.Admin'),
                        $this->input('vat-dispatch-number', 'dispatchVatNumber', $number))
                    . '<p>' . $this->trans('Enter a separate number here if the seller has a different VAT number for the warehouse territory. Save and verify to check the number in VIES.', [], 'Modules.Jooimvatmanager.Admin') . '</p>';
                if ($input === null && $number !== '') {
                    $territory = MerchantProfile::dispatchTerritory($saved);
                    $html .= '<p>' . $this->vatStatus([
                        'seatCountry' => $territory === 'GB-NIR' ? 'XI' : $territory,
                        'vatNumber' => $number, 'vatCheck' => $profile['dispatchVatCheck'],
                    ]) . '</p>';
                }
                $html .= '</div>';
            }
            $html .= '</details>';
        }
        return $html . '</div><input type="hidden" name="vat_form_end" value="1"><div class="jooim-vat-form-actions">'
            . '<a class="btn btn-default" href="' . self::escape($this->url) . '">' . $this->trans('Cancel', [], 'Modules.Jooimvatmanager.Admin')
            . '</a><button type="submit" class="btn btn-primary">' . $this->trans('Save draft profile', [], 'Modules.Jooimvatmanager.Admin')
            . '</button><button type="submit" class="btn btn-default" name="jooim_vat_verify" value="1">'
            . $this->trans('Save and verify VAT number', [], 'Modules.Jooimvatmanager.Admin') . '</button></div></form>';
    }

    private function vatSection(string $country, array $profile, ?array $input): string
    {
        $number = self::value($input, 'vatNumber', $profile['vatNumber']);
        $status = $input === null || ($number === $profile['vatNumber'] && $country === $profile['seatCountry'])
            ? $this->vatStatus($profile) : $this->trans('Save the new details to update the VAT verification status.', [], 'Modules.Jooimvatmanager.Admin');
        $html = '<section class="jooim-vat-number-section" aria-labelledby="vat-number-heading"><h3 id="vat-number-heading">'
            . $this->trans('VAT verification', [], 'Modules.Jooimvatmanager.Admin') . '</h3><div class="jooim-vat-grid">'
            . $this->field('vat-number', $this->trans('VAT number', [], 'Modules.Jooimvatmanager.Admin'), '<input id="vat-number" name="vatNumber" type="text" class="form-control"'
                . ' maxlength="40" autocapitalize="characters" spellcheck="false" aria-describedby="vat-number-help" value="' . self::escape($number) . '">')
            . '</div><p id="vat-number-help">' . $this->trans('Use the number issued in the selected country. Save and verify sends it to the relevant official register where automatic verification is available.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p><p><strong>' . $this->trans('VAT verification', [], 'Modules.Jooimvatmanager.Admin') . ':</strong> <span data-vat-number-status>' . $status . '</span>'
            . '<span data-vat-number-changed hidden>' . $this->trans('Save the new details to update the VAT verification status.', [], 'Modules.Jooimvatmanager.Admin') . '</span></p>';
        foreach ([
            'SK' => [
                'https://www.financnasprava.sk/sk/elektronicke-sluzby/verejne-sluzby/zoznamy/detail/_101c6128-e1f6-4a48-81ed-ad3c01220e03',
                $this->trans('Check domestic VAT payer status in the Slovak Financial Administration register', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            'GB' => ['https://www.gov.uk/check-uk-vat-number', $this->trans('Check a UK VAT number on GOV.UK', [], 'Modules.Jooimvatmanager.Admin')],
            'CA' => [
                'https://www.canada.ca/en/revenue-agency/services/e-services/digital-services-businesses/confirming-a-gst-hst-account-number.html',
                $this->trans('Open the Canada GST/HST Registry', [], 'Modules.Jooimvatmanager.Admin'),
                'https://www.revenuquebec.ca/en/online-services/tools/application-programming-interface-api-used-to-validate-a-qst-registration-number/',
                $this->trans('Check a Québec QST number with Revenu Québec', [], 'Modules.Jooimvatmanager.Admin'),
            ],
        ] as $code => $links) {
            $html .= '<p data-vat-register-country="' . $code . '"' . ($country === $code ? '' : ' hidden') . '>';
            for ($i = 0; $i < count($links); $i += 2) {
                $html .= ($i === 0 ? '' : ' · ') . '<a href="' . $links[$i] . '" target="_blank" rel="noopener noreferrer">'
                    . $links[$i + 1] . '</a>';
            }
            $html .= '</p>';
        }
        return $html . '</section>';
    }

    private function vatStatus(array $profile): string
    {
        if ($profile['vatNumber'] === '') {
            return $this->trans('VAT number missing', [], 'Modules.Jooimvatmanager.Admin');
        }
        $provider = MerchantVatRegistry::identify($profile['seatCountry'], $profile['vatNumber'])['provider'];
        if ($provider === 'manual') {
            return $this->trans('Check in the national tax register', [], 'Modules.Jooimvatmanager.Admin');
        }
        if ($profile['vatCheck'] === []) {
            return $this->trans('Awaiting verification', [], 'Modules.Jooimvatmanager.Admin');
        }

        $brreg = $provider === 'brreg';
        $text = match ($profile['vatCheck']['status']) {
            'confirmed' => $brreg ? $this->trans('Norwegian VAT register confirmed the number', [], 'Modules.Jooimvatmanager.Admin')
                : $this->trans('VIES confirmed the number for EU cross-border VAT', [], 'Modules.Jooimvatmanager.Admin'),
            'not_confirmed' => $brreg ? $this->trans('The Norwegian register did not confirm VAT registration', [], 'Modules.Jooimvatmanager.Admin')
                : $this->trans('VIES did not confirm the number for EU cross-border VAT', [], 'Modules.Jooimvatmanager.Admin'),
            default => $this->trans('The register could not be reached or returned no usable result', [], 'Modules.Jooimvatmanager.Admin'),
        };
        return $text . ' · ' . gmdate('Y-m-d H:i:s', $profile['vatCheck']['checkedAt']) . ' UTC';
    }

    private function row(string $group, string $index, array $row, ProfileForm $form, string $previousLocation): string
    {
        $name = $group . '[' . $index . ']';
        $id = 'vat-' . $group . '-' . $index;
        $registration = $group === 'registrations';
        $html = '<div class="jooim-vat-editor-row" data-vat-row><input type="hidden" name="' . $name . '[id]" value="'
            . self::escape(self::value($row, 'id', '')) . '"><div class="jooim-vat-grid">';
        if ($registration) {
            $html .= $this->field($id . '-scheme', $this->trans('Registration type', [], 'Modules.Jooimvatmanager.Admin'),
                $this->select($id . '-scheme', $name . '[scheme]', $this->schemes(), self::value($row, 'scheme', ''), $this->trans('Select a type', [], 'Modules.Jooimvatmanager.Admin')));
        } else {
            $html .= $this->field($id . '-name', $group === 'warehouses' ? $this->trans('Warehouse name', [], 'Modules.Jooimvatmanager.Admin') : $this->trans('Location name', [], 'Modules.Jooimvatmanager.Admin'),
                $this->input($id . '-name', $name . '[name]', self::value($row, 'name', '')));
        }
        $html .= $this->field($id . '-location', $this->trans('Country or region', [], 'Modules.Jooimvatmanager.Admin'),
            $this->select($id . '-location', $name . '[location]', $this->locations($form),
                self::value($row, 'location', ''), $this->trans('Select a country or region', [], 'Modules.Jooimvatmanager.Admin'), $previousLocation));
        if ($group === 'warehouses') {
            $html .= $this->field($id . '-postcode', $this->trans('Dispatch warehouse postcode', [], 'Modules.Jooimvatmanager.Admin'),
                $this->input($id . '-postcode', $name . '[postcode]', self::value($row, 'postcode', '')));
        }
        if ($registration) {
            $html .= $this->field($id . '-from', $this->trans('Valid from', [], 'Modules.Jooimvatmanager.Admin'),
                $this->input($id . '-from', $name . '[from]', self::value($row, 'from', ''), 'date'));
            $html .= $this->field($id . '-until', $this->trans('Valid until (optional)', [], 'Modules.Jooimvatmanager.Admin'),
                $this->input($id . '-until', $name . '[until]', self::value($row, 'until', ''), 'date'));
        }
        return $html . '</div><button type="button" class="btn btn-default" data-vat-remove-row hidden>'
            . $this->trans('Remove row', [], 'Modules.Jooimvatmanager.Admin') . '</button></div>';
    }

    private function groups(): array
    {
        return [
            'establishments' => [$this->trans('Establishments', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Add business premises if you have any. Enter their name and select their location.', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Add establishment', [], 'Modules.Jooimvatmanager.Admin')],
            'warehouses' => [$this->trans('Dispatch warehouses', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('For EU business checkout, add the one location that actually ships orders. Enter its name, country or region, and postcode.', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Add warehouse', [], 'Modules.Jooimvatmanager.Admin')],
            'registrations' => [$this->trans('Tax registrations', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Select the type, location and start date. Leave the end date empty for an ongoing registration.', [], 'Modules.Jooimvatmanager.Admin'), $this->trans('Add registration', [], 'Modules.Jooimvatmanager.Admin')],
        ];
    }

    private function schemes(): array
    {
        return [
            'VAT' => $this->trans('VAT registration', [], 'Modules.Jooimvatmanager.Admin', false), 'OSS_UNION' => $this->trans('EU One Stop Shop (OSS)', [], 'Modules.Jooimvatmanager.Admin', false),
            'IOSS' => $this->trans('Import One Stop Shop (IOSS)', [], 'Modules.Jooimvatmanager.Admin', false), 'SME_EX' => $this->trans('EU small business scheme (EX)', [], 'Modules.Jooimvatmanager.Admin', false),
            'UK_VAT' => $this->trans('UK VAT registration', [], 'Modules.Jooimvatmanager.Admin', false), 'XI' => $this->trans('Northern Ireland VAT (XI)', [], 'Modules.Jooimvatmanager.Admin', false),
            'GST_HST' => $this->trans('Canada GST/HST', [], 'Modules.Jooimvatmanager.Admin', false), 'QST_GENERAL' => $this->trans('Québec QST (general)', [], 'Modules.Jooimvatmanager.Admin', false),
            'QST_SPECIFIED' => $this->trans('Québec QST (specified)', [], 'Modules.Jooimvatmanager.Admin', false), 'PST' => $this->trans('Canada provincial sales tax (PST)', [], 'Modules.Jooimvatmanager.Admin', false),
            'RST' => $this->trans('Manitoba retail sales tax (RST)', [], 'Modules.Jooimvatmanager.Admin', false), 'MVA' => $this->trans('Norway VAT (MVA)', [], 'Modules.Jooimvatmanager.Admin', false),
            'VOEC' => $this->trans('Norway e-commerce VAT scheme (VOEC)', [], 'Modules.Jooimvatmanager.Admin', false),
        ];
    }

    private function locations(ProfileForm $form): array
    {
        $choices = [];
        foreach ($form->countries as $code => $name) {
            switch ($code) {
                case 'GB':
                    $choices[$name] = ['GB:GB' => $this->trans('Great Britain', [], 'Modules.Jooimvatmanager.Admin', false), 'GB:GB-NIR' => $this->trans('Northern Ireland', [], 'Modules.Jooimvatmanager.Admin', false)];
                    break;
                case 'CA':
                    $choices[$name] = [
                        'CA:AB' => $this->trans('Alberta', [], 'Modules.Jooimvatmanager.Admin', false), 'CA:BC' => $this->trans('British Columbia', [], 'Modules.Jooimvatmanager.Admin', false), 'CA:MB' => 'Manitoba',
                        'CA:NB' => $this->trans('New Brunswick', [], 'Modules.Jooimvatmanager.Admin', false), 'CA:NL' => $this->trans('Newfoundland and Labrador', [], 'Modules.Jooimvatmanager.Admin', false),
                        'CA:NS' => $this->trans('Nova Scotia', [], 'Modules.Jooimvatmanager.Admin', false), 'CA:NT' => $this->trans('Northwest Territories', [], 'Modules.Jooimvatmanager.Admin', false),
                        'CA:NU' => $this->trans('Nunavut', [], 'Modules.Jooimvatmanager.Admin', false), 'CA:ON' => $this->trans('Ontario', [], 'Modules.Jooimvatmanager.Admin', false), 'CA:PE' => $this->trans('Prince Edward Island', [], 'Modules.Jooimvatmanager.Admin', false),
                        'CA:QC' => $this->trans('Québec', [], 'Modules.Jooimvatmanager.Admin', false), 'CA:SK' => 'Saskatchewan', 'CA:YT' => $this->trans('Yukon', [], 'Modules.Jooimvatmanager.Admin', false),
                    ];
                    break;
                default:
                    $choices[$code] = $name;
            }
        }
        return $choices;
    }

    private function field(string $id, string $label, string $control): string
    {
        return '<div class="jooim-vat-field"><label for="' . $id . '">' . $label . '</label>' . $control . '</div>';
    }

    private function input(string $id, string $name, string $value, string $type = 'text'): string
    {
        return '<input id="' . $id . '" name="' . $name . '" type="' . $type . '" class="form-control"'
            . ($type === 'text' ? ' maxlength="190"' : '') . ' value="' . self::escape($value) . '">';
    }

    private function select(string $id, string $name, array $choices, string $value, string $placeholder, string $previous = '', bool $disabled = false): string
    {
        $html = '<select id="' . $id . '" name="' . $name . '" class="form-control"' . ($disabled ? ' disabled' : '')
            . '><option value="">' . $placeholder . '</option>';
        $hasPrevious = false;
        foreach ($choices as $key => $label) {
            if (is_array($label)) {
                $html .= '<optgroup label="' . self::escape($key) . '">';
                foreach ($label as $childKey => $childLabel) {
                    $hasPrevious = $hasPrevious || $childKey === $previous;
                    $html .= $this->option($childKey, $childLabel, $value);
                }
                $html .= '</optgroup>';
            } else {
                $hasPrevious = $hasPrevious || $key === $previous;
                $html .= $this->option($key, $label, $value);
            }
        }
        if ($previous !== '' && !$hasPrevious) {
            $html .= $this->option($previous, $previous . ' (' . $this->trans('Saved value', [], 'Modules.Jooimvatmanager.Admin', false) . ')', $value);
        }
        return $html . '</select>';
    }

    private function option(string $key, string $label, string $value): string
    {
        return '<option value="' . self::escape($key) . '"' . ($key === $value ? ' selected' : '') . '>' . self::escape($label) . '</option>';
    }

    private static function value(?array $input, string $key, string $default): string
    {
        $value = $input[$key] ?? null;
        return is_string($value) && strlen($value) <= 256 ? $value : $default;
    }

    public function confirmDelete(array $record): string
    {
        return $this->back() . '<h3>' . $this->trans('Delete draft profile?', [], 'Modules.Jooimvatmanager.Admin') . '</h3>' . $this->deleteForm($record);
    }

    private function deleteForm(?array $record = null): string
    {
        $cancel = $record === null
            ? '<button type="button" class="btn btn-default" data-vat-cancel autofocus>' . $this->trans('Cancel', [], 'Modules.Jooimvatmanager.Admin') . '</button>'
            : '<a class="btn btn-default" href="' . self::escape($this->url) . '">' . $this->trans('Cancel', [], 'Modules.Jooimvatmanager.Admin') . '</a>';
        return '<form method="post" action="' . self::escape($this->url) . '">'
            . $this->hidden('delete', $record['id'] ?? 0, $record['revision'] ?? 0)
            . '<p>' . $this->trans('This will permanently remove the draft profile from this shop.', [], 'Modules.Jooimvatmanager.Admin') . '</p>'
            . '<div class="jooim-vat-inline-actions">' . $cancel . '<button class="btn btn-danger" type="submit">'
            . $this->trans('Delete profile', [], 'Modules.Jooimvatmanager.Admin') . '</button></div></form>';
    }

    public function manual(): string
    {
        $html = '<section class="jooim-vat-manual" aria-labelledby="jooim-vat-manual-title"><h3 id="jooim-vat-manual-title">'
            . $this->trans('Set up EU business checkout', [], 'Modules.Jooimvatmanager.Admin') . '</h3><p>'
            . $this->trans('Start with a seller profile. The profile identifies the business and the warehouse that actually sends the parcel. The checkout uses both when deciding whether it can recalculate VAT.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p><ol class="jooim-vat-manual-steps">';
        $steps = [
            [
                $this->trans('Create a seller profile', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('In multishop, first select the shop you are configuring. In Settings, choose Add profile. Enter the official business name, choose the country of establishment and select the reporting currency. The shop time zone is shown automatically.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Describe where the goods leave from', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Open Dispatch warehouses and fill in the visible warehouse row. Enter a recognizable name, choose the country or region, and enter the postcode. For example, a Slovak business shipping from Zlaté Moravce could enter Main warehouse, Slovakia, 953 01. Use one warehouse per checkout profile.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Save and verify VAT number', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('If the seller VAT number is for the same territory as the warehouse, enter it in VAT verification. If the warehouse uses a separate registration, enter that number in the warehouse section. Use Save and verify VAT number and return to Settings. The profile becomes selectable when Checkout readiness shows Ready for checkout.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Choose delivery and payment', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('In EU business checkout, enable the option for the shop and select the ready seller profile. Choose the active PrestaShop carrier that sends parcels from this warehouse to the destination. Select at least one available payment method, confirm the dispatch conditions and click Save checkout settings. Check the message next to Checkout status.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Test from the storefront', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Place a test order using an ordinary physical product. Enter a company and its valid VAT number in the billing address. Choose delivery to the same VAT territory as the billing address, outside the warehouse VAT territory. Confirm the configured carrier. On the payment step, check the recalculated total and the available payment options.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
        ];
        foreach ($steps as [$title, $description]) {
            $html .= '<li><strong>' . $title . '</strong><p>' . $description . '</p></li>';
        }

        $html .= '</ol><h3>' . $this->trans('When checkout needs attention', [], 'Modules.Jooimvatmanager.Admin') . '</h3><dl class="jooim-vat-manual-fields">';
        $issues = [
            [
                $this->trans('The seller dropdown is empty', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Check the Checkout readiness column in the profile table. Use the action in that row to add the warehouse, correct its location or verify the VAT number. A profile can have a valid VAT number and still require a warehouse.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('A ready profile was edited', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Save the checkout settings again to apply the updated profile. If the VAT check has reached 30 days, reopen the profile and use Save and verify VAT number before saving the checkout settings.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('No payment method is available', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Enable the payment method for this shop in PrestaShop. The module lists a reason next to each unavailable method. Standard bank transfer is a useful first test. To use a card gateway or cash on delivery, choose a compatible integration and test the amount through to the order and invoice.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('The total still includes VAT', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Check the billing company and VAT number, the delivery territory, and the selected carrier. Checkout recalculates after confirmation of an eligible carrier. Domestic deliveries, deliveries outside the supported VAT territories and an unsuccessful VIES check use the shop tax rules.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
        ];
        foreach ($issues as [$title, $description]) {
            $html .= '<dt>' . $title . '</dt><dd>' . $description . '</dd>';
        }
        $html .= '</dl><h3>' . $this->trans('Review VAT-exempt orders', [], 'Modules.Jooimvatmanager.Admin') . '</h3><p>'
            . $this->trans('In Orders, use the VAT review column to find VAT-exempt orders. Open the order, verify the company details and delivery, and mark the review complete.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p><h3>' . $this->trans('Profile fields', [], 'Modules.Jooimvatmanager.Admin') . '</h3><dl class="jooim-vat-manual-fields">';
        $fields = [
            [
                $this->trans('Legal name', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Use the registered business name that identifies the seller on legal and tax records.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Country of establishment', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Choose where the business is registered. A new profile starts with the shop contact country. The country of the warehouse is selected separately.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Reporting currency', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Choose a currency configured in PrestaShop for this shop. The field stores the currency used for the tax profile. Customers continue to pay in the checkout currency.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Shop time zone', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('The module uses the time zone configured in PrestaShop Localization.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('VAT verification', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Enter the number issued to the seller in the country of establishment. Save and verify VAT number can check EU and Northern Ireland (XI) numbers in VIES and Norwegian VAT numbers in the Norwegian register. Use the official registry links for manual domestic checks.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Dispatch warehouses', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('The warehouse is where the parcel physically leaves for the buyer. Choose its country or region and enter its postcode. In Northern Ireland use the Northern Ireland region, a BT postcode and an XI VAT number. Where the warehouse has a different registration from the seller profile, fill in VAT number for the dispatch warehouse.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Establishments', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Record other business premises here if useful for your records. Use Dispatch warehouses for the place that actually sends the order.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
            [
                $this->trans('Tax registrations', [], 'Modules.Jooimvatmanager.Admin'),
                $this->trans('Record any additional tax schemes your business uses, such as OSS. Choose the scheme, territory and start date. Leave the end date empty for an ongoing registration. These records are optional for this checkout setup.', [], 'Modules.Jooimvatmanager.Admin'),
            ],
        ];
        foreach ($fields as [$title, $description]) {
            $html .= '<dt>' . $title . '</dt><dd>' . $description . '</dd>';
        }
        return $html . '</dl><details class="jooim-vat-editor-group"><summary>' . $this->trans('Payment compatibility and updates', [], 'Modules.Jooimvatmanager.Admin') . '</summary><p>'
            . $this->trans('The official PrestaShop cheque and cash-on-delivery modules can also be selected with supported versions. The shop must allow the method for this customer and order, and its order state must remain unpaid until you receive payment.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p><p>' . $this->trans('Cash on delivery is available with the JOObox module on qualifying shipments. Its amount limits use the recalculated cart, and the final total includes the disclosed fee after any eligible discounts. Cash at a local pickup point follows the normal shop rules.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p><p>' . $this->trans('For eCard VÚB 1.7.8, use the compatible build of your licensed module. Choose order creation before payment, Hash Version 2 and Auth. Turn off debugging and map the waiting and paid states. Run a card test with the bank test gateway before accepting live payments.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p><p>' . $this->trans('Check now refreshes the GitHub release status. If the repository is private, open GitHub Releases while signed in. Verify the SHA256 file against the installation ZIP before uploading it in Module Manager.', [], 'Modules.Jooimvatmanager.Admin')
            . '</p></details></section>';
    }

    private function back(): string
    {
        return '<a class="jooim-vat-back" href="' . self::escape($this->url) . '"><i class="icon-arrow-left" aria-hidden="true"></i> '
            . $this->trans('Back to profiles', [], 'Modules.Jooimvatmanager.Admin') . '</a>';
    }

    private function link(string $view, int $id = 0, string $section = ''): string
    {
        $query = 'vat_view=' . $view . ($id > 0 ? '&vat_profile=' . $id : '');
        $query .= match ($section) {
            'warehouses' => '&vat_section=warehouses#vat-warehouses',
            'number' => '#vat-number',
            'name' => '#vat-legalName',
            default => '',
        };
        return self::escape($this->urlWith($query));
    }

    public function resultUrl(string $result): string
    {
        return $this->urlWith('vat_result=' . rawurlencode($result));
    }

    private function urlWith(string $query): string
    {
        return $this->url . (str_contains($this->url, '?') ? '&' : '?') . $query;
    }

    private function hidden(string $operation, int $id = 0, int $revision = 0): string
    {
        $values = ['token' => $this->token, 'shop' => $this->shop, 'jooim_vat_action' => $operation,
            'profile_id' => $id, 'revision' => $revision];
        $html = '';
        foreach ($values as $key => $value) {
            $html .= '<input type="hidden" name="' . $key . '" value="' . self::escape((string) $value) . '">';
        }
        return $html;
    }

    private function trans(string $text, array $parameters, string $domain, bool $escape = true): string
    {
        $translated = $this->module->getTranslator()->trans($text, $parameters, $domain);
        return $escape ? self::escape($translated) : $translated;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
