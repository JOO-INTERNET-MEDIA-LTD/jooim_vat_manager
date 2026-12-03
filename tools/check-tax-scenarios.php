<?php

declare(strict_types=1);

use Joobox\VatManager\Domain\RulePack;
use Joobox\VatManager\Domain\TaxContext;
use Joobox\VatManager\Domain\TaxDecisionEngine;

require __DIR__ . '/../src/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (($argc ?? 0) !== 2) {
    fwrite(STDERR, "Usage: php tools/check-tax-scenarios.php <scenario-file.json>\n");
    exit(2);
}

// Read a small local file. The checker has no access to the shop, a registry or a network source.
$path = $argv[1];
$limit = 512 * 1024;
$contents = is_file($path) && is_readable($path) ? @file_get_contents($path, false, null, 0, $limit + 1) : false;
if ($contents === false || strlen($contents) > $limit) {
    fwrite(STDERR, "Choose a readable local JSON file of up to 512 KiB.\n");
    exit(2);
}

$engine = new TaxDecisionEngine();
$results = [];
try {
    $input = json_decode($contents, true, 24, JSON_THROW_ON_ERROR);
    $cases = $input['cases'] ?? null;
    if (($input['schemaVersion'] ?? null) !== 1 || !is_array($cases) || !array_is_list($cases) || count($cases) < 1 || count($cases) > 100) {
        throw new InvalidArgumentException('Malformed scenarios');
    }
    foreach ($cases as $case) {
        if (!is_string($case['id'] ?? null) || !TaxContext::identifier($case['id']) || isset($results[$case['id']])
            || !is_array($case['context'] ?? null) || !is_array($case['rules'] ?? null) || !array_is_list($case['rules'])
            || count($case['rules']) > 100) {
            throw new InvalidArgumentException('Malformed scenario');
        }
        // JSON properties are the named parameters of TaxContext, with strict scalar types.
        $context = new TaxContext(...$case['context']);
        $approval = $case['approvalReference'] ?? null;
        if ($approval !== null && $approval !== 'synthetic-scenario-only') {
            throw new InvalidArgumentException('Only the synthetic approval marker is allowed');
        }
        $pack = new RulePack('synthetic-check', $context->shopId, $context->entity, $approval, $case['rules']);
        $results[$case['id']] = $engine->evaluate($context, $pack);
    }
} catch (JsonException | InvalidArgumentException | Error $error) {
    fwrite(STDERR, "Invalid scenario file. Compare the structure and types with tests/fixtures/tax-scenarios.json.\n");
    exit(2);
}

echo json_encode(['syntheticOnly' => true, 'results' => (object) $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
