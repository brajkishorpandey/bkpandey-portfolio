<?php
declare(strict_types=1);
require_once __DIR__.'/ga4.php';
require_once __DIR__.'/traffic.php';

function bp_analytics_range(array $input, DateTimeImmutable $today): array {
    $to = $today->format('Y-m-d');
    $from = $today->modify('-6 days')->format('Y-m-d');
    if (isset($input['day'])) {
        $day = bp_traffic_valid_day($input['day'], $today);
        if ($day === null) throw new InvalidArgumentException('Choose a valid report date.');
        return [$day, $day];
    }
    foreach (['from', 'to'] as $name) {
        if (!isset($input[$name])) continue;
        $date = bp_traffic_valid_day($input[$name], $today);
        if ($date === null) throw new InvalidArgumentException('Choose valid dates up to today.');
        if ($name === 'from') $from = $date; else $to = $date;
    }
    if ($from > $to || (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days > 90) {
        throw new InvalidArgumentException('Choose an ordered date range of up to 91 days.');
    }
    return [$from, $to];
}

function bp_analytics_private_write(string $path, array $value): void {
    if (!in_array($path, [bp_ga4_credentials_path(), bp_cloudflare_credentials_path()], true)) {
        throw new RuntimeException('Invalid reporting credential destination.');
    }
    $json = json_encode($value, JSON_THROW_ON_ERROR);
    $temp = tempnam(dirname($path), '.reporting-');
    if ($temp === false) throw new RuntimeException('The private reporting folder is not writable.');
    try {
        if (!chmod($temp, 0600) || file_put_contents($temp, $json, LOCK_EX) !== strlen($json) || !rename($temp, $path)) {
            throw new RuntimeException('The reporting credential could not be saved.');
        }
    } finally {
        if (is_file($temp)) unlink($temp);
    }
}

function bp_analytics_google_credentials(array $data): array {
    $email = $data['client_email'] ?? null;
    $key = $data['private_key'] ?? null;
    if (($data['type'] ?? null) !== 'service_account' || !is_string($email)
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '.iam.gserviceaccount.com')
        || !is_string($key) || strlen($key) > 8192
        || !preg_match('~^-----BEGIN PRIVATE KEY-----[\r\n]+[A-Za-z0-9+/=\r\n]+-----END PRIVATE KEY-----\s*$~D', $key)
        || @openssl_pkey_get_private($key) === false) {
        throw new InvalidArgumentException('Choose a valid Google service account JSON credential.');
    }
    // Ignore uploaded URLs, filenames and executable-looking extra fields entirely.
    return ['type' => 'service_account', 'client_email' => $email, 'private_key' => $key];
}

function bp_analytics_google_upload(array $file): void {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return;
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
        || !is_uploaded_file($file['tmp_name']) || !is_string($file['name'] ?? null)
        || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'json'
        || filesize($file['tmp_name']) > 16384) {
        throw new InvalidArgumentException('Upload a service account JSON file up to 16 KB.');
    }
    try {
        $data = json_decode((string) file_get_contents($file['tmp_name']), true, 12, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new InvalidArgumentException('Choose a valid Google JSON credential.');
    }
    if (!is_array($data)) throw new InvalidArgumentException('Choose a valid Google JSON credential.');
    bp_analytics_private_write(bp_ga4_credentials_path(), bp_analytics_google_credentials($data));
}

function bp_cloudflare_credentials_path(): string { return __DIR__.'/cloudflare-analytics.json'; }

function bp_cloudflare_credentials(): ?array {
    $path = bp_cloudflare_credentials_path();
    if (!is_readable($path)) return null;
    if (filesize($path) > 4096) throw new RuntimeException('The Cloudflare credential is invalid.');
    $data = json_decode((string) file_get_contents($path), true, 6, JSON_THROW_ON_ERROR);
    if (!is_array($data) || !preg_match('/^[a-f0-9]{32}$/D', (string) ($data['zone_id'] ?? ''))
        || !preg_match('/^[A-Za-z0-9_-]{20,200}$/D', (string) ($data['api_token'] ?? ''))) {
        throw new RuntimeException('The Cloudflare credential is invalid.');
    }
    return ['zone_id' => $data['zone_id'], 'api_token' => $data['api_token']];
}

