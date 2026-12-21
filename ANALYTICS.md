# Owner analytics

The public website continues to require consent for Google Analytics. Reports are available only after owner login, at `/admin?analytics=1` (Google) and `/admin?cloudflare=1` (Cloudflare). The existing `/admin?traffic=1` contains separate origin-log history.

## Google Analytics

- The existing web measurement ID and numeric property ID remain in the website settings. The optional numeric web stream ID limits realtime to one stream. Without it, the UI explicitly labels realtime as the entire property; historical queries always filter `bkpandey.com` and `www.bkpandey.com`.
- Enable Google Analytics Data API in the reporting credential’s Google Cloud project. Give a service account **Viewer** access to the GA4 property. A Google login alone does not authorize the server to read reports.
- The owner can upload the service account JSON from the Google connection form. It is validated, reduced to the required fields and written atomically with mode `0600` to `bkpandey-private/ga4-credentials.json`, outside the web root. The file is excluded from Git and releases. Reports never include its private key or access token.
- Realtime queries the last 30 minutes, using Google totals rather than summing per-country users. History supports up to 91 inclusive dates and shows users, sessions, engagement, page views, sources, countries, pages and a daily trend.
- Realtime reports are cached for 30 seconds; today’s historical report for five minutes; older historical reports for one hour. Provider retrieval timestamps remain visible. Google’s own processing and privacy thresholds can also delay or limit results.

## Cloudflare

- The owner supplies the `bkpandey.com` zone ID and a token restricted to that zone with **Zone → Analytics → Read**. DNS, purge and account administration permissions are unnecessary.
- The connection form stores these privately with mode `0600` in `bkpandey-private/cloudflare-analytics.json`. A blank token keeps the installed token only for the same zone. Tokens are never rendered back to the browser and are excluded from Git and deployment packages.
- Uses the current GraphQL Analytics endpoint, not the retired Zone Analytics REST endpoint. The adaptive HTTP dataset is filtered to the canonical `bkpandey.com` hostname and visitor-facing (`eyeball`) traffic.
- Reports the latest 24 hours, or a selected India calendar date in the last 30 days, with requests, Cloudflare visits, bytes, cache status, HTTP status, countries and an hourly UTC trend. Today ends at the query time. Cloudflare plan query-window limits still apply.
- Cloudflare estimates and visits are distinct from unique people or Google users. HTTP 4xx/5xx counts are not bot or attack counts. Plan-dependent Bot Management statistics are not fabricated.
- Reports are cached for 60 seconds. Owner pages poll at most once per minute while visible, with pause controls and a five-minute error backoff. An unconfigured connection stops automatic polling. Refresh never bypasses the provider cache.

## Security and operation

JSON reports use the existing clean owner route (`/admin?...&data=...`), require a valid owner session and use `Cache-Control: no-store`. Credential changes use POST plus the existing CSRF check. The session lock is released before remote reporting requests. All API destinations are fixed, TLS certificates are verified, redirects are disabled and response sizes/timeouts are bounded. Provider labels use text nodes, not HTML.

The UI distinguishes disconnected, failed, valid-empty and successful reports. A failed update retains an earlier successful report only with a visible stale-data message and retrieval time. No sample counts are shown as live data.

Existing server-log collection and daily email are separate from these API reports. A configured measurement ID does not prove reporting credentials are installed, data is flowing or daily email is running. Verify the collector schedule, latest collected date and mail delivery independently.

## Primary references

- https://developers.google.com/analytics/devguides/reporting/data/v1/realtime-api-schema
- https://developers.google.com/analytics/devguides/reporting/data/v1/rest/v1beta/properties/runRealtimeReport
- https://developers.google.com/analytics/devguides/reporting/data/v1/basics
- https://developers.cloudflare.com/analytics/graphql-api/tutorials/end-customer-analytics/
- https://developers.cloudflare.com/analytics/graphql-api/migration-guides/zone-analytics/
- https://developers.cloudflare.com/analytics/graphql-api/sampling/
