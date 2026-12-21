import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';

const code = await readFile(new URL('../dist/assets/js/analytics.js', import.meta.url));
const {setupAnalytics} = await import('data:text/javascript;base64,' + code.toString('base64'));
class Element {
 children = [];
 handlers = {};
 append(...children) { this.children.push(...children); }
 addEventListener(name, handler) { this.handlers[name] = handler; }
 setAttribute() {}
 focus() {}
 querySelector() { return this.children.find(child => child.type === 'button'); }
}
const footer = new Element();
const events = {};
globalThis.document = {
 head: new Element(), body: new Element(), createElement: () => new Element(),
 querySelector: () => footer, referrer: 'https://www.linkedin.com/path?private=1',
 addEventListener: (name, handler) => { events[name] = handler; },
};
globalThis.window = {};
globalThis.location = {pathname: '/admin', origin: 'https://bkpandey.com', search: ''};
const preferences = new Map();
globalThis.localStorage = {getItem: key => preferences.get(key), setItem: (key, value) => preferences.set(key, value)};

setupAnalytics('G-PORTFOLIO');
assert.equal(document.body.children.length, 0, 'Admin pages must never load tracking');
location.pathname = '/work/nairagram.html';
location.search = '?email=private%40example.org&utm_source=linkedin';
setupAnalytics('G-PORTFOLIO');
const [panel] = document.body.children;
assert.equal(document.head.children.length, 0, 'No tag before an opt-in');
panel.children[2].handlers.click();
assert.equal(document.head.children.length, 0, 'Declining keeps the tag blocked');
assert.equal(preferences.get('bp-analytics:G-PORTFOLIO'), 'deny');
footer.children[0].handlers.click();
panel.children[1].handlers.click();
assert.equal(document.head.children.length, 1, 'Allowing analytics loads one tag');
const config = window.dataLayer.find(command => command[0] === 'config')[2];
assert.equal(config.page_referrer, 'https://www.linkedin.com');
assert.equal(config.page_location, 'https://bkpandey.com/work/nairagram.html?utm_source=linkedin&utm_medium=referral&utm_campaign=portfolio_profile');
assert.equal(config.allow_google_signals, false);
events['bp:lead-sent']();
const lead = window.dataLayer.find(command => command[0] === 'event' && command[1] === 'generate_lead');
assert.deepEqual(lead[2], {form_name: 'portfolio_contact'}, 'Lead event contains no form values or contact details');
for (const [path, source, medium, campaign] of [
 ['/fintech-development-canada.html', 'google', 'cpc', 'fintech_canada_search'],
 ['/fintech-development-africa.html', 'linkedin', 'organic_social', 'regional_fintech_africa'],
 ['/international-fintech-development.html', 'linkedin', 'organic_social', 'regional_fintech_canada'],
 ['/notes/payment-orchestration.html', 'bing', 'cpc', 'fintech_africa_search'],
]) {
 document.head.children = []; document.body.children = []; window.dataLayer = [];
 location.pathname = path;
 location.search = `?email=secret%40example.com&utm_source=${source}&utm_medium=${medium}&utm_campaign=${campaign}&gclid=private`;
 setupAnalytics('G-PORTFOLIO');
 const next = window.dataLayer.find(command => command[0] === 'config')[2];
 assert.equal(next.page_location, `https://bkpandey.com${path}?utm_source=${source}&utm_medium=${medium}&utm_campaign=${campaign}`);
}
document.head.children = []; document.body.children = [];
location.pathname = '/fintech-development-canada.html/extra';
setupAnalytics('G-PORTFOLIO');
assert.equal(document.body.children.length, 0, 'Route matching is exact');
console.log('Google Analytics consent and attribution checks passed.');
