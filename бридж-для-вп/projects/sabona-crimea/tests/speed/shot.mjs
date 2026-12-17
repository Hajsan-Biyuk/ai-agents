// Скриншот блока «Ранее смотрели»: node shot.mjs <url> <out.png> [with]
const [, , url, out, mode] = process.argv;
import { writeFileSync } from 'node:fs';
const tab = await (await fetch('http://127.0.0.1:9222/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(tab.webSocketDebuggerUrl); let id = 0; const p = new Map();
const send = (m, a = {}) => new Promise((r) => { const i = ++id; p.set(i, r); ws.send(JSON.stringify({ id: i, method: m, params: a })); });
ws.onmessage = (e) => { const m = JSON.parse(e.data); if (m.id && p.has(m.id)) { p.get(m.id)(m.result); p.delete(m.id); } };
await new Promise((r) => (ws.onopen = r)); await send('Page.enable'); await send('Network.enable'); await send('Network.clearBrowserCookies');
await send('Emulation.setDeviceMetricsOverride', { width: 1400, height: 900, deviceScaleFactor: 1, mobile: false });
if (mode === 'with') {
  const fav = encodeURIComponent(JSON.stringify([{ site_id: 1, posts: [22012, 21969], groups: [] }]));
  await send('Network.setCookie', { name: 'simplefavorites', value: fav, url, path: '/' });
  await send('Network.setCookie', { name: 'woocommerce_recently_viewed', value: '21969%7C23253%7C22012%7C24694', url, path: '/' });
}
await send('Page.navigate', { url }); await new Promise((r) => setTimeout(r, 12000));
const r = await send('Runtime.evaluate', { returnByValue: true, expression: "(function(){var e=document.querySelector('.viewed-products');e.scrollIntoView();var b=e.getBoundingClientRect();return JSON.stringify({x:b.x,y:b.y+window.scrollY,w:b.width,h:b.height});})()" });
const b = JSON.parse(r.result.value);
const s = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: b.x, y: b.y, width: b.w, height: b.h, scale: 1 } });
writeFileSync(out, Buffer.from(s.data, 'base64')); console.log(out, b);
await send('Network.clearBrowserCookies'); await fetch('http://127.0.0.1:9222/json/close/' + tab.id); ws.close();
