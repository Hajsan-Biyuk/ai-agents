// usage: node Kubi/tools/forms_test.mjs [key ...]
// Тест форм kub1000.ru в Chrome Claude (CDP 9222): открыть окно кнопкой сайта (или программно, если кнопки нет),
// заполнить пометкой «ТЕСТ Sheer», нажать «отправить», записать ответ обработчика и переход на /thanks/.
import { writeFileSync, mkdirSync } from "node:fs";

const SITE = "https://kub1000.ru";
const MAIL = "iammai0105@gmail.com";
const PDF = "/tmp/sheer-kub-test/test-sheer.pdf";
const OUT = "/tmp/sheer-kub-test";
const PRODUCT = "/catalog/evrokuby/evrokub-attika-ibc-1000-l-na-derevyannoy-pallete-pod-pishchevykh-veshchestv/";

// open: селектор кнопки сайта; popup: id окна (программно, если кнопки нет); inline: форма прямо на странице
const FORMS = [
  { key: "ru-callback", page: PRODUCT, open: 'a[href="#callback"].btn-main', form: "#callback form" },
  { key: "ru-vacancy", page: "/about/vacancies/", open: 'a[href="#vacform"]', form: "#vacform form", file: "file[]" },
  { key: "ru-buy", page: PRODUCT, popup: "#buy", form: "#buy form" },
  { key: "ru-news", page: "/", open: 'a[href="#transparent"]', form: "#transparent form" },
  { key: "ru-suppliers", page: "/about/suppliers/", inline: true, form: ".form-page form, main form.js-form, form.js-form:not(.modal-block form)", file: "file" },
  { key: "en-callback", page: "/en" + PRODUCT, open: 'a[href="#callback"].btn-main', form: "#callback form" },
  { key: "en-vacancy", page: "/en/about/vacancies/", popup: "#vacform", form: "#vacform form" },
  { key: "en-buy", page: "/en/", popup: "#buy", form: "#buy form" },
  { key: "en-news", page: "/en/", open: 'a[href="#transparent"]', form: "#transparent form" },
  { key: "en-suppliers", page: "/en/about/suppliers/", inline: true, form: ".form-page form, main form.js-form, form.js-form:not(.modal-block form)", file: "file" },
];

const only = process.argv.slice(2);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
mkdirSync(OUT, { recursive: true });

