// node redirect_test.mjs — перенаправление на /spasibo/ после успеха формы Аспро (без реальной отправки)
const H = "https://richcomfort.ru";
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function page(url, w = 1440, h = 900) {
  const t = await (
    await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })
  ).json();
  const ws = new WebSocket(t.webSocketDebuggerUrl);
  let id = 0;
  const pending = new Map();
  ws.onmessage = (e) => {
    const m = JSON.parse(e.data);
    if (m.id && pending.has(m.id)) {
      pending.get(m.id)(m);
      pending.delete(m.id);
    }
  };
  await new Promise((r) => (ws.onopen = r));
  const send = (method, params = {}) =>
    new Promise((r) => {
      const i = ++id;
      pending.set(i, r);
      ws.send(JSON.stringify({ id: i, method, params }));
    });
  await send("Page.enable");
  await send("Emulation.setDeviceMetricsOverride", {
    width: w,
    height: h,
    deviceScaleFactor: 1,
    mobile: false,
  });
  await send("Page.navigate", { url });
  await sleep(6000);
  const ev = async (expression) =>
    (await send("Runtime.evaluate", { returnByValue: true, expression })).result
      .result?.value;
  const close = async () => {
    await send("Target.closeTarget", { targetId: t.id }).catch(() => {});
    ws.close();
  };
  return { ev, close };
}
// заглушка счётчика: цель не уходит в Метрику заказчика
const STUB = `Object.keys(window).filter(k => /^yaCounter\\d+$/.test(k)).forEach(k => { window[k] = { reachGoal: function(){} }; }); window.ym = function(){};`;
const cases = [
  {
    name: "обычная форма: цель → /spasibo/",
    url: H + "/",
    js: `BX.onCustomEvent('onSubmitForm', [{form_name:'aspro_allcorp3_callback'}]); BX.onCustomEvent('onCounterGoals', [{goal:'goal_webform_success'}]);`,
    expect: "/spasibo/",
  },
  {
    name: "отзыв → /spasibo/?f=review",
    url: H + "/company/reviews/",
    js: `BX.onCustomEvent('onSubmitForm', [{form_name:'aspro_allcorp3_feedback'}]); BX.onCustomEvent('onCounterGoals', [{goal:'goal_webform_success_159'}]);`,
    expect: "/spasibo/?f=review",
  },
  {
    name: "цели выключены: блок успеха → /spasibo/",
    url: H + "/contacts/",
    js: `var d=document.createElement('div'); d.className='form popup success'; document.body.appendChild(d);`,
    expect: "/spasibo/",
  },
  {
    name: "другие цели (корзина) не уводят",
    url: H + "/product/",
    js: `BX.onCustomEvent('onCounterGoals', [{goal:'goal_basket_add'}]);`,
    expect: "/product/",
  },
  {
    name: "оформление заказа /cart/ не уводит",
    url: H + "/cart/",
    js: `BX.onCustomEvent('onCounterGoals', [{goal:'goal_webform_success'}]);`,
    expect: "/cart/",
  },
  {
    name: "страница без событий остаётся",
    url: H + "/services/",
    js: ``,
    expect: "/services/",
  },
];
let fail = 0;
for (const c of cases) {
  const p = await page(c.url);
  await p.ev(STUB + c.js);
  await sleep(2500);
  const href = (await p.ev("location.pathname + location.search")) || "";
  const ok = href === c.expect;
  if (!ok) fail++;
  console.log((ok ? "OK  " : "FAIL") + " " + c.name + " — " + href);
  await p.close();
}
process.exit(fail ? 1 : 0);
