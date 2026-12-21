// usage: node preview.mjs <width> <outPrefix> [mobile] [live]
// Без live: на живой главной krasnikovwine.ru добавляет в слайдер три новых слайда (картинки из ../img как data:)
// с кнопкой как в новом template.php, листает и снимает каждый + замеры кнопки. На сайте ничего не меняет.
// С live: только листает первые три слайда и снимает то, что на сайте.
import { readFileSync, writeFileSync } from "node:fs";

const [width, outPrefix, mobile, live] = process.argv.slice(2);
const imgs = ["1-gift-basket.jpg", "2-emerald-basket.jpg", "3-decorated-bottles.jpg"].map(
  (f) => "data:image/jpeg;base64," + readFileSync(new URL("../img/" + f, import.meta.url)).toString("base64"),
);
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
const evalJs = async (expression) =>
  (await send("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true })).result.result?.value;

await send("Runtime.enable");
await send("Page.enable");
const w = Number(width);
await send("Emulation.setDeviceMetricsOverride", { width: w, height: mobile ? 844 : 1000, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent:
      "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
await send("Page.navigate", { url: "https://krasnikovwine.ru/?nocache=" + Date.now() });
await sleep(7000);
await evalJs(
  `void ($('.age-check').remove(), $('body').children().filter((i, el) => getComputedStyle(el).position === 'fixed' && el.offsetWidth >= innerWidth && el.offsetHeight >= innerHeight).each((i, el) => console.log(el.className)).hide(), $('.cookies-modal').hide(), $('.slider-billbord').slick('slickPause'))`,
);
if (!live) {
  const css =
    "/*" +
    readFileSync(new URL("../../bitrix/templates/eshop_bootstrap_v4/css/add_style.css", import.meta.url), "utf8").split(
      "/* Sheer 21.12.2026",
    )[1];
  await evalJs(`(() => {
    const st = document.createElement('style'); st.textContent = ${JSON.stringify(css)}; document.head.appendChild(st);
    const I = ${JSON.stringify(imgs)}, N = ['Подарки со вкусом', 'Праздник в каждой детали', 'Особенный подарок'];
    for (let i = 2; i >= 0; i--)
      $('.slider-billbord').slick('slickAdd', '<li><div class="slider-billbord__item"><img data-lazy="' + I[i] + '" /><a href="#modal-gift" class="btn-main fancybox" service="' + N[i] + '">Собрать подарочный набор</a></div></li>', 0, true);
  })()`);
  await sleep(1500);
}
const report = [];
for (let i = 0; i < 3; i++) {
  await evalJs(`void $('.slider-billbord').slick('slickGoTo', ${i}, true)`);
  await sleep(1500);
  const info = await evalJs(`(() => {
    const r = (el) => { const b = el.getBoundingClientRect(); return [Math.round(b.x), Math.round(b.y + scrollY), Math.round(b.width), Math.round(b.height)]; };
    const box = document.querySelector('.slider-billbord'), s = box.querySelector('.slick-current'), a = s.querySelector('.btn-main'), img = s.querySelector('img');
    const br = r(box), sr = r(s), ar = r(a), ir = r(img);
    return { box: br, slide: sr, img: ir, natural: [img.naturalWidth, img.naturalHeight], btn: { text: a.textContent.trim(), href: a.getAttribute('href'), cls: a.className, x: ar[0] - sr[0], y: ar[1] - sr[1], fromBottom: sr[1] + sr[3] - ar[1] - ar[3], w: ar[2], h: ar[3] } };
  })()`);
  report.push(info);
  const b = info.box;
  const shot = await send("Page.captureScreenshot", {
    format: "png",
    clip: { x: Math.max(0, b[0] - 5), y: Math.max(0, b[1] - 5), width: Math.min(w, b[2] + 10), height: b[3] + 10, scale: 1 },
  });
  writeFileSync(`${outPrefix}-${i}.png`, Buffer.from(shot.result.data, "base64"));
}
console.log(JSON.stringify({ width: w, report, errors }, null, 1));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
