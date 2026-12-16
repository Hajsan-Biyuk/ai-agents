// Сверка с макетом: сверху кусок рендера Figma, снизу тот же блок сайта, одной картинкой.
// node compare.mjs URL figma.png outDir '[{"name":"hero","sel":".rc-hero","fy":0,"fh":999}]' [width]
// sel — блок сайта (берётся по высоте элемента), fy/fh — кусок макета по вертикали. Нужен Chrome с CDP на 9222.
import { writeFileSync, mkdirSync } from "node:fs";
import { resolve } from "node:path";

const [url, figma, outDir, specJson, width = "1920"] = process.argv.slice(2);
const W = +width;
const H = 1080;
const spec = JSON.parse(specJson);
mkdirSync(outDir, { recursive: true });

const tab = await (
  await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })
).json();
const ws = new WebSocket(tab.webSocketDebuggerUrl);
let id = 0;
const pending = new Map();
ws.onmessage = (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) {
    pending.get(m.id)(m);
    pending.delete(m.id);
  }
};
await new Promise((r) => (ws.onopen = r));
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pending.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (expression) =>
  (
    await send("Runtime.evaluate", {
      returnByValue: true,
      awaitPromise: true,
      expression,
    })
  ).result.result.value;

await send("Page.enable");
await send("Runtime.enable");
await send("Emulation.setDeviceMetricsOverride", {
  width: W,
  height: H,
  deviceScaleFactor: 1,
  mobile: false,
});
await send("Page.navigate", { url });
await sleep(6000);
await ev(
  `(() => { const b = [...document.querySelectorAll('button,a,span,div')].find(el => el.children.length === 0 && el.textContent.trim() === 'Принимаю'); if (b) b.click(); })()`,
);
// прогрузить ленивые картинки
await ev(
  `(async () => { for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight * 0.7) { scrollTo(0, y); await new Promise(r => setTimeout(r, 200)); } scrollTo(0, 0); })()`,
);
await sleep(1500);

for (const s of spec) {
  const r = JSON.parse(
    await ev(
      `(() => { const e = document.querySelector(${JSON.stringify(s.sel)}); if (!e) return 'null'; const r = e.getBoundingClientRect(); return JSON.stringify({ y: Math.round(r.top + scrollY), h: Math.round(r.height) }); })()`,
    ),
  );
  if (!r) {
    console.log(s.name, "нет блока", s.sel);
    continue;
  }
  // шапка и плавающие элементы мешают, кроме первого экрана
  await ev(
    `(() => { let st = document.getElementById('qa-hide'); if (!st) { st = document.createElement('style'); st.id = 'qa-hide'; document.head.appendChild(st); } st.textContent = ${s.keepHeader ? "''" : `'.rc-header, .rc-side, .grecaptcha-badge, .scroll-to-top, #scrollToTop { visibility: hidden !important; }'`}; })()`,
  );
  const parts = [];
  for (let y = r.y; y < r.y + r.h; y += H) {
    await ev(`scrollTo(0, ${y})`);
    await sleep(500);
    const h = Math.min(H, r.y + r.h - y);
    const shot = await send("Page.captureScreenshot", {
      format: "png",
      clip: { x: 0, y, width: W, height: h, scale: 1 },
    });
    const f = resolve(outDir, `${s.name}-site-${parts.length}.png`);
    writeFileSync(f, Buffer.from(shot.result.data, "base64"));
    parts.push({ f, h });
  }
  const fh = s.fh ?? r.h;
  const html = `<!doctype html><body style="margin:0;background:#f0f;width:${W}px;font:bold 28px sans-serif">
<div style="background:#000;color:#ff0;padding:6px">МАКЕТ ${s.name} (${s.fy}…${s.fy + fh})</div>
<div style="width:${W}px;height:${fh}px;overflow:hidden"><img src="file://${resolve(figma)}" style="display:block;margin-top:-${s.fy}px;width:${W}px"></div>
<div style="background:#000;color:#0ff;padding:6px">САЙТ ${s.name} (${r.h}px)</div>
${parts.map((p) => `<img src="file://${p.f}" style="display:block">`).join("")}</body>`;
  const hf = resolve(outDir, `${s.name}.html`);
  writeFileSync(hf, html);
  await send("Page.navigate", { url: "file://" + hf });
  await sleep(1200);
  const total = await ev("document.body.scrollHeight");
  await send("Emulation.setDeviceMetricsOverride", {
    width: W,
    height: Math.min(total, 8000),
    deviceScaleFactor: 1,
    mobile: false,
  });
  await sleep(400);
  const out = await send("Page.captureScreenshot", {
    format: "png",
    clip: { x: 0, y: 0, width: W, height: total, scale: 0.5 },
    captureBeyondViewport: true,
  });
  writeFileSync(
    resolve(outDir, `${s.name}.png`),
    Buffer.from(out.result.data, "base64"),
  );
  console.log(s.name, "макет", fh, "сайт", r.h);
  await send("Emulation.setDeviceMetricsOverride", {
    width: W,
    height: H,
    deviceScaleFactor: 1,
    mobile: false,
  });
  await send("Page.navigate", { url });
  await sleep(5000);
  await ev(
    `(async () => { for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight * 0.7) { scrollTo(0, y); await new Promise(r => setTimeout(r, 150)); } scrollTo(0, 0); })()`,
  );
  await sleep(800);
}
await fetch("http://127.0.0.1:9222/json/close/" + tab.id);
process.exit(0);