function bp_cloudflare_save(array $input): void {
    $zone = strtolower(trim(is_string($input['cloudflare_zone_id'] ?? null) ? $input['cloudflare_zone_id'] : ''));
    $token = trim(is_string($input['cloudflare_api_token'] ?? null) ? $input['cloudflare_api_token'] : '');
    if (!preg_match('/^[a-f0-9]{32}$/D', $zone)) throw new InvalidArgumentException('Enter the 32-character Cloudflare zone ID.');
    if ($token === '') {
        $existing = bp_cloudflare_credentials();
        if (!$existing || !hash_equals($existing['zone_id'], $zone)) throw new InvalidArgumentException('Enter an Analytics Read token for this zone.');
        $token = $existing['api_token'];
    }
    if (!preg_match('/^[A-Za-z0-9_-]{20,200}$/D', $token)) throw new InvalidArgumentException('Enter a valid Cloudflare API token.');
    bp_analytics_private_write(bp_cloudflare_credentials_path(), ['zone_id' => $zone, 'api_token' => $token]);
}

function bp_analytics_number(mixed $value): int {
    if ((!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value)))
        || !is_finite((float) $value) || $value < 0 || $value > 1e15) {
        throw new RuntimeException('The provider returned an invalid metric.');
    }
    return (int) round((float) $value);
}

