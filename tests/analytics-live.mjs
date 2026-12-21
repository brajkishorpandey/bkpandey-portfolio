import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import vm from 'node:vm';

class Element {
 constructor(tag = 'div') { this.tag = tag; this.children = []; this.textContent = ''; this.style = {}; this.listeners = {}; this.classes = new Set(); this.classList = {add: c => this.classes.add(c), remove: c => this.classes.delete(c)}; }
 append(...items) { this.children.push(...items); }
 prepend(...items) { this.children.unshift(...items); }
 replaceChildren(...items) { this.children = items; }
 setAttribute(name, value) { this[name] = value; }
 addEventListener(name, fn) { this.listeners[name] = fn; }
 get childNodes() { return this.children; }
}
const text = node => String(node.textContent || '') + ' ' + node.children.map(text).join(' ');
const code = await readFile(new URL('../dist/assets/js/analytics-live.js', import.meta.url), 'utf8');
const settle = async () => { for (let i = 0; i < 3; i++) await new Promise(setImmediate); };
async function environment(responses) {
 const panel = new Element(), status = new Element(), output = new Element(), button = new Element('button'), auto = new Element('input');
 auto.checked = true; panel.dataset = {provider: 'realtime', reportUrl: '/admin?analytics=1&data=realtime'};
 const controls = {'[data-status]': status, '[data-output]': output, '[data-refresh]': button, '[data-auto]': auto};
 panel.querySelector = selector => controls[selector];
 const document = {hidden: false, createElement: tag => new Element(tag), querySelectorAll: () => [panel]};
 const calls = []; let tick;
 const context = vm.createContext({document, AbortController, setTimeout, clearTimeout,
  setInterval: fn => { tick = fn; }, fetch: async (url, options) => {
   calls.push({url, options}); const data = responses.shift();
   if (!data) throw new Error('No fixture response');
   return {ok: data.status === undefined || data.status === 200, status: data.status ?? 200, json: async () => data.body};
  }});
 vm.runInContext(code, context); await settle();
 return {panel, status, output, button, auto, document, calls, tick: () => tick()};
}
const disconnected = await environment([{body: {state: 'disconnected', message: 'Reporting credential is missing.'}}]);
assert.equal(disconnected.output.childNodes.length, 0, 'Missing connection must not show a zero-traffic dashboard');
assert.match(disconnected.status.textContent, /credential is missing/);
disconnected.tick(); await settle(); assert.equal(disconnected.calls.length, 1, 'Do not keep querying an unconfigured provider');
const report = {metrics: {activeUsers: 3, screenPageViews: 17, eventCount: 25}, countries: [{name: '<img src=x onerror=alert(1)>', value: 3}],
 scope: 'Entire property', has_rows: true, fetched_at: '2026-12-21 12:00:00'};
const success = await environment([{body: {state: 'ok', report}}, {status: 502, body: {state: 'error', message: 'Provider unavailable.'}}]);
assert.match(text(success.output), /Active users · 30 min/);
assert.match(text(success.output), /<img src=x onerror=alert\(1\)>/, 'Provider labels remain literal text');
assert.match(text(success.output), /2026-12-21 12:00:00/);
assert.equal(success.calls[0].options.credentials, 'same-origin');
assert.equal(success.calls[0].options.cache, 'no-store');
assert.equal(success.calls[0].url, '/admin?analytics=1&data=realtime', 'The browser calls only the owner endpoint');
success.document.hidden = true; success.tick(); await settle(); assert.equal(success.calls.length, 1, 'Pause polling while hidden');
success.document.hidden = false; success.button.listeners.click(); await settle();
assert.match(success.status.textContent, /Showing the earlier report/, 'A failed update must mark retained results as stale');
assert.ok(success.panel.classes.has('analytics-stale'));
assert.match(text(success.output), /2026-12-21 12:00:00/);
const denied = await environment([{status: 401, body: {}}]);
assert.match(denied.status.textContent, /session expired/);
assert.equal(denied.output.childNodes.length, 0, 'No totals before authentication');
console.log('Live analytics UI connection, authentication, stale-data and polling checks passed.');
