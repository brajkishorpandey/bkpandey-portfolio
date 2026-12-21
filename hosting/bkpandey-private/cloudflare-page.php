<?php
declare(strict_types=1);
require_once __DIR__.'/analytics-live.php';
$today=bp_traffic_today();$day=$_GET['day']??'';
if(!is_string($day)||($day!==''&&bp_traffic_valid_day($day,$today)===null))$day='';
$cfZone='';$cfInstalled=is_readable(bp_cloudflare_credentials_path());
try{$cfZone=bp_cloudflare_credentials()['zone_id']??'';}catch(Throwable $e){}
?>
<link rel="stylesheet" href="/assets/css/analytics-live.css?v=1">
<script defer src="/assets/js/analytics-live.js?v=1"></script>
<p>Cloudflare measures requests at the network edge, including cached responses and bot traffic. These counts differ from Google’s consented users and from origin-server logs.</p>
<p><a class="btn" href="/admin?analytics=1">Google Analytics ↗</a> <a class="btn" href="/admin?traffic=1">Stored server reports ↗</a></p>
<section class="admin-section analytics-panel" aria-labelledby="cf-period-heading"><h2 id="cf-period-heading">Reporting period</h2>
<form method="get" action="/admin" class="traffic-filters"><input type="hidden" name="cloudflare" value="1">
<div class="field"><label for="cf-day">India reporting date · leave blank for the latest 24 hours</label><input id="cf-day" name="day" type="date" value="<?= bp_h($day) ?>" min="<?= bp_h($today->modify('-29 days')->format('Y-m-d')) ?>" max="<?= bp_h($today->format('Y-m-d')) ?>"></div>
<button class="btn btn-primary" type="submit">View report</button><a class="btn" href="/admin?cloudflare=1">Latest 24 hours</a></form></section>
<section class="admin-section analytics-panel" data-analytics-panel data-provider="cloudflare" data-report-url="<?= bp_h('/admin?cloudflare=1&data=cloudflare'.($day!==''?'&day='.$day:'')) ?>" aria-labelledby="cf-report-heading">
<h2 id="cf-report-heading">Cloudflare · <?= $day!==''?bp_h($day):'latest 24 hours' ?></h2>
<div class="analytics-actions"><button class="btn" type="button" data-refresh>Refresh</button><label><input type="checkbox" data-auto checked> Refresh every 60 seconds while visible</label></div>
<p data-status role="status">Checking the Cloudflare reporting connection…</p><div data-output></div>
<p class="muted">Cloudflare’s adaptive dataset can return estimates. Visits are a Cloudflare metric, not unique people. HTTP errors do not by themselves identify bots or attacks. Detailed bot classification depends on your Cloudflare plan and is not inferred here.</p>
</section>
<section class="admin-section analytics-panel" aria-labelledby="cf-connection-heading"><h2 id="cf-connection-heading">Cloudflare connection</h2>
<p><?= $cfInstalled?'A private reporting credential is installed. A successful report confirms access.':'Connect your zone to load Cloudflare reports.' ?></p>
<details><summary>Manage Cloudflare reporting connection</summary><form method="post" action="/admin?cloudflare=1" class="admin-editor" autocomplete="off">
<input type="hidden" name="csrf" value="<?= bp_h(bp_csrf()) ?>"><input type="hidden" name="action" value="cloudflare_config">
<div class="editor-grid"><div class="field"><label for="cf-zone">bkpandey.com zone ID</label><input id="cf-zone" name="cloudflare_zone_id" value="<?= bp_h($cfZone) ?>" maxlength="32" pattern="[A-Fa-f0-9]{32}" required></div>
<div class="field"><label for="cf-token">Analytics Read API token</label><input id="cf-token" type="password" name="cloudflare_api_token" autocomplete="new-password" maxlength="200"><small>Restrict the token to this zone with Zone → Analytics → Read. Leave empty to keep the existing token for the same zone.</small></div></div>
<p>The token is stored outside public_html and never sent to browser reports. DNS changes, cache purges and account administration are not needed for reporting.</p><p><a href="https://dash.cloudflare.com/" target="_blank" rel="noopener">Open Cloudflare ↗</a></p>
<button class="btn btn-primary" type="submit">Save Cloudflare connection</button></form></details></section>
