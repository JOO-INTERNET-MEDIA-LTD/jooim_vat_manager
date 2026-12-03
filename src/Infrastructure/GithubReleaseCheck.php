<?php

namespace Joobox\VatManager\Infrastructure;

use Configuration;

final class GithubReleaseCheck
{
    public const REPOSITORY = 'https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager';
    private const API_URL = 'https://api.github.com/repos/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases/latest';
    private const CACHE_KEY = 'JOOIM_VAT_GITHUB_RELEASE';
    private const VERSION_PATTERN = '/\A[vV]?([0-9]{1,6}\.[0-9]{1,6}\.[0-9]{1,6})\z/D';

    public static function latest(bool $allowRequest, bool $refresh = false): array
    {
        $cache = json_decode((string) Configuration::getGlobalValue(self::CACHE_KEY), true);
        $now = time();
        if (is_array($cache) && isset($cache['status'], $cache['checked'], $cache['version'])
            && in_array($cache['status'], ['ok', 'missing_assets', 'unavailable', 'error'], true)
            && is_int($cache['checked']) && $cache['checked'] > 0 && $cache['checked'] <= $now
            && is_string($cache['version']) && ($cache['version'] === '' || preg_match(self::VERSION_PATTERN, $cache['version']))) {
            $ttl = in_array($cache['status'], ['ok', 'missing_assets'], true) ? 21600 : 1800;
            if (!$allowRequest || $now - $cache['checked'] < ($refresh ? 300 : $ttl)) {
                return $cache;
            }
        }
        if (!$allowRequest) {
            return ['version' => '', 'status' => 'unchecked', 'checked' => 0];
        }
        [$code, $body] = self::request();
        $result = self::interpret($code, $body) + ['checked' => $now];
        Configuration::updateGlobalValue(self::CACHE_KEY, json_encode($result, JSON_THROW_ON_ERROR));
        return $result;
    }

    public static function interpret(int $code, string $body): array
    {
        if ($code !== 200) {
            return ['version' => '', 'status' => $code === 404 ? 'unavailable' : 'error'];
        }
        $release = json_decode($body, true, 32);
        if (!is_array($release) || ($release['draft'] ?? null) !== false || ($release['prerelease'] ?? null) !== false
            || !is_string($release['tag_name'] ?? null) || !preg_match(self::VERSION_PATTERN, $release['tag_name'], $match)) {
            return ['version' => '', 'status' => 'error'];
        }
        $version = $match[1];
        $assets = [];
        foreach ((array) ($release['assets'] ?? []) as $asset) {
            if (is_array($asset) && ($asset['state'] ?? null) === 'uploaded' && is_string($asset['name'] ?? null)) {
                $assets[$asset['name']] = true;
            }
        }
        foreach (['jooim_vat_manager-v', 'jooim_vat_manager-'] as $prefix) {
            $zip = $prefix . $version . '.zip';
            if (isset($assets[$zip], $assets[$zip . '.sha256'])) {
                return ['version' => $version, 'status' => 'ok'];
            }
        }
        return ['version' => $version, 'status' => 'missing_assets'];
    }

    private static function request(): array
    {
        if (!function_exists('curl_init')) {
            return [0, ''];
        }
        $curl = curl_init(self::API_URL);
        if ($curl === false) {
            return [0, ''];
        }
        $body = '';
        curl_setopt_array($curl, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_USERAGENT => 'jooim-vat-manager-update-checker',
            CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json'],
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > 262144) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        return curl_exec($curl) === false
            ? [0, '']
            : [(int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $body];
    }
}
