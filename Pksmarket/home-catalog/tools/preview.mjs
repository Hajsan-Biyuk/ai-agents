// usage: node preview.mjs <origin> <width> <out.png> [mobile] [live]
// Без live: на живой главной меняет пустой .grid-categories + «смотреть все» на заголовок и плитки,
// взятые с /catalog/ того же домена (их рисует тот же шаблон, что будет на главной), и включает slick как common.js.
// С live: снимает то, что на сайте.
import { writeFileSync } from "node:fs";

const [origin, width, out, mobile, live] = process.argv.slice(2);
const city = { pksmarket: "Краснодаре", simferopol: "Симферополе", mariupol: "Мариуполе" }[new URL(origin).hostname.split(".")[0]];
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
await send("Page.navigate", { url: origin + "/" });
await sleep(6000);
await evalJs(`void $('.billbord__main_slider').slick('slickPause')`);
if (!live) {
  const r = await evalJs(`(async () => {
    const html = await (await fetch('/catalog/')).text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const sl = doc.querySelector('.page-catalog .slider-categories');
    if (!sl) return 'no slider on /catalog/';
    const grid = document.querySelector('.billbord .grid-categories'), link = document.querySelector('.billbord .bottom-link');
    const box = document.createElement('div');
    box.innerHTML = '<div class="head-section"><h2 class="title-section">Каталог стройматериалов в ${city}</h2> <a href="/catalog/" class="link-page"> <span class="link-page__text">смотреть все</span> <span class="link-page__arrow"><img alt="" src="/local/templates/pks/img/arrow.svg"></span> </a></div>' + sl.outerHTML;
    grid.replaceWith(...box.childNodes); link.remove();
    $('.billbord > .container > .slider-categories').slick({ arrows: true, dots: false, infinite: true, touchThreshold: 1000, slidesToShow: 6, slidesToScroll: 1,
      prevArrow: '<div class="slick-prev slick-arrow"><i class="far fa-chevron-left"></i><div/>',
      nextArrow: '<div class="slick-next slick-arrow"><i class="far fa-chevron-right"></i><div/>',
      responsive: [{ breakpoint: 1200, settings: { slidesToShow: 5 } }, { breakpoint: 992, settings: { slidesToShow: 4 } }, { breakpoint: 768, settings: { slidesToShow: 1, arrows: false, variableWidth: true } }] });
    return 'ok ' + sl.children.length;
  })()`);
  if (!String(r).startsWith("ok")) throw new Error(r);
  await sleep(2000);
}
// для снимка: убрать плавающие окна (cookie, чат Б24, reCAPTCHA), шапку не трогать
await evalJs(`document.querySelectorAll('body *').forEach((el) => { const p = getComputedStyle(el).position; if ((p === 'fixed' || p === 'sticky') && !el.closest('header')) el.style.display = 'none'; })`);
const info = await evalJs(`(() => {
  const r = (el) => { if (!el) return null; const b = el.getBoundingClientRect(); return [Math.round(b.x), Math.round(b.y + scrollY), Math.round(b.width), Math.round(b.height)]; };
  const sl = document.querySelector('.billbord__main_slider'), adv = document.querySelector('.advantages');
  const tiles = [...document.querySelectorAll('.billbord .slider-categories .slick-slide:not(.slick-cloned) .item-subcategory')].map((a) => [a.querySelector('.item-subcategory__title').textContent.trim(), a.querySelector('.item-subcategory__count').textContent.trim(), a.getAttribute('href')]);
  const h = document.querySelector('.billbord .head-section .title-section');
  return { slider: r(sl), adv: r(adv), h2: h && h.textContent.trim(), h2box: r(h), tiles, gridLeft: !!document.querySelector('.billbord .grid-categories'), bottomLink: !!document.querySelector('.billbord .bottom-link'), h1: document.querySelectorAll('h1').length };
})()`);
const top = info.slider[1] + info.slider[3] - 60;
const shot = await send("Page.captureScreenshot", { format: "png", captureBeyondViewport: true, clip: { x: 0, y: top, width: w, height: Math.min(info.adv[1] + 140 - top, 1400), scale: 1 } });
writeFileSync(out, Buffer.from(shot.result.data, "base64"));
console.log(JSON.stringify({ width: w, ...info, errors }));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
