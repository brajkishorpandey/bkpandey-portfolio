<?php
declare(strict_types=1);

function bp_traffic_health_read(string $directory): array {
    $path = $directory.'/health.json';
    if (!is_readable($path) || filesize($path) > 4096) return [];
    try { $data = json_decode((string) file_get_contents($path), true, 5, JSON_THROW_ON_ERROR); }
    catch (JsonException $e) { return []; }
    if (!is_array($data)) return [];
    $safe = [];
    foreach (['started_at', 'completed_at', 'last_success_at'] as $name) {
        $value = $data[$name] ?? null;
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $value)) $safe[$name] = $value;
    }
    if (in_array($data['state'] ?? null, ['running', 'ok', 'failed'], true)) $safe['state'] = $data['state'];
    if (in_array($data['stage'] ?? null, ['initialization', 'database', 'archives', 'import', 'email', 'complete'], true)) $safe['stage'] = $data['stage'];
    foreach (['records', 'archives_pending'] as $name) {
        if (is_int($data[$name] ?? null) && $data[$name] >= 0) $safe[$name] = $data[$name];
    }
    return $safe;
}

function bp_traffic_health_write(string $directory, array $data): void {
    $temp = tempnam($directory, '.health-');
    if ($temp === false) throw new RuntimeException('Collector status unavailable.');
    try {
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        if (!chmod($temp, 0600) || file_put_contents($temp, $json, LOCK_EX) !== strlen($json)
            || !rename($temp, $directory.'/health.json')) throw new RuntimeException('Collector status unavailable.');
    } finally { if (is_file($temp)) unlink($temp); }
}

function bp_traffic_health_state(array $data, int $now): string {
    $started = isset($data['started_at']) ? strtotime($data['started_at']) : false;
    if ($started === false || $started > $now + 60) return 'unknown';
    if ($now - $started > 900) return 'stale';
    return in_array($data['state'] ?? null, ['ok', 'running', 'failed'], true) ? $data['state'] : 'unknown';
}
