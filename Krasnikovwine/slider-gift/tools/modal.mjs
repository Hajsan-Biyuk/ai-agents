// usage: node modal.mjs <width> <outPrefix> [mobile] [send]
// Боевая главная: клик по кнопке текущего слайда → окно #modal-gift (видно ли, что в service), снимок.
// С send — заполняет форму пометкой «ТЕСТ Sheer» и отправляет, печатает ответ /bitrix/tools/ajax.php.
import { writeFileSync } from "node:fs";

const [width, outPrefix, mobile, sendForm] = process.argv.slice(2);
const target = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pending = new Map();
const errors = [];
const ajax = [];
ws.addEventListener("message", (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) {
    pending.get(m.id)(m);
    pending.delete(m.id);
  }
  if (m.method === "Runtime.exceptionThrown") errors.push("EXC " + m.params.exceptionDetails.exception?.description?.split("\n")[0]);
  if (m.method === "Network.responseReceived" && m.params.response.url.includes("/bitrix/tools/ajax.php")) ajax.push(m.params.requestId);
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pending.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const evalJs = async (expression) => (await send("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true })).result.result?.value;
const shot = async (name) => {
  const s = await send("Page.captureScreenshot", { format: "png" });
  writeFileSync(`${outPrefix}-${name}.png`, Buffer.from(s.result.data, "base64"));
};

await send("Runtime.enable");
await send("Page.enable");
await send("Network.enable");
await send("Emulation.setFocusEmulationEnabled", { enabled: true });
const w = Number(width);
await send("Emulation.setDeviceMetricsOverride", { width: w, height: mobile ? 844 : 1000, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent: "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
await send("Page.navigate", { url: "https://krasnikovwine.ru/?kwchk=" + Date.now() });
await sleep(7000);
await evalJs(`void ($('.age-check').remove(), $('.cookies-modal').hide(), $('.slider-billbord').slick('slickPause'))`);
// настоящий клик мышью по кнопке текущего слайда
const box = await evalJs(`(() => { const a = document.querySelector('.slider-billbord .slick-current .btn-main'); a.scrollIntoView({block: 'center'}); const b = a.getBoundingClientRect(); return [b.x + b.width / 2, b.y + b.height / 2, a.textContent.trim(), a.getAttribute('service')]; })()`);
await sleep(500);
for (const type of ["mousePressed", "mouseReleased"]) await send("Input.dispatchMouseEvent", { type, x: box[0], y: box[1], button: "left", clickCount: 1 });
await sleep(1500);
const state = await evalJs(`(() => { const m = $('#modal-gift'); return { clicked: ${JSON.stringify(box[2] + " / " + box[3])}, visible: m.is(':visible'), service: m.find('[name=service]').val(), title: m.find('.title-form').text(), fields: m.find('input[name],textarea').map((i, el) => el.name).get().join(','), url: location.href }; })()`);
console.log(JSON.stringify(state));
await shot("open");
if (sendForm && state.visible) {
  await evalJs(`(() => { const f = $('#modal-gift form'); f.find('[name=u-name]').val('ТЕСТ Sheer — не обрабатывать').trigger('focusin'); f.find('[name=u-phone]').val('+7 (978) 000-00-00'); f.find('[name=u-msg]').val('Проверка кнопки «Собрать подарочный набор» на слайдере, бюджет 5000'); f.find('input[type=checkbox][required]').prop('checked', true); })()`);
  await sleep(3000);
  await evalJs(`void $('#modal-gift form button[type=submit]').trigger('click')`);
  await sleep(8000);
  for (const rid of ajax) console.log("ajax:", (await send("Network.getResponseBody", { requestId: rid })).result?.body);
  console.log("msg:", await evalJs(`$('#modal-gift .glass-form').text()`));
  await shot("sent");
}
console.log("errors", JSON.stringify(errors));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
