/* Owner-only aggregate reports. Provider values are rendered as text, never HTML. */
(() => {
 'use strict';
 const make = (tag, text, cls) => {
  const el = document.createElement(tag);
  if (text !== undefined) el.textContent = String(text);
  if (cls) el.className = cls;
  return el;
 };
 const number = value => Number.isFinite(Number(value)) ? Number(value).toLocaleString() : 'Unavailable';
 const cards = entries => {
  const list = make('dl', undefined, 'analytics-metrics');
  for (const [label, value] of entries) {
   const item = make('div'); item.append(make('dt', label), make('dd', value)); list.append(item);
  }
  return list;
 };
 const table = (title, rows, heading) => {
  const section = make('section', undefined, 'analytics-table'); section.append(make('h3', title));
  if (!rows.length) { section.append(make('p', 'No rows returned for this period.')); return section; }
  const wrap = make('div', undefined, 'admin-list-wrap'); const grid = make('table', undefined, 'admin-list');
  const head = make('thead'); const header = make('tr');
  for (const label of ['Name', heading]) { const cell = make('th', label); cell.scope = 'col'; header.append(cell); }
  head.append(header); grid.append(head); const body = make('tbody');
  for (const row of rows) {
   const tr = make('tr'); const name = make('th', row.name); name.scope = 'row';
   tr.append(name, make('td', number(row.value))); body.append(tr);
  }
  grid.append(body); wrap.append(grid); section.append(wrap); return section;
 };
 const chart = (title, rows) => {
  const section = make('section', undefined, 'analytics-chart'); section.append(make('h3', title));
  const max = Math.max(1, ...rows.map(row => Number(row.value) || 0)); const list = make('ol');
  for (const row of rows) {
   const item = make('li'); const bar = make('span', undefined, 'analytics-bar');
   bar.setAttribute('aria-hidden', 'true'); bar.style.width = `${Math.min(100, Math.max(0, 100 * Number(row.value) / max))}%`;
   const label = make('span', row.name, 'analytics-chart-label'); const track = make('span', undefined, 'analytics-track');
   track.append(bar); item.append(label, track, make('strong', number(row.value))); list.append(item);
  }
  section.append(list); return section;
 };
 function render(provider, report) {
  const out = make('div'); const metrics = report.metrics;
  if (provider === 'realtime') {
   out.append(cards([['Active users · 30 min', number(metrics.activeUsers)], ['Page views · 30 min', number(metrics.screenPageViews)], ['Events · 30 min', number(metrics.eventCount)]]));
   out.append(table('Active users by country · last 30 minutes', report.countries, 'Active users'));
  } else if (provider === 'ga4') {
   out.append(cards([['Active users', number(metrics.activeUsers)], ['Sessions', number(metrics.sessions)], ['Engaged sessions', number(metrics.engagedSessions)], ['Page views', number(metrics.screenPageViews)]]));
   out.append(make('p', `${report.from} → ${report.to}. Property time zone: ${report.timezone || 'not returned'}.`));
   out.append(chart('Page views by date', report.trend));
   out.append(table('Sources / medium', report.sources.map(row => ({name: row.name, value: row.sessions})), 'Sessions'));
   out.append(table('Top countries', report.countries, 'Active users'), table('Top pages', report.pages, 'Page views'));
  } else {
   out.append(cards([['Edge requests · estimated', number(metrics.requests)], ['Cloudflare visits · estimated', number(metrics.visits)], ['Data transferred', `${number(metrics.bytes)} bytes`], ['Cache HIT share · all requests', metrics.cache_hit_percent === null ? 'No requests' : `${metrics.cache_hit_percent}%`], ['HTTP 4xx responses', number(metrics.http4xx)], ['HTTP 5xx responses', number(metrics.http5xx)]]));
   out.append(make('p', `UTC window: ${report.from} → ${report.to}`));
   out.append(chart('Requests by hour · UTC', report.trend));
   out.append(table('Top countries by requests', report.countries, 'Requests'), table('HTTP response status', report.statuses, 'Requests'), table('Cache status', report.cache, 'Requests'));
  }
  if (!report.has_rows) out.prepend(make('p', 'The provider returned no activity for this period.'));
  if (report.scope) out.append(make('p', report.scope, 'muted'));
  out.append(make('p', `Retrieved ${report.fetched_at} UTC.`, 'muted')); return out;
 }
 for (const panel of document.querySelectorAll('[data-analytics-panel]')) {
  const status = panel.querySelector('[data-status]'), output = panel.querySelector('[data-output]');
  const button = panel.querySelector('[data-refresh]'), auto = panel.querySelector('[data-auto]');
  if (!status || !output || !button) continue;
  let busy = false, disconnected = false, retryAt = 0;
  async function refresh() {
   if (busy) return;
   busy = true; button.disabled = true; panel.setAttribute('aria-busy', 'true'); status.textContent = 'Retrieving the latest available provider report…';
   const controller = new AbortController(); const timeout = setTimeout(() => controller.abort(), 22000);
   try {
    const response = await fetch(panel.dataset.reportUrl, {credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}, signal: controller.signal});
    if (response.status === 401) throw new Error('Your session expired. Sign in again to view reports.');
    const data = await response.json();
    if (!response.ok || data.state === 'error') throw new Error(data.message || 'The report could not be retrieved.');
    disconnected = data.state === 'disconnected';
    if (disconnected) { output.replaceChildren(); status.textContent = data.message; panel.classList.remove('analytics-stale'); return; }
    if (data.state !== 'ok' || !data.report || !data.report.metrics) throw new Error('The provider returned an incomplete report.');
    output.replaceChildren(render(panel.dataset.provider, data.report)); panel.classList.remove('analytics-stale'); retryAt = 0;
    status.textContent = panel.dataset.provider === 'realtime' ? 'Latest available Google realtime data. Updates every 60 seconds when enabled.' : 'Latest available provider data. Retrieval times and reporting scope are shown below.';
   } catch (error) {
    retryAt = Date.now() + 300000; panel.classList.add('analytics-stale');
    status.textContent = (error.name === 'AbortError' ? 'The provider request timed out. Try refreshing.' : error.message) + (output.childNodes.length ? ' Showing the earlier report with its retrieval time.' : '');
   } finally { clearTimeout(timeout); busy = false; button.disabled = false; panel.setAttribute('aria-busy', 'false'); }
  }
  button.addEventListener('click', () => { disconnected = false; refresh(); }); refresh();
  if (auto) setInterval(() => { if (auto.checked && !document.hidden && !disconnected && Date.now() >= retryAt) refresh(); }, 60000);
 }
})();