function bp_cloudflare_window(?string $day, DateTimeImmutable $now): array {
    $zone = new DateTimeZone('Asia/Kolkata');
    $utc = new DateTimeZone('UTC');
    if ($day === null) {
        $end = $now; $start = $now->modify('-24 hours');
    } else {
        if (bp_traffic_valid_day($day, $now->setTimezone($zone)->setTime(0, 0)) === null) {
            throw new InvalidArgumentException('Choose a valid Cloudflare report date.');
        }
        $start = new DateTimeImmutable($day, $zone);
        $end = min($start->modify('+1 day'), $now);
    }
    if ($start < $now->modify('-30 days') || $start >= $end) {
        throw new InvalidArgumentException('Choose a Cloudflare date within the last 30 days.');
    }
    return [$start->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'), $end->setTimezone($utc)->format('Y-m-d\TH:i:s\Z')];
}

function bp_cloudflare_query(): string {
    $filter = 'filter:{datetime_geq:$start,datetime_lt:$end,clientRequestHTTPHost:"bkpandey.com",requestSource:"eyeball"}';
    return 'query PortfolioTraffic($zone:string,$start:Time,$end:Time){viewer{zones(filter:{zoneTag:$zone}){'
        .'totals:httpRequestsAdaptiveGroups(limit:1,'.$filter.'){count sum{edgeResponseBytes visits}} '
        .'countries:httpRequestsAdaptiveGroups(limit:10,orderBy:[count_DESC],'.$filter.'){count dimensions{clientCountryName}} '
        .'trend:httpRequestsAdaptiveGroups(limit:30,orderBy:[datetimeHour_ASC],'.$filter.'){count dimensions{datetimeHour}} '
        .'statuses:httpRequestsAdaptiveGroups(limit:600,'.$filter.'){count dimensions{edgeResponseStatus}} '
        .'cache:httpRequestsAdaptiveGroups(limit:30,'.$filter.'){count dimensions{cacheStatus}} '
        .'}}}';
}

function bp_cloudflare_parse(array $data): array {
    if (!empty($data['errors']) || !isset($data['data']['viewer']['zones'][0])) {
        throw new RuntimeException('Cloudflare could not return this zone report.');
    }
    $zone = $data['data']['viewer']['zones'][0];
    foreach (['totals', 'countries', 'trend', 'statuses', 'cache'] as $key) {
        if (!isset($zone[$key]) || !is_array($zone[$key])) throw new RuntimeException('Cloudflare returned an incomplete report.');
    }
    $top = $zone['totals'][0] ?? null;
    $metrics = ['requests' => 0, 'bytes' => 0, 'visits' => 0, 'cached_requests' => 0, 'http4xx' => 0, 'http5xx' => 0];
    if ($top !== null) {
        $metrics['requests'] = bp_analytics_number($top['count'] ?? null);
        $metrics['bytes'] = bp_analytics_number($top['sum']['edgeResponseBytes'] ?? null);
        $metrics['visits'] = bp_analytics_number($top['sum']['visits'] ?? null);
    }
    $rows = [];
    foreach (['countries' => 'clientCountryName', 'trend' => 'datetimeHour', 'statuses' => 'edgeResponseStatus', 'cache' => 'cacheStatus'] as $key => $dimension) {
        $rows[$key] = [];
        foreach ($zone[$key] as $row) {
            if (!isset($row['dimensions'][$dimension]) || !is_scalar($row['dimensions'][$dimension])) {
                throw new RuntimeException('Cloudflare returned an invalid dimension.');
            }
            $name = (string) $row['dimensions'][$dimension]; $count = bp_analytics_number($row['count'] ?? null);
            $rows[$key][] = ['name' => $name, 'value' => $count];
            if ($key === 'cache' && strtolower($name) === 'hit') $metrics['cached_requests'] += $count;
            if ($key === 'statuses' && (int)$name >= 400 && (int)$name < 500) $metrics['http4xx'] += $count;
            if ($key === 'statuses' && (int)$name >= 500 && (int)$name < 600) $metrics['http5xx'] += $count;
        }
    }
    $metrics['cache_hit_percent'] = $metrics['requests'] > 0 ? min(100, round(100 * $metrics['cached_requests'] / $metrics['requests'], 1)) : null;
    return ['metrics' => $metrics, 'has_rows' => $top !== null] + $rows;
}

function bp_cloudflare_report(?string $day = null): array {
    $credentials = bp_cloudflare_credentials();
    if ($credentials === null) throw new RuntimeException('Connect a read-only Cloudflare reporting token.');
    bp_cloudflare_window($day, new DateTimeImmutable('now', new DateTimeZone('UTC')));
    return bp_cached('cloudflare:v1:'.hash_file('sha256', bp_cloudflare_credentials_path()).':'.($day ?? 'last24h'), function () use ($credentials, $day): array {
        [$from, $to] = bp_cloudflare_window($day, new DateTimeImmutable('now', new DateTimeZone('UTC')));
        $data = bp_ga4_request('https://api.cloudflare.com/client/v4/graphql', json_encode([
            'query' => bp_cloudflare_query(), 'variables' => ['zone' => $credentials['zone_id'], 'start' => $from, 'end' => $to],
        ], JSON_THROW_ON_ERROR), ['Authorization: Bearer '.$credentials['api_token'], 'Content-Type: application/json', 'Accept: application/json']);
        return bp_cloudflare_parse($data) + ['from' => $from, 'to' => $to, 'fetched_at' => bp_now(), 'scope' => 'bkpandey.com hostname; visitor-facing edge requests'];
    }, 60);
}

function bp_analytics_payload(PDO $db, array $input): array {
    $provider = $input['data'] ?? null;
    if (!is_string($provider) || !in_array($provider, ['ga4', 'realtime', 'cloudflare'], true)) {
        throw new InvalidArgumentException('Choose a supported reporting provider.');
    }
    $settings = bp_site_values($db);
    if ($provider === 'cloudflare') {
        if (!is_readable(bp_cloudflare_credentials_path())) return ['state' => 'disconnected', 'message' => 'Connect your Cloudflare zone and Analytics Read API token below.'];
        $day = $input['day'] ?? null;
        if ($day === '') $day = null;
        if ($day !== null && !is_string($day)) throw new InvalidArgumentException('Choose a valid Cloudflare date.');
        return ['state' => 'ok', 'report' => bp_cloudflare_report($day)];
    }
    $property = bp_ga4_property_id($settings['ga4_property_id'] ?? '');
    if ($property === '' || !is_readable(bp_ga4_credentials_path())) {
        return ['state' => 'disconnected', 'message' => 'Connect your GA4 property and private read-only reporting credential below. No Google report has been retrieved.'];
    }
    if ($provider === 'realtime') return ['state' => 'ok', 'report' => bp_ga4_realtime($property, bp_ga4_stream_id($settings['ga4_stream_id'] ?? ''))];
    [$from, $to] = bp_analytics_range($input, bp_traffic_today());
    return ['state' => 'ok', 'report' => bp_ga4_report($property, $from, $to) + ['from' => $from, 'to' => $to, 'scope' => 'bkpandey.com and www.bkpandey.com; dates follow the GA4 property time zone']];
}
