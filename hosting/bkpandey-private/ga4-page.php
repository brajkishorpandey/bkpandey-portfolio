<?php
declare(strict_types=1);
require_once __DIR__.'/analytics-live.php';
$today=bp_traffic_today();$rangeError='';
try{[$from,$to]=bp_analytics_range($_GET,$today);}catch(InvalidArgumentException $e){$rangeError=$e->getMessage();[$from,$to]=bp_analytics_range([],$today);}
$settings=bp_site_values($db);
?>
<link rel="stylesheet" href="/assets/css/analytics-live.css?v=1">
<script defer src="/assets/js/analytics-live.js?v=1"></script>
<p>Google Analytics reports consented visitor activity. Realtime covers the last 30 minutes; historical reports can take longer to finish processing.</p>
<p><a class="btn" href="/admin?cloudflare=1">Cloudflare edge analytics ↗</a> <a class="btn" href="/admin?traffic=1">Stored server reports ↗</a></p>
<section class="admin-section analytics-panel" data-analytics-panel data-provider="realtime" data-report-url="/admin?analytics=1&amp;data=realtime" aria-labelledby="realtime-heading">
<h2 id="realtime-heading">Google realtime · last 30 minutes</h2>
<div class="analytics-actions"><button class="btn" type="button" data-refresh>Refresh</button><label><input type="checkbox" data-auto checked> Refresh every 60 seconds while this page is visible</label></div>
<p data-status role="status">Checking the Google reporting connection…</p><div data-output></div>
</section>
<section class="admin-section analytics-panel" aria-labelledby="ga4-history-heading">
<h2 id="ga4-history-heading">Google Analytics history</h2>
<?php if($rangeError): ?><p class="admin-notice admin-error" role="alert"><?= bp_h($rangeError) ?></p><?php endif; ?>
<form action="/admin" method="get" class="traffic-filters"><input type="hidden" name="analytics" value="1">
<div class="field"><label for="ga-from">From date</label><input id="ga-from" name="from" type="date" value="<?= bp_h($from) ?>" max="<?= bp_h($today->format('Y-m-d')) ?>" required></div>
<div class="field"><label for="ga-to">To date</label><input id="ga-to" name="to" type="date" value="<?= bp_h($to) ?>" max="<?= bp_h($today->format('Y-m-d')) ?>" required></div>
<button class="btn btn-primary" type="submit">View date range</button></form>
<div data-analytics-panel data-provider="ga4" data-report-url="<?= bp_h('/admin?analytics=1&data=ga4&from='.$from.'&to='.$to) ?>">
<div class="analytics-actions"><button class="btn" type="button" data-refresh>Refresh history</button></div><p data-status role="status">Checking the Google reporting connection…</p><div data-output></div>
</div></section>
<section class="admin-section analytics-panel" aria-labelledby="ga-connection-heading"><h2 id="ga-connection-heading">Google connection</h2>
<p><?= is_readable(bp_ga4_credentials_path())?'A private reporting credential is installed. A successful report confirms access.':'The private reporting credential is missing. A configured web tag alone cannot load Google reports into admin.' ?></p>
<details><summary>Manage Google Analytics connection</summary><form action="/admin?analytics=1" method="post" enctype="multipart/form-data" class="admin-editor">
<input type="hidden" name="csrf" value="<?= bp_h(bp_csrf()) ?>"><input type="hidden" name="action" value="ga4_config">
<div class="editor-grid">
<div class="field"><label for="ga-measurement">Measurement ID</label><input id="ga-measurement" name="ga4_measurement_id" value="<?= bp_h(bp_ga4_measurement_id($settings['ga4_measurement_id']??'')) ?>" placeholder="G-…" maxlength="22" pattern="G-[A-Z0-9]{4,20}"></div>
<div class="field"><label for="ga-property">Numeric property ID</label><input id="ga-property" name="ga4_property_id" value="<?= bp_h(bp_ga4_property_id($settings['ga4_property_id']??'')) ?>" inputmode="numeric" maxlength="20" pattern="[1-9][0-9]{4,19}"></div>
<div class="field"><label for="ga-stream">Numeric web stream ID (optional)</label><input id="ga-stream" name="ga4_stream_id" value="<?= bp_h(bp_ga4_stream_id($settings['ga4_stream_id']??'')) ?>" inputmode="numeric" maxlength="20" pattern="[1-9][0-9]{0,19}"><small>Restricts realtime to this stream. Without it, realtime reports the entire property.</small></div>
<div class="field"><label for="ga-credential">Read-only reporting credential · JSON, up to 16 KB</label><input id="ga-credential" type="file" name="ga4_credentials" accept="application/json,.json"><small>Stored privately outside the public website. Leave empty to keep an installed credential.</small></div>
</div><p>Enable the Google Analytics Data API in the credential’s Google Cloud project. Give that service account Viewer access to this GA4 property. The website requests analytics.readonly access; it does not change your Google property.</p>
<p><a href="https://analytics.google.com/" target="_blank" rel="noopener">Open Google Analytics ↗</a></p><button class="btn btn-primary" type="submit">Save Google connection</button>
</form></details></section>
