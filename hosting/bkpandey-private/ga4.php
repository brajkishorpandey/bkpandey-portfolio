<?php
declare(strict_types=1);

const BP_GA4_METRICS = [
    'activeUsers' => 'Active users',
    'sessions' => 'Sessions',
    'engagedSessions' => 'Engaged sessions',
    'screenPageViews' => 'Page views',
];

function bp_ga4_measurement_id(mixed $value): string {
    return is_string($value) && preg_match('/^G-[A-Z0-9]{4,20}$/D', $value) ? $value : '';
}

function bp_ga4_property_id(mixed $value): string {
    return is_string($value) && preg_match('/^[1-9][0-9]{4,19}$/D', $value) ? $value : '';
}

function bp_ga4_credentials_path(): string {
    return __DIR__.'/ga4-credentials.json';
}

function bp_ga4_base64url(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function bp_ga4_assertion(array $credentials, int $now): string {
    $email = $credentials['client_email'] ?? '';
    $key = $credentials['private_key'] ?? '';
    if (($credentials['type'] ?? '') !== 'service_account' || !is_string($email)
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '.iam.gserviceaccount.com')
        || !is_string($key) || !str_starts_with($key, '-----BEGIN PRIVATE KEY-----')) {
        throw new RuntimeException('Install a valid Google service account credential.');
    }
    $claims = [
        'iss' => $email,
        'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 300,
    ];
    $unsigned = bp_ga4_base64url('{"alg":"RS256","typ":"JWT"}').'.'.bp_ga4_base64url(json_encode($claims, JSON_THROW_ON_ERROR));
    if (!@openssl_sign($unsigned, $signature, $key, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('The Google credential could not sign the reporting request.');
    }
    return $unsigned.'.'.bp_ga4_base64url($signature);
}

function bp_ga4_request(string $url, string $body, array $headers): array {
    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Google Analytics could not be reached.');
    }
    $raw = '';
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$raw): int {
            if (strlen($raw) + strlen($chunk) > 65536) {
                return 0;
            }
            $raw .= $chunk;
            return strlen($chunk);
        },
    ]);
    if (curl_exec($curl) === false || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) {
        throw new RuntimeException('Google Analytics rejected or could not complete the request.');
    }
    $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new RuntimeException('Google Analytics returned an invalid response.');
    }
    return $data;
}

function bp_ga4_access_token(): string {
    $path = bp_ga4_credentials_path();
    if (!is_readable($path) || filesize($path) > 16384) {
        throw new RuntimeException('The private Google Analytics credential is missing or invalid.');
    }
    $credentials = json_decode((string) file_get_contents($path), true, 12, JSON_THROW_ON_ERROR);
    $assertion = bp_ga4_assertion(is_array($credentials) ? $credentials : [], time());
    $token = bp_ga4_request('https://oauth2.googleapis.com/token', http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $assertion,
    ]), ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'])['access_token'] ?? '';
    if (!is_string($token) || !preg_match('/^[A-Za-z0-9._~-]{1,4096}$/D', $token)) {
        throw new RuntimeException('Google Analytics authorization failed.');
    }
    return $token;
}

function bp_ga4_stream_id(mixed $value): string {
    return is_string($value) && preg_match('/^[1-9][0-9]{0,19}$/D', $value) ? $value : '';
}

function bp_ga4_metric_values(array $report, array $names, ?array $row = null): array {
    $headers = array_column($report['metricHeaders'] ?? [], 'name');
    if (count($headers) !== count($names) || array_diff($names, $headers)) {
        throw new RuntimeException('Google returned an incomplete report.');
    }
    $values = [];
    foreach ($names as $name) {
        $raw = $row['metricValues'][array_search($name, $headers, true)]['value'] ?? ($row === null ? '0' : null);
        if (!is_string($raw) || !preg_match('/^[0-9]+(?:\.[0-9]+)?$/D', $raw)
            || !is_finite((float)$raw) || (float)$raw > 1e15) {
            throw new RuntimeException('Google returned an invalid metric.');
        }
        $values[$name] = max(0, (int) round((float) $raw));
    }
    return $values;
}

