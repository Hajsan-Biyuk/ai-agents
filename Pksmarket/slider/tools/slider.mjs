// usage: node slider.mjs <url> <width> <out.png> [mobile]
// Слайдер главной через CDP (Chrome Claude, 127.0.0.1:9222): скриншот верха страницы + размеры слайда и кнопки.
import { writeFileSync } from "node:fs";

const [url, width, out, mobile] = process.argv.slice(2);
const target = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pending = new Map();
const errors = [];
ws.addEventListener("message", (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) {
    pending.get(m.id)(m);
    pending.delete(m.id);
  }
  if (m.method === "Runtime.exceptionThrown") errors.push("EXC " + m.params.exceptionDetails.exception?.description?.split("\n")[0]);
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pending.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

await send("Runtime.enable");
await send("Page.enable");
const w = Number(width);
const h = mobile ? 844 : 1000;
await send("Emulation.setDeviceMetricsOverride", { width: w, height: h, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent: "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
await send("Page.navigate", { url });
await sleep(6000);
const expr = `(() => {
  const r = (el) => { if (!el) return null; const b = el.getBoundingClientRect(); return [Math.round(b.x), Math.round(b.y + scrollY), Math.round(b.width), Math.round(b.height)]; };
  const slides = [...document.querySelectorAll('.billbord__main_slider .billbord__main:not(.slick-cloned)')];
  const cur = document.querySelector('.billbord__main_slider .slick-current') || slides[0];
  const btn = cur && cur.querySelector('.btn-main');
  const cs = cur && getComputedStyle(cur), bs = btn && getComputedStyle(btn);
  return {
    slider: r(document.querySelector('.billbord__main_slider')),
    slick: !!document.querySelector('.billbord__main_slider.slick-initialized'),
    slides: slides.map((s) => ({ id: s.id, bg: (s.style.backgroundImage || '').replace(/^url\\(["']?|["']?\\)$/g, ''), btn: s.querySelector('.btn-main')?.textContent.trim(), href: (s.querySelector('.btn-main') || s).getAttribute('href') })),
    cur: cur && { rect: r(cur), bgSize: cs.backgroundSize, bgPos: cs.backgroundPosition, radius: cs.borderRadius, padding: cs.padding },
    btn: btn && { rect: r(btn), bg: bs.backgroundColor, color: bs.color, radius: bs.borderRadius, font: bs.fontSize + ' ' + bs.fontWeight + ' ' + bs.fontFamily.split(',')[0], tt: bs.textTransform, ls: bs.letterSpacing, pad: bs.padding },
  };
})()`;
const { result } = await send("Runtime.evaluate", { expression: expr, returnByValue: true });
const info = result.result.value;
const bottom = info.slider ? info.slider[1] + info.slider[3] + 30 : h;
await send("Emulation.setDeviceMetricsOverride", { width: w, height: Math.max(h, bottom), deviceScaleFactor: 1, mobile: !!mobile });
await sleep(1500);
const shot = await send("Page.captureScreenshot", { format: "png", clip: { x: 0, y: 0, width: w, height: bottom, scale: 1 } });
writeFileSync(out, Buffer.from(shot.result.data, "base64"));
console.log(JSON.stringify({ ...info, errors }, null, 1));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
