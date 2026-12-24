// usage: node preview.mjs <url> <width> <outPrefix> [mobile]
// Подставляет в живую страницу поле «Город» (как в site/include/forms), CSS и JS из site/; $.ajax перехвачен —
// заявка на сервер не уходит. Для каждой формы: отправка без города → подсветка, выбор города → отправка.
import { readFileSync, writeFileSync } from "node:fs";
const site = new URL("../site/local/templates/pks/", import.meta.url);
const css = readFileSync(new URL("css/app.css", site), "utf8").split("/* Поле «Город»")[1];
const appJs = readFileSync(new URL("js/app.js", site), "utf8");
const js = appJs.slice(appJs.indexOf("// Город обязателен"), appJs.indexOf("$('.js-form').submit"));
const block = readFileSync(new URL("../site/include/forms/buy-click.php", import.meta.url), "utf8")
  .match(/<div class="item-form">\s*<select name="usr-city"[\s\S]*?<\/select>\s*<\/div>/)[0];

const [url, width, out, mobile] = process.argv.slice(2);
const target = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pending = new Map();
const errors = [];
ws.addEventListener("message", (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) (pending.get(m.id)(m), pending.delete(m.id));
  if (m.method === "Runtime.exceptionThrown") errors.push(m.params.exceptionDetails.exception?.description?.split("\n")[0]);
});
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (x) => {
  const r = await send("Runtime.evaluate", { expression: x, returnByValue: true, awaitPromise: true });
  if (r.result.exceptionDetails) throw new Error(r.result.exceptionDetails.exception?.description || JSON.stringify(r.result.exceptionDetails));
  return r.result.result.value;
};
const shot = async (name) => writeFileSync(`${out}-${name}.png`, Buffer.from((await send("Page.captureScreenshot", { format: "png" })).result.data, "base64"));

await send("Runtime.enable");
await send("Page.enable");
await send("Emulation.setDeviceMetricsOverride", { width: Number(width), height: mobile ? 844 : 900, deviceScaleFactor: 1, mobile: !!mobile });
await send("Page.navigate", { url });
await sleep(6000);
await ev(`(() => {
  document.cookie = 'cookie_agree=1;path=/';
  const live = ${!!process.env.LIVE}; // LIVE=1 — боевой код как есть, только перехват $.ajax
  if (!live) { const s = document.createElement('style'); s.textContent = ${JSON.stringify("/*" + css)}; document.head.appendChild(s); }
  if (!live) (function($){ ${js} })(jQuery);
  window.__cap = [];
  $.ajax = (o) => { window.__cap.push([...o.data.entries()].filter(([k]) => k !== 'g-recaptcha-response')); };
  document.querySelectorAll('form.js-form').forEach((f, i) => {
    f.dataset.pv = i;
    if (live) return;
    const a = (f.querySelector('[name="usr-tel"]') || f.querySelector('[name="usr-mail"]')).closest('.item-form');
    a.insertAdjacentHTML('afterend', ${JSON.stringify(block)});
  });
})()`);
const forms = await ev(`[...document.querySelectorAll('form.js-form')].map((f, i) => ({ i, title: f.querySelector('[name="form-title"]').value, modal: (f.closest('[id^="modal"]') || {}).id || '' }))`);
console.log("forms", JSON.stringify(forms));
const results = [];
for (const f of forms) {
  const F = `document.querySelector('form[data-pv="${f.i}"]')`;
  if (f.modal) { await ev(`$.fancybox.close(true), $.fancybox.open({src: '#${f.modal}', type: 'inline'}), 0`); await sleep(1200); }
  else { await ev(`${F}.scrollIntoView({block: 'center'}), 0`); await sleep(500); }
  const r = await ev(`(async () => {
    const f = ${F}; const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
    f.querySelectorAll('[required]').forEach((el) => {
      if (el.type === 'checkbox') el.checked = true;
      else if (el.name === 'usr-tel') $(el).val('+7 (900) 000-00-00');
      else if (el.type === 'email') el.value = 'test@example.com';
      else if (el.tagName !== 'SELECT' && !el.value) el.value = 'тест Sheer';
    });
    const before = window.__cap.length;
    f.requestSubmit(f.querySelector('[type="submit"]'));
    await sleep(300);
    const sel = f.querySelector('[name="usr-city"]'); const item = sel.closest('.item-form');
    const st = getComputedStyle(item, '::after');
    return { sentWithoutCity: window.__cap.length > before, error: item.classList.contains('is-error'), aria: sel.getAttribute('aria-invalid'), hint: st.content, shadow: getComputedStyle(sel).boxShadow, h: Math.round(sel.getBoundingClientRect().height), w: Math.round(sel.getBoundingClientRect().width) };
  })()`);
  await shot(`${f.i}-error`);
  const r2 = await ev(`(async () => {
    const f = ${F}; const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
    const sel = f.querySelector('[name="usr-city"]'); sel.value = 'Симферополь'; sel.dispatchEvent(new Event('change', { bubbles: true }));
    const errAfter = sel.closest('.item-form').classList.contains('is-error');
    const before = window.__cap.length;
    f.requestSubmit(f.querySelector('[type="submit"]'));
    for (let i = 0; i < 40 && window.__cap.length === before; i++) await sleep(250);
    const sent = window.__cap[window.__cap.length - 1] || [];
    $(f).data('sending', false); $(f).find('[type="submit"]').prop('disabled', false);
    return { errorAfterChoose: errAfter, sent: window.__cap.length > before, city: (sent.find(([k]) => k === 'usr-city') || [])[1] };
  })()`);
  await shot(`${f.i}-ok`);
  results.push({ ...f, ...r, ...r2 });
}
for (const r of results) console.log(JSON.stringify(r));
console.log("errors", JSON.stringify(errors));
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