async function runForm(f) {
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
    if (m.method === "Runtime.exceptionThrown") errors.push(m.params.exceptionDetails.exception?.description?.split("\n")[0]);
    if (m.method === "Network.responseReceived" && /\/local\/tools\/ajax\w*\.php/.test(m.params.response.url))
      ajax.push({ requestId: m.params.requestId, url: m.params.response.url.replace(SITE, ""), status: m.params.response.status, body: null });
    // тело забираем сразу: после перехода на /thanks/ оно уже недоступно
    const a = m.method === "Network.loadingFinished" && ajax.find((x) => x.requestId === m.params.requestId);
    if (a) send("Network.getResponseBody", { requestId: a.requestId }).then((b) => (a.body = b.result?.body ?? b.error?.message));
  });
  const send = (method, params = {}) =>
    new Promise((r) => {
      const i = ++id;
      pending.set(i, r);
      ws.send(JSON.stringify({ id: i, method, params }));
    });
  const evalJs = async (expression) => (await send("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true })).result.result?.value;
  const res = { key: f.key, page: f.page };
  try {
    await send("Runtime.enable");
    await send("Page.enable");
    await send("Network.enable");
    await send("DOM.enable");
    await send("Emulation.setDeviceMetricsOverride", { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
    await send("Page.navigate", { url: SITE + f.page });
    await sleep(6000);
    const sel = JSON.stringify(f.form);

    // открыть окно
    if (f.open) {
      const box = await evalJs(`(() => { const a = [...document.querySelectorAll(${JSON.stringify(f.open)})].find(x => x.offsetParent); if (!a) return null;
        a.scrollIntoView({block: 'center'}); const b = a.getBoundingClientRect(); return [b.x + b.width / 2, b.y + b.height / 2, a.textContent.trim()]; })()`);
      if (!box) throw new Error("нет видимой кнопки " + f.open);
      res.button = box[2];
      await sleep(500);
      for (const type of ["mousePressed", "mouseReleased"]) await send("Input.dispatchMouseEvent", { type, x: box[0], y: box[1], button: "left", clickCount: 1 });
      await sleep(1500);
    } else if (f.popup) {
      res.button = "нет кнопки на сайте — окно открыто программно";
      await evalJs(`$.fancybox.open($(${JSON.stringify(f.popup)}))`);
      await sleep(1500);
    }
    const formOk = await evalJs(
      `(() => { const fm = document.querySelector(${sel}); if (!fm) return 'нет формы'; fm.scrollIntoView({block: 'center'}); return fm.offsetParent ? 'видна' : 'скрыта'; })()`,
    );
    res.form = formOk;
    if (formOk !== "видна") throw new Error("форма " + formOk);

    // заполнить
    res.title = await evalJs(`document.querySelector(${sel}).querySelector('[name="form-title"]')?.value`);
    const note = `ТЕСТ Sheer — не обрабатывать. Проверка формы ${f.key}, ${new Date().toLocaleString("ru-RU", { timeZone: "Europe/Moscow" })} МСК`;
    res.filled = await evalJs(`(() => { const fm = document.querySelector(${sel}); const out = [];
      const set = (n, v) => { const el = fm.querySelector('[name="' + n + '"]'); if (!el) return; el.focus(); el.value = v; el.dispatchEvent(new Event('input', {bubbles: true})); el.dispatchEvent(new Event('change', {bubbles: true})); out.push(n); };
      set('your-name', 'ТЕСТ Sheer'); set('your-phone', '+7 (900) 000-00-00'); set('your-email', ${JSON.stringify(MAIL)}); set('your-msg', ${JSON.stringify(note)});
      fm.querySelectorAll('input[type=checkbox][required]').forEach(c => c.checked = true);
      const miss = [...fm.querySelectorAll('[required]')].filter(x => !x.checkValidity()).map(x => x.name || x.type);
      return {set: out, invalid: miss}; })()`);
    if (f.file) {
      const obj = (await send("Runtime.evaluate", { expression: `document.querySelector(${sel}).querySelector('input[type=file]')` })).result.result;
      if (obj?.objectId) {
        await send("DOM.setFileInputFiles", { files: [PDF], objectId: obj.objectId });
        res.file = "test-sheer.pdf";
      } else res.file = "нет поля файла";
    }

    // отправить настоящим кликом по кнопке
    const btn = await evalJs(`(() => { const b = document.querySelector(${sel}).querySelector('[type=submit]'); b.scrollIntoView({block: 'center'}); const r = b.getBoundingClientRect();
      const x = r.x + r.width / 2, y = r.y + r.height / 2; const top = document.elementFromPoint(x, y); return [x, y, top === b || b.contains(top)]; })()`);
    await sleep(400);
    if (btn[2]) {
      for (const type of ["mousePressed", "mouseReleased"]) await send("Input.dispatchMouseEvent", { type, x: btn[0], y: btn[1], button: "left", clickCount: 1 });
    } else {
      res.note = "кнопку перекрывает другой элемент — отправлено requestSubmit()";
      await evalJs(`document.querySelector(${sel}).requestSubmit()`);
    }
    for (let i = 0; i < 20 && !(await evalJs("location.pathname")).includes("thanks"); i++) await sleep(500);
    await sleep(1000);
    res.after = await evalJs("location.pathname");
    res.ajax = [];
    for (const a of ajax) {
      let body = a.body ?? "(тело не получено)";
      try {
        const j = JSON.parse(body);
        body = j.status + " / " + j.msg;
      } catch {}
      res.ajax.push(`${a.url} ${a.status} ${body}`.slice(0, 200));
    }
    const s = await send("Page.captureScreenshot", { format: "png" });
    writeFileSync(`${OUT}/${f.key}.png`, Buffer.from(s.result.data, "base64"));
  } catch (e) {
    res.error = String(e.message || e);
  }
  res.jsErrors = errors;
  ws.close();
  await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
  return res;
}

for (const f of FORMS) {
  if (only.length && !only.includes(f.key)) continue;
  console.log(JSON.stringify(await runForm(f), null, 0));
  await sleep(4000);
}
