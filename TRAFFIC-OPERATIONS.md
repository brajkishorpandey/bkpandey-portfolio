# Traffic collection operation

On 21 December 2026 the live cPanel Cron Jobs page contained no jobs. Stored daily records stopped on 5 November even though current December archives existed. A five-minute scheduled collector was restored through cPanel.

Command:

```sh
/usr/local/bin/php /home/bkpandey/bkpandey-private/traffic-collect.php --mail >> /home/bkpandey/bkpandey-private/traffic-state/collector.log 2>&1
```

Schedule: `*/5 * * * *`. The collector holds a nonblocking exclusive lock, imports at most 15,000 lines per archive per run, and commits cursor advancement together with totals. Repeated runs resume without recounting an unchanged archive. Do not delete cursors or reset the daily tables to retry.

The collector writes private `traffic-state/health.json` after acquiring its lock and on completion or failure. The owner traffic page shows whether a run started within the last 15 minutes. Failed runs record only a fixed stage label, never an exception containing credentials or visitor data. The status directory is excluded from Git and deployment.

Archived origin logs are delayed by cPanel's statistics processing and omit requests served entirely from Cloudflare cache. The five-minute job does not make those archives realtime. Keep Raw Access archiving enabled. Previous months missing from the hosting account cannot be reconstructed from the available December archives; retain stored summaries and restore old raw archives only from an actual backup.

The `--mail` option attempts the previous completed India calendar day's report only after both HTTP and HTTPS archives finish importing and have been refreshed after that day closed. It claims each pending message once. `queued` means PHP's mail server accepted it, not proof of inbox delivery. Backfill does not automatically send dozens of historical emails.

The public page classifier now includes work, notes and the global/Canada/Africa service pages. Previously imported totals are retained; the expanded definition applies to newly imported records. Google Analytics remains consent-based and requires separate reporting authorization for admin totals. Campaign attribution is limited to approved marketing labels and excludes arbitrary query parameters. A `generate_lead` event is emitted only after a successful contact response and only sent to Google after analytics consent.
