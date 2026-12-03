<?php

namespace Joobox\VatManager\Infrastructure;

use InvalidArgumentException;

final class MerchantVatRegistry
{
    public const INVALID_NUMBER = 'Invalid merchant VAT number';
    public const STATUSES = ['confirmed', 'not_confirmed', 'unavailable'];

    private const VIES_URL = 'https://ec.europa.eu/taxation_customs/vies/services/checkVatService';
    private const BRREG_URL = 'https://data.brreg.no/enhetsregisteret/api/enheter/';
    private const SOAP = 'http://schemas.xmlsoap.org/soap/envelope/';
    private const VAT_TYPES = 'urn:ec.europa.eu:taxud:vies:services:checkVat:types';

    private const VIES_FORMATS = [
        'AT' => 'U[0-9]{8}', 'BE' => '[01][0-9]{9}', 'BG' => '[0-9]{9,10}', 'CY' => '[0-9]{8}[A-Z]',
        'CZ' => '[0-9]{8,10}', 'DE' => '[0-9]{9}', 'DK' => '[0-9]{8}', 'EE' => '[0-9]{9}', 'EL' => '[0-9]{9}',
        'ES' => '[A-Z0-9][0-9]{7}[A-Z0-9]', 'FI' => '[0-9]{8}', 'FR' => '[A-Z0-9]{2}[0-9]{9}', 'HR' => '[0-9]{11}',
        'HU' => '[0-9]{8}', 'IE' => '[0-9][A-Z0-9*+][0-9]{5}[A-Z]{1,2}', 'IT' => '[0-9]{11}',
        'LT' => '(?:[0-9]{9}|[0-9]{12})', 'LU' => '[0-9]{8}', 'LV' => '[0-9]{11}', 'MT' => '[0-9]{8}',
        'NL' => '[0-9]{9}B[0-9]{2}', 'PL' => '[0-9]{10}', 'PT' => '[0-9]{9}', 'RO' => '[0-9]{2,10}',
        'SE' => '[0-9]{12}', 'SI' => '[0-9]{8}', 'SK' => '[0-9]{10}',
        'XI' => '(?:[0-9]{9}(?:[0-9]{3})?|(?:GD|HA)[0-9]{3})',
    ];

    /** A local format check prepares a lookup. It never confirms a registration. */
    public static function identify(string $country, string $input): array
    {
        $number = strtoupper(preg_replace('/[\p{Z}\s.-]+/u', '', $input) ?? $input);
        if ($number === '' && trim($input) === '') {
            return ['number' => '', 'local' => '', 'issuer' => '', 'provider' => ''];
        }
        if ($country === '' || !preg_match('/\A[A-Z0-9+*]{2,25}\z/D', $number) || !preg_match('/[0-9]/', $number)) {
            throw new InvalidArgumentException(self::INVALID_NUMBER);
        }

        $issuer = match ($country) {
            'GR' => 'EL',
            'GB' => str_starts_with($number, 'XI') ? 'XI' : 'GB',
            default => $country,
        };
        $local = str_starts_with($number, $issuer) || ($issuer === 'EL' && str_starts_with($number, 'GR'))
            ? substr($number, 2) : $number;

        if (isset(self::VIES_FORMATS[$issuer])) {
            self::requireFormat($local, self::VIES_FORMATS[$issuer]);
            return ['number' => $issuer . $local, 'local' => $local, 'issuer' => $issuer, 'provider' => 'vies'];
        }
        if ($issuer === 'NO') {
            $local = str_ends_with($local, 'MVA') ? substr($local, 0, -3) : $local;
            self::requireFormat($local, '[0-9]{9}');
            return ['number' => 'NO' . $local, 'local' => $local, 'issuer' => $issuer, 'provider' => 'brreg'];
        }
        if ($issuer === 'GB') {
            self::requireFormat($local, self::VIES_FORMATS['XI']);
            $number = 'GB' . $local;
        } elseif ($issuer === 'CA') {
            self::requireFormat($local, '(?:[0-9]{9}(?:RT[0-9]{4})?|[0-9]{10}TQ[0-9]{4})');
            $number = $local;
        }
        return ['number' => $number, 'local' => $local, 'issuer' => $issuer, 'provider' => 'manual'];
    }

    private static function requireFormat(string $number, string $format): void
    {
        if (!preg_match('/\A(?:' . $format . ')\z/D', $number)) {
            throw new InvalidArgumentException(self::INVALID_NUMBER);
        }
    }

    public static function check(string $country, string $number): array
    {
        $identity = self::identify($country, $number);
        if ($identity['provider'] === 'vies') {
            $xml = '<soap:Envelope xmlns:soap="' . self::SOAP . '" xmlns:v="' . self::VAT_TYPES
                . '"><soap:Body><v:checkVat><v:countryCode>' . $identity['issuer'] . '</v:countryCode><v:vatNumber>'
                . $identity['local'] . '</v:vatNumber></v:checkVat></soap:Body></soap:Envelope>';
            [$code, $response] = self::request(self::VIES_URL, ['Content-Type: text/xml; charset=utf-8', 'SOAPAction: ""'], $xml);
            $status = self::viesStatus($code, $response, $identity['issuer'], $identity['local']);
        } elseif ($identity['provider'] === 'brreg') {
            [$code, $response] = self::request(self::BRREG_URL . $identity['local'], ['Accept: application/vnd.brreg.enhetsregisteret.enhet.v2+json']);
            $status = self::brregStatus($code, $response, $identity['local']);
        } else {
            return [];
        }

        return ['status' => $status, 'checkedAt' => time()];
    }

    public static function viesStatus(int $code, string $response, string $issuer, string $number): string
    {
        if ($code !== 200 || stripos($response, '<!DOCTYPE') !== false) {
            return 'unavailable';
        }
        $root = simplexml_load_string($response, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($root === false) {
            return 'unavailable';
        }
        $root->registerXPathNamespace('soap', self::SOAP);
        $root->registerXPathNamespace('vat', self::VAT_TYPES);
        $records = $root->xpath('/soap:Envelope/soap:Body/vat:checkVatResponse');
        if (!$records || count($records) !== 1) {
            return 'unavailable';
        }
        $vat = $records[0]->children(self::VAT_TYPES);
        if ((string) $vat->countryCode !== $issuer || (string) $vat->vatNumber !== $number) {
            return 'unavailable';
        }

        return match (trim((string) $vat->valid)) {
            'true', '1' => 'confirmed',
            'false', '0' => 'not_confirmed',
            default => 'unavailable',
        };
    }

    public static function brregStatus(int $code, string $response, string $number): string
    {
        $entity = $code === 200 ? json_decode($response, true, 16) : null;
        if (!is_array($entity) || ($entity['organisasjonsnummer'] ?? null) !== $number
            || !is_bool($entity['registrertIMvaregisteret'] ?? null)) {
            return 'unavailable';
        }
        return $entity['registrertIMvaregisteret'] ? 'confirmed' : 'not_confirmed';
    }

    private static function request(string $url, array $headers, ?string $post = null): array
    {
        if (!function_exists('curl_init')) {
            return [0, ''];
        }
        $handle = curl_init($url);
        if ($handle === false) {
            return [0, ''];
        }
        $body = '';
        $options = [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_USERAGENT => 'JOObox VAT Manager/1.00.00',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > 65536) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ];
        if ($post !== null) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $post;
        }
        curl_setopt_array($handle, $options);
        return curl_exec($handle) === false
            ? [0, '']
            : [(int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $body];
    }
}
