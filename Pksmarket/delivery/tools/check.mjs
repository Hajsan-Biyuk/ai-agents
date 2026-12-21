// usage: node check.mjs <url> <width> <outPrefix> [mobile]
// Открывает /delivery/, жмёт «Узнать стоимость доставки», заполняет форму и перехватывает $.ajax —
// заявка на сервер не уходит, печатаются поля, которые ушли бы.
import { writeFileSync } from "node:fs";

const [url, width, outPrefix, mobile] = process.argv.slice(2);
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
const shot = async (name) => {
  const r = await send("Page.captureScreenshot", { format: "png" });
  writeFileSync(`${outPrefix}-${name}.png`, Buffer.from(r.result.data, "base64"));
};

await send("Runtime.enable");
await send("Page.enable");
await send("Emulation.setDeviceMetricsOverride", { width: Number(width), height: mobile ? 844 : 900, deviceScaleFactor: 1, mobile: !!mobile });
await send("Page.navigate", { url });
await sleep(6000);

// настоящий клик мышью по кнопке
const box = await evalJs(
  `(() => { const r = document.querySelector('.billbord-page--delivery .btn-main').getBoundingClientRect(); return [r.x + r.width / 2, r.y + r.height / 2]; })()`,
);
for (const type of ["mousePressed", "mouseReleased"]) await send("Input.dispatchMouseEvent", { type, x: box[0], y: box[1], button: "left", clickCount: 1 });
await sleep(1500);
const opened = await evalJs(
  `(() => { const m = document.querySelector('#modal-delivery-cost'); const r = m.getBoundingClientRect(); return { inFancybox: !!m.closest('.fancybox-container'), visible: r.width > 0 && getComputedStyle(m).display !== 'none', w: Math.round(r.width), h: Math.round(r.height), title: m.querySelector('.title-modal').textContent }; })()`,
);
console.log("opened", JSON.stringify(opened));
await shot("open");

const sub = `$('#modal-delivery-cost [type=submit]')[0]`;
const cap = await evalJs(`(async () => {
  window.__cap = null;
  $.ajax = (o) => { window.__cap = { url: o.url, fields: [...o.data.entries()].filter(([k]) => k !== 'g-recaptcha-response') }; };
  const f = $('#modal-delivery-cost form')[0];
  f.querySelector('[name="usr-name"]').value = 'тест Sheer';
  $(f).find('[name="usr-tel"]').val('+7 (900) 000-00-00');
  f.querySelector('[name="usr-msg"]').value = 'Динская, ГКЛ 40 листов';
  const noConsent = f.checkValidity();
  f.querySelector('[name="soglasie-mob"]').checked = true;
  ${sub}.click();
  await new Promise((r) => setTimeout(r, 4000));
  return { validWithoutConsent: noConsent, captured: window.__cap };
})()`);
console.log("submit", JSON.stringify(cap));
await shot("filled");
console.log("errors", JSON.stringify(errors));
await send("Page.close");
process.exit(0);
