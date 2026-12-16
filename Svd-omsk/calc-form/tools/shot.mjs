// Снимок блока по селектору + размеры элементов для сверки с Figma. Chrome CDP 9222.
// node shot.mjs out.png URL width [selector] [js-перед-снимком]
const [out, url, w = "1920", sel = ".svd-calc", pre = ""] = process.argv.slice(2);
import { writeFileSync } from "node:fs";
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const tab = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(tab.webSocketDebuggerUrl);
let id = 0;
const pending = new Map(), errors = [];
ws.onmessage = (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); }
  else if (m.method === "Runtime.exceptionThrown") errors.push("JS " + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text).split("\n")[0]);
};
await new Promise((r) => (ws.onopen = r));
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async (expression) => (await send("Runtime.evaluate", { returnByValue: true, awaitPromise: true, expression })).result.result?.value;
await send("Page.enable"); await send("Runtime.enable");
const width = +w, mobile = width < 768;
await send("Emulation.setDeviceMetricsOverride", { width, height: mobile ? 812 : 1080, deviceScaleFactor: 1, mobile });
await send("Page.navigate", { url });
for (let i = 0; i < 40 && (await ev("document.readyState")) !== "complete"; i++) await sleep(500);
await sleep(1500);
await ev(`document.querySelector(${JSON.stringify(sel)})?.scrollIntoView({block:'center'})`);
await sleep(700);
if (pre) { console.log("pre:", await ev(pre)); await sleep(2500); }
const info = await ev(`(() => {
  const root = document.querySelector(${JSON.stringify(sel)}); if (!root) return null;
  const r0 = root.getBoundingClientRect();
  const pick = (q) => [...root.querySelectorAll(q)].map(el => { const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
    return q + ' x' + Math.round(r.left - r0.left) + ' y' + Math.round(r.top - r0.top) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height) + ' ' + cs.fontSize + '/' + cs.fontWeight + ' ' + cs.fontFamily.split(',')[0]; });
  return { block: Math.round(r0.width) + 'x' + Math.round(r0.height), overflowX: document.documentElement.scrollWidth > innerWidth,
    items: ['.svd-calc__label','.svd-calc__title','.svd-calc__desc','.svd-calc__input','.svd-calc__file','.svd-calc__submit','.svd-calc__agree','.svd-calc__agree input','.svd-calc__status'].flatMap(pick),
    form: root.querySelector('form')?.className };
})()`);
console.log(JSON.stringify(info, null, 1));
const box = await ev(`(() => { const r = document.querySelector(${JSON.stringify(sel)}).getBoundingClientRect(); return {x: r.left + scrollX, y: r.top + scrollY, width: r.width, height: r.height}; })()`);
const shot = await send("Page.captureScreenshot", { format: "png", captureBeyondViewport: true, clip: { ...box, scale: 1 } });
writeFileSync(out, Buffer.from(shot.result.data, "base64"));
if (errors.length) console.log("errors:", errors);
await fetch(`http://127.0.0.1:9222/json/close/${tab.id}`);
process.exit(0);
