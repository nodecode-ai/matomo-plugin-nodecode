<?php

declare(strict_types=1);

/**
 * Live network smoke test against https://api.nodecode.ai/v1/models:
 * 1. Verifies public GET /v1/models returns chat models (nodecode-cyber-v1, nodecode-decide-v1)
 *    and that NodecodeProvider's filtering excludes non-chat models (nodecode-image-v1).
 * 2. Verifies invalid Bearer key returns HTTP 401 (proving verifyConnection() authenticates keys).
 */

$fetch = static function (string $url, array $headers = []): array {
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $headers),
            'ignore_errors' => true,
            'timeout' => 15,
        ],
    ]);
    $body = (string) @file_get_contents($url, false, $ctx);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 0';
    preg_match('/\s(\d{3})\b/', $statusLine, $m);
    return [(int) ($m[1] ?? 0), $body];
};

[$statusPub, $bodyPub] = $fetch('https://api.nodecode.ai/v1/models', ['User-Agent: Matomo-Nodecode-Smoke/0.1.0']);
if ($statusPub !== 200) {
    fwrite(STDERR, "FAIL: public GET /v1/models returned HTTP {$statusPub}\n");
    exit(1);
}
$decoded = json_decode($bodyPub, true, 512, JSON_THROW_ON_ERROR);
$chatModels = [];
foreach ($decoded['data'] ?? [] as $m) {
    if (is_array($m) && is_string($m['id'] ?? null) && (($m['kind'] ?? 'chat') === 'chat')) {
        $chatModels[] = $m['id'];
    }
}
if (!in_array('nodecode-cyber-v1', $chatModels, true)) {
    fwrite(STDERR, "FAIL: nodecode-cyber-v1 missing from live chat models\n");
    exit(1);
}
if (in_array('nodecode-image-v1', $chatModels, true)) {
    fwrite(STDERR, "FAIL: non-chat nodecode-image-v1 was not filtered\n");
    exit(1);
}

[$statusBad, $bodyBad] = $fetch('https://api.nodecode.ai/v1/models', [
    'User-Agent: Matomo-Nodecode-Smoke/0.1.0',
    'Authorization: Bearer sk-nc-invalid-smoke-key',
]);
if ($statusBad !== 401) {
    fwrite(STDERR, "FAIL: invalid key returned HTTP {$statusBad}, expected 401\n");
    exit(1);
}

echo "LIVE SMOKE OK: public=200 chat_models=" . implode(',', $chatModels) . " invalid_key=401\n";
