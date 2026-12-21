// usage: node preview.mjs <url> <width> <outPrefix> [mobile] [live]
// Без live: на живой странице подставляет блок слайдера из site/app.css и разметку нового шаблона
// с картинками из /upload/pks-ny27/, листает слайды и снимает каждый + замеры кнопки.
// С live: только листает и снимает то, что на сайте.
import { readFileSync, writeFileSync } from "node:fs";

const [url, width, outPrefix, mobile, live] = process.argv.slice(2);
const css = readFileSync(new URL("../site/app.css", import.meta.url), "utf8").split("/* Слайдер главной (ИБ 4")[1];
const slides = [
  { d: "pks-ny27-A-vygoda-desktop-final.png", m: "pks-ny27-A-vygoda-mobile-final.png", t: "Узнать цены", h: "/catalog/" },
  { d: "pks-ny27-B-dostavka-desktop-final.png", m: "pks-ny27-B-dostavka-mobile-final.png", t: "Рассчитать доставку", h: "/delivery/" },
  { d: "pks-ny27-C-assortiment-desktop-final.png", m: "pks-ny27-C-assortiment-mobile-final.png", t: "Выбрать материалы", h: "/catalog/" },
];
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
const evalJs = async (expression) => (await send("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true })).result.result?.value;

await send("Runtime.enable");
await send("Page.enable");
const w = Number(width);
await send("Emulation.setDeviceMetricsOverride", { width: w, height: mobile ? 844 : 1000, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent: "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
await send("Page.navigate", { url });
await sleep(6000);
await evalJs(`void $('.billbord__main_slider').slick('slickPause')`);
if (!live) {
  await evalJs(`(() => {
  const S = ${JSON.stringify(slides)};
  const st = document.createElement('style'); st.textContent = ${JSON.stringify("/*" + css)}; document.head.appendChild(st);
  document.querySelectorAll('.billbord__main_slider .billbord__main').forEach((el) => {
    const i = ((+el.dataset.slickIndex % 3) + 3) % 3, s = S[i];
    el.setAttribute('style', "background-image: url('/upload/pks-ny27/" + s.d + "'); --bg-mob: url('/upload/pks-ny27/" + s.m + "');");
    el.classList.add('billbord__main--mob');
    const c = el.querySelector('.billbord-page__content'); c.removeAttribute('style');
    const a = c.querySelector('a'); a.textContent = s.t; a.setAttribute('href', s.h);
  });
})()`);
  await sleep(2500);
}
const report = [];
for (let i = 0; i < 3; i++) {
  await evalJs(`void $('.billbord__main_slider').slick('slickGoTo', ${i}, true)`);
  await sleep(1200);
  const info = await evalJs(`(() => {
    const r = (el) => { const b = el.getBoundingClientRect(); return [Math.round(b.x), Math.round(b.y + scrollY), Math.round(b.width), Math.round(b.height)]; };
    const s = document.querySelector('.billbord__main_slider .slick-current'), a = s.querySelector('.btn-main'), sr = r(s), ar = a ? r(a) : null;
    const cs = getComputedStyle(s), bs = a && getComputedStyle(a);
    return { slide: sr, btn: ar && { text: a.textContent.trim(), href: a.getAttribute('href'), x: ar[0] - sr[0], fromBottom: sr[1] + sr[3] - ar[1] - ar[3], w: ar[2], h: ar[3], bg: bs.backgroundColor, font: bs.fontSize, textW: (() => { const rg = document.createRange(); rg.selectNodeContents(a); return Math.round(rg.getBoundingClientRect().width); })() }, bgImg: cs.backgroundImage.split('/').pop().replace(/["')]/g, ''), bgSize: cs.backgroundSize };
  })()`);
  report.push(info);
  const s = info.slide;
  const shot = await send("Page.captureScreenshot", { format: "png", clip: { x: Math.max(0, s[0] - 10), y: Math.max(0, s[1] - 10), width: Math.min(w, s[2] + 20), height: s[3] + 20, scale: 1 } });
  writeFileSync(`${outPrefix}-${i}.png`, Buffer.from(shot.result.data, "base64"));
}
console.log(JSON.stringify({ width: w, report, errors }));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
