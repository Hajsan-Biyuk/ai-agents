// usage: node submit_test.mjs <url> <city> — ОДНА настоящая заявка из первой формы страницы (уходит письмо, TG, сделка Б24)
const [url, city] = process.argv.slice(2);
const target = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pending = new Map();
ws.addEventListener("message", (e) => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) (pending.get(m.id)(m), pending.delete(m.id)); if (m.method === "Page.javascriptDialogOpening") console.log("DIALOG", m.params.message); });
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (x) => (await send("Runtime.evaluate", { expression: x, returnByValue: true, awaitPromise: true })).result.result?.value;
await send("Page.enable");
await send("Emulation.setDeviceMetricsOverride", { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
await send("Page.navigate", { url });
await sleep(7000);
const info = await ev(`(() => {
  const f = document.querySelector('form.js-form'); f.scrollIntoView({ block: 'center' });
  const title = f.querySelector('[name="form-title"]').value;
  f.querySelector('[name="usr-name"]').value = 'тест Sheer — ${city} — ' + title;
  $(f).find('[name="usr-tel"]').val('+7 (900) 000-00-00');
  const m = f.querySelector('[name="usr-mail"]'); if (m) m.value = 'test@example.com';
  const c = f.querySelector('[name="usr-company"]'); if (c) c.value = 'Sheer, проверка поля «Город»';
  const s = f.querySelector('[name="usr-city"]'); s.value = ${JSON.stringify(city)}; s.dispatchEvent(new Event('change', { bubbles: true }));
  f.querySelectorAll('[type="checkbox"][required]').forEach((x) => (x.checked = true));
  const b = f.querySelector('[type="submit"]').getBoundingClientRect();
  return { title, valid: f.checkValidity(), x: b.x + b.width / 2, y: b.y + b.height / 2 };
})()`);
console.log("form", JSON.stringify(info));
if (!info.valid) process.exit(1);
await sleep(2000); // страница ещё сдвигается после прокрутки — координаты кнопки берём заново
const pt = await ev(`(() => { const b = document.querySelector('form.js-form [type="submit"]'); const r = b.getBoundingClientRect(); const x = r.x + r.width / 2, y = r.y + r.height / 2; return { x, y, hit: document.elementFromPoint(x, y) === b }; })()`);
console.log("button", JSON.stringify(pt));
if (!pt.hit) process.exit(1);
Object.assign(info, pt);
for (const type of ["mousePressed", "mouseReleased"]) await send("Input.dispatchMouseEvent", { type, x: info.x, y: info.y, button: "left", clickCount: 1 });
let loc = "";
for (let i = 0; i < 40; i++) { await sleep(500); loc = await ev("location.href"); if (loc.includes("/thanks/")) break; }
console.log("after", loc);
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
