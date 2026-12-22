// usage: node preview.mjs <width> <outPrefix> [mobile] [live]
// Без live: на живой главной krasnikovwine.ru подменяет картинки трёх слайдов (конфеты, Ягермейстер, вино) новыми из ../img
// (data:), Оранжу ставит ссылку на Winter Edition, листает и снимает каждый + замеры кнопки. На сайте ничего не меняет.
// С live: находит эти слайды по ссылкам и снимает то, что на сайте.
import { readFileSync, writeFileSync } from "node:fs";

const [width, outPrefix, mobile, live] = process.argv.slice(2);
const JAG = "/catalog/idei_dlya_podarkov/alkogol/yagermayster_vinter_edishn_liker_desertnyy_0_7_l_21214/";
const data = (f) => "data:image/webp;base64," + readFileSync(new URL("../img/" + f, import.meta.url)).toString("base64");
// [ссылка слайда сейчас, ссылка после, картинка]
const SLIDES = [
  ["/catalog/bakaleya/konfety/", "/catalog/bakaleya/konfety/", "konfety-prazdnik.webp"],
  [live ? JAG : "/catalog/likery/", JAG, "jagermeister-winter.webp"],
  ["/catalog/vino/", "/catalog/vino/", "vino-k-prazdniku.webp"],
].map(([from, to, f]) => ({ from, to, img: live ? null : data(f) }));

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
await evalJs(`void ($('.age-check').remove(), $('.cookies-modal').hide(), $('.slider-billbord').slick('slickPause'))`);
const report = [];
for (const [n, s] of SLIDES.entries()) {
  // индекс оригинала (не клона slick) по ссылке кнопки
  const idx = await evalJs(`(() => {
    const S = ${JSON.stringify(s)};
    const all = $('.slider-billbord .slick-slide').filter((i, el) => $(el).find('.btn-main').attr('href') === S.from);
    if (S.img) all.each((i, el) => { $(el).find('img').attr({ 'data-lazy': S.img, src: S.img }); $(el).find('.btn-main').attr('href', S.to); });
    const o = all.filter(':not(.slick-cloned)');
    return o.length ? Number(o.attr('data-slick-index')) : -1;
  })()`);
  if (idx < 0) {
    report.push({ slide: s.to, error: "не найден" });
    continue;
  }
  await evalJs(`void $('.slider-billbord').slick('slickGoTo', ${idx}, true)`);
  await sleep(1800);
  const info = await evalJs(`(() => {
    const r = (el) => { const b = el.getBoundingClientRect(); return [Math.round(b.x), Math.round(b.y + scrollY), Math.round(b.width), Math.round(b.height)]; };
    const box = document.querySelector('.slider-billbord'), s = box.querySelector('.slick-current'), a = s.querySelector('.btn-main'), img = s.querySelector('img');
    const sr = r(s), ar = r(a);
    return { index: ${idx}, box: r(box), slide: sr, img: r(img), natural: [img.naturalWidth, img.naturalHeight], src: img.getAttribute('src').slice(0, 40),
      btn: { text: a.textContent.trim(), href: a.getAttribute('href'), x: ar[0] - sr[0], y: ar[1] - sr[1], fromBottom: sr[1] + sr[3] - ar[1] - ar[3], w: ar[2], h: ar[3] } };
  })()`);
  report.push(info);
  const b = info.box;
  const shot = await send("Page.captureScreenshot", {
    format: "png",
    clip: { x: Math.max(0, b[0] - 5), y: Math.max(0, b[1] - 5), width: Math.min(w, b[2] + 10), height: b[3] + 10, scale: 1 },
  });
  writeFileSync(`${outPrefix}-${n}.png`, Buffer.from(shot.result.data, "base64"));
}
console.log(JSON.stringify({ width: w, report, errors }, null, 1));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
