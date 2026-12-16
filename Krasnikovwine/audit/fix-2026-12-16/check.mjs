// Проверка страницы в headless Chrome через CDP: ошибки консоли, загрузка reCAPTCHA по фокусу формы (без отправки)
// node check.mjs <url> [mobile]
import { spawn } from 'node:child_process';
const url = process.argv[2], mobile = process.argv[3] === 'mobile';
const port = 9300 + Math.floor(Math.random() * 500);
const chrome = spawn('/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new', '--disable-gpu', `--remote-debugging-port=${port}`, `--user-data-dir=/tmp/kw/cdp/prof${port}`, 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ws;
for (let i = 0; i < 50 && !ws; i++) {
  await sleep(200);
  try { const t = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json(); const p = t.find((x) => x.type === 'page'); if (p) ws = new WebSocket(p.webSocketDebuggerUrl); } catch {}
}
await new Promise((r) => ws.addEventListener('open', r));
let id = 0; const pend = new Map(); const errors = []; const reqs = [];
ws.addEventListener('message', (m) => {
  const d = JSON.parse(m.data);
  if (d.id && pend.has(d.id)) { pend.get(d.id)(d.result); pend.delete(d.id); }
  if (d.method === 'Runtime.exceptionThrown') errors.push('exc: ' + (d.params.exceptionDetails.exception?.description || d.params.exceptionDetails.text).slice(0, 200));
  if (d.method === 'Runtime.consoleAPICalled' && d.params.type === 'error') errors.push('console: ' + d.params.args.map((a) => a.value ?? a.description).join(' ').slice(0, 200));
  if (d.method === 'Log.entryAdded' && d.params.entry.level === 'error') errors.push('log: ' + d.params.entry.text.slice(0, 160) + ' ' + (d.params.entry.url || '').slice(0, 100));
  if (d.method === 'Network.requestWillBeSent') reqs.push(d.params.request.url);
});
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pend.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
await send('Runtime.enable'); await send('Log.enable'); await send('Network.enable'); await send('Page.enable'); await send('Emulation.setFocusEmulationEnabled', { enabled: true });
if (mobile) await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 2, mobile: true });
await send('Network.setCookie', { name: 'age-check', value: '1', domain: 'krasnikovwine.ru', path: '/' });
await send('Page.navigate', { url });
await sleep(9000);
const ev = async (e) => (await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true })).result?.value;
const has = (s) => reqs.filter((u) => u.includes(s)).length;
console.log('до фокуса: recaptcha', has('recaptcha/api.js'), '| pull', has('pull.client'), '| core.js', has('core/core.js'), '| core.min', has('core.min.js'), '| всего запросов', reqs.length);
console.log('jQuery', await ev('typeof jQuery'), '| BX', await ev('typeof BX'), '| slick', await ev('typeof jQuery.fn.slick'), '| js-form', await ev('document.querySelectorAll(".js-form").length'));
console.log('картинки загружены (complete/всего):', await ev('[...document.images].filter(i=>i.complete&&i.naturalWidth).length + "/" + document.images.length'));
console.log('фокус на:', await ev('(function(){var i=[...document.querySelectorAll(".js-form input:not([type=hidden])")].find(function(x){return x.offsetParent!==null}); if(i){i.scrollIntoView();i.focus();} return i ? i.name : null})()'), '| active:', await ev('document.activeElement && document.activeElement.name'));
await sleep(5000);
console.log('после фокуса: recaptcha', has('recaptcha/api.js'), '| grecaptcha', await ev('typeof grecaptcha'));
const tok = await ev(`new Promise(function(r){ if(!window.grecaptcha) return r('нет grecaptcha'); grecaptcha.ready(function(){ grecaptcha.execute('6LcBQxsuAAAAAP8yimp0iwDIosJsBHDBzvN1NW9q',{action:'form'}).then(function(t){r('токен ' + t.length + ' симв.')}, function(e){r('ошибка '+e)}) }); setTimeout(function(){r('таймаут')}, 8000); })`);
console.log('execute:', tok);
const shot = await send('Page.captureScreenshot', { format: 'jpeg', quality: 60 }); (await import('node:fs')).writeFileSync(process.argv[4] || '/tmp/kw/cdp/shot.jpg', Buffer.from(shot.data, 'base64'));
console.log('ошибок:', errors.length); errors.slice(0, 10).forEach((e) => console.log('  ', e));
ws.close(); chrome.kill();