function bp_ga4_report(string $property, string $day, ?string $end = null): array {
    $end = $end ?? $day;
    foreach ([$day, $end] as $date) {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Choose valid report dates.');
        }
    }
    if (bp_ga4_property_id($property) === '' || $end < $day
        || (new DateTimeImmutable($day))->diff(new DateTimeImmutable($end))->days > 90) {
        throw new InvalidArgumentException('Choose a valid Google Analytics property and date.');
    }
    $path = bp_ga4_credentials_path();
    if (!is_readable($path) || !is_int($size = filesize($path)) || $size > 16384) {
        throw new RuntimeException('The private Google Analytics credential is missing or invalid.');
    }
    // Only the report is cached. OAuth tokens and the key stay out of caches and public responses.
    return bp_cached('ga4:v2:'.$property.':'.$day.':'.$end.':'.hash_file('sha256', $path), function () use ($property, $day, $end): array {
        $token = bp_ga4_access_token();
        $date = [['startDate' => $day, 'endDate' => $end]];
        // Limit results to this website even if its property has additional streams.
        $hostFilter = ['filter' => ['fieldName' => 'hostName', 'stringFilter' => [
            'matchType' => 'FULL_REGEXP', 'value' => '^(www\\.)?bkpandey\\.com$', 'caseSensitive' => false,
        ]]];
        $result = bp_ga4_request('https://analyticsdata.googleapis.com/v1beta/properties/'.$property.':batchRunReports',
            json_encode(['requests' => [
                ['dateRanges' => $date, 'dimensionFilter' => $hostFilter,
                    'metrics' => array_map(static fn ($name) => ['name' => $name], array_keys(BP_GA4_METRICS))],
                ['dateRanges' => $date, 'dimensionFilter' => $hostFilter,
                    'dimensions' => [['name' => 'sessionSourceMedium']], 'metrics' => [['name' => 'sessions']],
                    'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]], 'limit' => '10'],
                ['dateRanges' => $date, 'dimensionFilter' => $hostFilter,
                    'dimensions' => [['name' => 'country']], 'metrics' => [['name' => 'activeUsers']],
                    'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]], 'limit' => '10'],
                ['dateRanges' => $date, 'dimensionFilter' => $hostFilter,
                    'dimensions' => [['name' => 'pagePath']], 'metrics' => [['name' => 'screenPageViews']],
                    'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]], 'limit' => '10'],
                ['dateRanges' => $date, 'dimensionFilter' => $hostFilter,
                    'dimensions' => [['name' => 'date']], 'metrics' => [['name' => 'screenPageViews']],
                    'orderBys' => [['dimension' => ['dimensionName' => 'date']]], 'limit' => '91'],
            ]], JSON_THROW_ON_ERROR),
            ['Authorization: Bearer '.$token, 'Content-Type: application/json', 'Accept: application/json']);
        $totals = $result['reports'][0] ?? [];
        $metrics = bp_ga4_metric_values($totals, array_keys(BP_GA4_METRICS), $totals['rows'][0] ?? null);
        $sources = [];
        $sourceReport = $result['reports'][1] ?? [];
        bp_ga4_metric_values($sourceReport, ['sessions']);
        foreach ($sourceReport['rows'] ?? [] as $row) {
            $sources[] = [
                'name' => (string) ($row['dimensionValues'][0]['value'] ?? '(not set)'),
                'sessions' => bp_ga4_metric_values($sourceReport, ['sessions'], $row)['sessions'],
            ];
        }
        $extra = [];
        foreach ([2 => ['countries', 'activeUsers'], 3 => ['pages', 'screenPageViews'], 4 => ['trend', 'screenPageViews']] as $index => [$key, $metric]) {
            $report = $result['reports'][$index] ?? [];
            bp_ga4_metric_values($report, [$metric]);
            $extra[$key] = [];
            foreach ($report['rows'] ?? [] as $row) {
                $label = (string) ($row['dimensionValues'][0]['value'] ?? '(not set)');
                if ($key === 'trend' && preg_match('/^([0-9]{4})([0-9]{2})([0-9]{2})$/D', $label, $m)) {
                    $label = $m[1].'-'.$m[2].'-'.$m[3];
                }
                $extra[$key][] = ['name' => $label, 'value' => bp_ga4_metric_values($report, [$metric], $row)[$metric]];
            }
        }
        return $extra + ['metrics' => $metrics, 'sources' => $sources, 'has_rows' => !empty($totals['rows']),
            'timezone' => (string) ($totals['metadata']['timeZone'] ?? ''), 'fetched_at' => bp_now()];
    }, $end >= (new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d') ? 300 : 3600);
}

function bp_ga4_realtime(string $property, string $stream = ''): array {
    if (bp_ga4_property_id($property) === '' || ($stream !== '' && bp_ga4_stream_id($stream) === '')) {
        throw new InvalidArgumentException('Choose valid Google property and stream identifiers.');
    }
    $path = bp_ga4_credentials_path();
    if (!is_readable($path)) {
        throw new RuntimeException('Install the private Google reporting credential.');
    }
    return bp_cached('ga4:realtime:v1:'.$property.':'.$stream.':'.hash_file('sha256', $path), function () use ($property, $stream): array {
        $token = bp_ga4_access_token();
        $base = ['minuteRanges' => [['startMinutesAgo' => 29, 'endMinutesAgo' => 0]]];
        if ($stream !== '') {
            $base['dimensionFilter'] = ['filter' => ['fieldName' => 'streamId',
                'stringFilter' => ['matchType' => 'EXACT', 'value' => $stream]]];
        }
        $headers = ['Authorization: Bearer '.$token, 'Content-Type: application/json', 'Accept: application/json'];
        $url = 'https://analyticsdata.googleapis.com/v1beta/properties/'.$property.':runRealtimeReport';
        $names = ['activeUsers', 'screenPageViews', 'eventCount'];
        $total = bp_ga4_request($url, json_encode($base + ['metrics' => array_map(static fn($n) => ['name' => $n], $names)], JSON_THROW_ON_ERROR), $headers);
        $countries = bp_ga4_request($url, json_encode($base + ['dimensions' => [['name' => 'country']],
            'metrics' => [['name' => 'activeUsers']], 'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]], 'limit' => '10'], JSON_THROW_ON_ERROR), $headers);
        bp_ga4_metric_values($countries, ['activeUsers']);
        $rows = [];
        foreach ($countries['rows'] ?? [] as $row) {
            $rows[] = ['name' => (string) ($row['dimensionValues'][0]['value'] ?? '(not set)'),
                'value' => bp_ga4_metric_values($countries, ['activeUsers'], $row)['activeUsers']];
        }
        // The total is a separate Google query: country user counts must never be summed.
        return ['metrics' => bp_ga4_metric_values($total, $names, $total['rows'][0] ?? null),
            'countries' => $rows, 'scope' => $stream !== '' ? 'Selected web stream' : 'Entire GA4 property — set a numeric stream ID to restrict this view',
            'fetched_at' => bp_now(), 'has_rows' => !empty($total['rows'])];
    }, 30);
}
