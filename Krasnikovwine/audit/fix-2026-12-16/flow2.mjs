// Сценарий в headless Chrome: окно 18+ (без cookie), «Забронировать» в карточке, ошибки консоли
import { spawn } from 'node:child_process';
const url = process.argv[2];
const port = 9800 + Math.floor(Math.random() * 100);
const chrome = spawn('/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new', '--disable-gpu', `--remote-debugging-port=${port}`, `--user-data-dir=/tmp/kw/cdp/flow${port}`, 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ws;
for (let i = 0; i < 50 && !ws; i++) { await sleep(200); try { const t = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json(); const p = t.find((x) => x.type === 'page'); if (p) ws = new WebSocket(p.webSocketDebuggerUrl); } catch {} }
await new Promise((r) => ws.addEventListener('open', r));
let id = 0; const pend = new Map(); const errors = [];
ws.addEventListener('message', (m) => { const d = JSON.parse(m.data);
  if (d.id && pend.has(d.id)) { pend.get(d.id)(d.result); pend.delete(d.id); }
  if (d.method === 'Runtime.exceptionThrown') errors.push('exc: ' + (d.params.exceptionDetails.exception?.description || d.params.exceptionDetails.text).slice(0, 200));
  if (d.method === 'Runtime.consoleAPICalled' && d.params.type === 'error') errors.push('console: ' + d.params.args.map((a) => a.value ?? a.description).join(' ').slice(0, 200));
  if (d.method === 'Log.entryAdded' && d.params.entry.level === 'error' && !/mc\.yandex/.test(d.params.entry.url || '')) errors.push('log: ' + d.params.entry.text.slice(0, 160) + ' ' + (d.params.entry.url || '').slice(0, 100));
});
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pend.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async (e) => (await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true })).result?.value;
await send('Runtime.enable'); await send('Log.enable'); await send('Page.enable');
await send('Page.navigate', { url }); await sleep(8000);
console.log('окно 18+ видно:', await ev('getComputedStyle(document.querySelector(".age-check")).display'));
await ev('document.querySelector(".age-check .btn-main").click()'); await sleep(1500);
console.log('после клика 18+:', await ev('getComputedStyle(document.querySelector(".age-check")).display'), '| cookie:', await ev('document.cookie.indexOf("age-check")>-1'));
const b = 'document.querySelector(".bx-catalog-element .btn-add-cart[data-pid]")';
console.log('кнопка:', await ev(`${b} && ${b}.textContent.trim()`), '| pid', await ev(`${b} && ${b}.getAttribute("data-pid")`));
await ev(`${b} && ${b}.click()`); await sleep(4000);
console.log('после клика:', await ev(`${b} && ${b}.textContent.trim()`));
const r = await ev('fetch("/personal/cart/",{credentials:"include"}).then(r=>r.text()).then(t=>(t.match(/data-entity="basket-item"|basket-item-block-info/g)||[]).length)');
console.log('позиций в корзине (по разметке):', r);
await send('Page.navigate', { url: 'https://krasnikovwine.ru/personal/order/make/' }); await sleep(9000);
console.log('оформление: OrderAjaxComponent', await ev('typeof (window.BX && BX.Sale && BX.Sale.OrderAjaxComponent)'), '| форма', await ev('!!document.querySelector("#bx-soa-order-form, #bx-soa-order")'), '| блоков', await ev('document.querySelectorAll(".bx-soa-section").length'), '| телефон', await ev('!!document.querySelector("input[name*=PHONE], input.input-phone, input[type=tel]")'), '| кнопка', await ev('(document.querySelector(".btn-order-save, #bx-soa-orderSave a, [data-save-button]")||{}).textContent'));
const shot = await send('Page.captureScreenshot', { format: 'jpeg', quality: 60 }); (await import('node:fs')).writeFileSync('/tmp/kw/cdp/order_filled.jpg', Buffer.from(shot.data, 'base64'));
console.log('ошибок:', errors.length); errors.slice(0, 10).forEach((e) => console.log('  ', e));
ws.close(); chrome.kill();
