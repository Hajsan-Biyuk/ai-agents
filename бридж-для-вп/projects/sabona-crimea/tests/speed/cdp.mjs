// Открывает страницу в Chrome Claude (CDP 9222), ждёт и печатает фоновые запросы к серверу, состояние CF7/корзины и ошибки JS.
const [, , url, waitMs = '25000'] = process.argv;
const tab = await (await fetch('http://127.0.0.1:9222/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(tab.webSocketDebuggerUrl);
let id = 0;
const pending = new Map(), reqs = [], errs = [];
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
ws.onmessage = (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) { pending.get(m.id)(m.result || m.error); pending.delete(m.id); return; }
  if (m.method === 'Network.requestWillBeSent') reqs.push(m.params.request.method + ' ' + m.params.request.url);
  if (m.method === 'Runtime.exceptionThrown') errs.push(m.params.exceptionDetails.exception?.description?.split('\n')[0] || m.params.exceptionDetails.text);
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errs.push('console: ' + m.params.args.map((a) => a.value ?? a.description).join(' ').slice(0, 200));
};
await new Promise((r) => (ws.onopen = r));
await send('Network.enable'); await send('Runtime.enable'); await send('Page.enable');
// CDP_COOKIE="имя=значение" — поставить cookie на домен страницы перед открытием.
if (process.env.CDP_COOKIE) { const [n, v] = process.env.CDP_COOKIE.split('='); await send('Network.setCookie', { name: n, value: v, url }); }
else { await send('Network.clearBrowserCookies'); }
await send('Page.navigate', { url });
await new Promise((r) => setTimeout(r, +waitMs));
const ev = await send('Runtime.evaluate', { returnByValue: true, expression: `JSON.stringify({
  cf7js: document.querySelectorAll('.wpcf7.js').length, cf7nojs: document.querySelectorAll('.wpcf7.no-js').length,
  cached: window.wpcf7 && wpcf7.cached,
  schemas: window.wpcf7 && wpcf7.schemas ? [...wpcf7.schemas].map(([k, v]) => k + ':' + (v && v.rules ? v.rules.length : String(v))) : null,
  fetchCart: window.xoo_wsc_params && xoo_wsc_params.fetchCart, reviewsList: !!document.getElementById('reviewsList'),
  reviewsHtml: (document.getElementById('reviewsList')||{}).innerHTML ? document.getElementById('reviewsList').innerHTML.slice(0,80) : null })` });
console.log(JSON.stringify({ url, dyn: reqs.filter((u) => /admin-ajax|wc-ajax|wp-json/.test(u)), state: JSON.parse(ev.result.value), errs }, null, 1));
await fetch('http://127.0.0.1:9222/json/close/' + tab.id);
ws.close();
