// usage: node shot-list.mjs <width> <out.png> [mobile] — раздел «Идеи для подарков», прокрутка к первой корзине, снимок.
import { writeFileSync } from "node:fs";

const [width, out, mobile] = process.argv.slice(2);
const t = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(t.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pend = new Map();
ws.addEventListener("message", (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pend.has(m.id)) {
    pend.get(m.id)(m);
    pend.delete(m.id);
  }
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pend.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (expression) => (await send("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true })).result.result?.value;

await send("Page.enable");
await send("Emulation.setDeviceMetricsOverride", { width: Number(width), height: mobile ? 844 : 1000, deviceScaleFactor: 1, mobile: !!mobile });
await send("Page.navigate", { url: "https://krasnikovwine.ru/catalog/idei_dlya_podarkov/?kwchk=" + Date.now() });
await sleep(7000);
await ev(`void ($('.age-check').remove(), $('.cookies-modal').hide())`);
const info = await ev(`(() => {
  const a = [...document.querySelectorAll('a[href*="korzina_podarochnaya"]')];
  const img = a.map((x) => x.closest('.product-item, [class*=card], [class*=item]')?.querySelector('img')).filter(Boolean);
  if (a[0]) window.scrollTo(0, a[0].getBoundingClientRect().top + scrollY - 200);
  return { links: new Set(a.map((x) => x.pathname)).size, imgs: img.map((i) => i.currentSrc || i.src).filter((s) => /236_236/.test(s)).length };
})()`);
await sleep(2500);
const loaded = await ev(
  `[...document.querySelectorAll('img')].filter((i) => /236_236/.test(i.currentSrc) && /71d|805|83b|94d|980|ebd/.test(i.currentSrc)).map((i) => i.complete && i.naturalWidth)`,
);
console.log(JSON.stringify({ ...info, loaded }));
const s = await send("Page.captureScreenshot", { format: "png" });
writeFileSync(out, Buffer.from(s.result.data, "base64"));
await fetch(`http://127.0.0.1:9222/json/close/${t.id}`);
ws.close();
