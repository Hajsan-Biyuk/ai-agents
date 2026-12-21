// usage: node flow.mjs <width> <page> <formSel> <reply> [mobile] [local]
//   page    — путь на сайте (/ или /reviews/); formSel — #окно (откроется fancybox) или селектор формы на странице
//   reply   — fake-ok | fake-error (ответ ajax.php подделывается, заявка НЕ уходит) | real (настоящая отправка, пометка «ТЕСТ Sheer»)
//   local   — подменить app.js боевой страницы локальным (проверка до заливки)
// Печатает: метод и тело запроса к ajax.php, куда перешла страница, текст сообщения в форме.
import { readFileSync } from "node:fs";

const [width, page, formSel, reply, mobile, local] = process.argv.slice(2);
const appJs = readFileSync(new URL("../../bitrix/templates/eshop_bootstrap_v4/js/app.js", import.meta.url));
const t = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(t.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pend = new Map();
const errors = [];
const ajax = [];
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pend.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
ws.addEventListener("message", (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pend.has(m.id)) {
    pend.get(m.id)(m);
    pend.delete(m.id);
  }
  if (m.method === "Runtime.exceptionThrown") errors.push("EXC " + m.params.exceptionDetails.exception?.description?.split("\n")[0]);
  if (m.method === "Network.requestWillBeSent" && m.params.request.url.includes("/bitrix/tools/ajax.php")) {
    const q = m.params.request;
    ajax.push({ method: q.method, urlLen: q.url.length, urlHasPhone: /u-phone|978/.test(decodeURIComponent(q.url)), body: decodeURIComponent(q.postData || "").slice(0, 400) });
  }
  if (m.method === "Fetch.requestPaused") {
    const { requestId, request } = m.params;
    if (request.url.includes("/js/app.js")) {
      send("Fetch.fulfillRequest", { requestId, responseCode: 200, responseHeaders: [{ name: "Content-Type", value: "application/javascript; charset=utf-8" }], body: appJs.toString("base64") });
    } else if (request.url.includes("/bitrix/tools/ajax.php") && reply.startsWith("fake")) {
      const body = JSON.stringify(reply === "fake-ok" ? { status: "success", fields: [], msg: "Ваше сообщение успешно отправлено" } : { status: "error", fields: [], msg: "Тестовая ошибка" });
      send("Fetch.fulfillRequest", { requestId, responseCode: 200, responseHeaders: [{ name: "Content-Type", value: "application/json; charset=utf-8" }], body: Buffer.from(body).toString("base64") });
    } else {
      send("Fetch.continueRequest", { requestId });
    }
  }
});
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (expression) => (await send("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true })).result.result?.value;

await send("Runtime.enable");
await send("Page.enable");
await send("Network.enable");
const patterns = [];
if (local) patterns.push({ urlPattern: "*/js/app.js*", requestStage: "Request" });
if (reply.startsWith("fake")) patterns.push({ urlPattern: "*/bitrix/tools/ajax.php*", requestStage: "Request" });
if (patterns.length) await send("Fetch.enable", { patterns });
await send("Emulation.setDeviceMetricsOverride", { width: Number(width), height: mobile ? 844 : 1000, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent: "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
await send("Page.navigate", { url: "https://krasnikovwine.ru" + page + "?kwchk=" + Date.now() });
await sleep(7000);
await ev(`void ($('.age-check').remove(), $('.cookies-modal').hide())`);
const isModal = formSel.startsWith("#");
if (isModal) {
  await ev(`void $.fancybox.open($(${JSON.stringify(formSel)}))`);
  await sleep(1500);
}
const fs = JSON.stringify(isModal ? formSel + " form" : formSel);
const startUrl = await ev("location.href");
await ev(`(() => { const f = $(${fs}).first(); f.find('[name=u-name]').val('ТЕСТ Sheer — не обрабатывать').trigger('focusin'); f.find('[name=u-phone]').val('+7 (978) 000-00-00'); f.find('[name=u-email]').val('test@example.com'); f.find('textarea').val('Проверка страницы «Спасибо» после отправки формы'); f.find('input[type=checkbox][required]').prop('checked', true); })()`);
await sleep(3000);
await ev(`void $(${fs}).first().find('button[type=submit]').trigger('click')`);
await sleep(9000);
const end = await ev(
  `({ url: location.href, h1: document.querySelector('h1')?.textContent.trim(), sub: document.querySelector('.kw-thanks .item-store__title')?.textContent.trim(), back: document.getElementById('kw-thanks-back')?.href, backText: document.getElementById('kw-thanks-back')?.textContent, msg: $('.glass-form').text() })`,
);
console.log(JSON.stringify({ page, formSel, reply, local: !!local, startUrl, ajax, end, errors }, null, 1));
await fetch(`http://127.0.0.1:9222/json/close/${t.id}`);
ws.close();
