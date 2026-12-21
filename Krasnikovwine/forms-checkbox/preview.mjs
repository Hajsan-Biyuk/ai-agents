// usage: node preview.mjs <width> <outDir> [mobile] [inject]
// Снимки всех форм с галочками на боевом сайте. С inject — до заливки подставляет checkbox-left.css в страницу.
import { mkdirSync, readFileSync, writeFileSync } from "node:fs";

const [width, outDir, mobile, inject] = process.argv.slice(2);
const css = inject ? readFileSync(new URL("./checkbox-left.css", import.meta.url), "utf8") : "";
// страница → формы: селектор формы, #окно (открыть через fancybox) или page — первая форма страницы вне окон
const PAGES = {
  "/": [".fv-main-form", "#modal-consult", "#modal-gift", "#modal-subscribe", "#modal-order-later", "#modal-check-phone"],
  "/about/": [".form-block_big"],
  "/reviews/": ["page"],
  "/about/discount/": ["page"],
};
mkdirSync(outDir, { recursive: true });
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
await send("Emulation.setDeviceMetricsOverride", { width: Number(width), height: mobile ? 844 : 1000, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent: "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
for (const [path, forms] of Object.entries(PAGES)) {
  await send("Page.navigate", { url: "https://krasnikovwine.ru" + path + "?kwchk=" + Date.now() });
  await sleep(7000);
  await evalJs(`void ($('.age-check').remove(), $('.cookies-modal').hide())`);
  if (css) await evalJs(`void document.head.insertAdjacentHTML('beforeend', ${JSON.stringify("<style>" + css + "</style>")})`);
  for (const sel of forms) {
    const isModal = sel.startsWith("#");
    if (isModal) {
      await evalJs(`void ($.fancybox.close(), $.fancybox.open($(${JSON.stringify(sel)})))`);
      await sleep(1500);
    }
    // от кнопки отправки до конца формы — там галочки
    const r = await evalJs(`(async () => {
      const f = ${sel === "page" ? "[...document.querySelectorAll('.form-block')].find((el) => !el.closest('.modal-block'))" : "document.querySelector(" + JSON.stringify(isModal ? sel + " .form-block" : sel) + ")"};
      if (!f) return null;
      const from = f.querySelector('button[type=submit]') || f;
      window.scrollTo(0, from.getBoundingClientRect().top + scrollY - 260);
      await new Promise((r) => setTimeout(r, 800)); // fancybox после прокрутки переставляет окно
      const a = from.getBoundingClientRect(), b = f.getBoundingClientRect();
      const s = getComputedStyle(f.querySelector('.checkbox label span'), '::before');
      const t = f.querySelector('.checkbox label span');
      return { x: b.x + scrollX - 10, y: a.y + scrollY - 10, w: b.width + 20, h: b.bottom - a.y + 20,
        boxTop: s.top, lh: getComputedStyle(t).lineHeight, fs: getComputedStyle(t).fontSize, cbWidth: f.querySelector('.checkbox').getBoundingClientRect().width };
    })()`);
    if (!r) {
      console.log(path, sel, "НЕТ ФОРМЫ");
      continue;
    }
    await sleep(400);
    const shot = await send("Page.captureScreenshot", {
      format: "png",
      captureBeyondViewport: true,
      clip: { x: r.x, y: r.y, width: r.w, height: r.h, scale: 1 },
    });
    const name = (path.replace(/\//g, "_") + sel.replace(/[^a-z0-9-]+/gi, "_")).replace(/_+/g, "_");
    writeFileSync(`${outDir}/${name}.png`, Buffer.from(shot.result.data, "base64"));
    console.log(path, sel, JSON.stringify(r));
  }
}
console.log("errors", JSON.stringify(errors));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
