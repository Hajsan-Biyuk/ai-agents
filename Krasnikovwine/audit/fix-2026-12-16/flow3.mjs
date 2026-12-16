// Проверка сайта как посетитель (headless Chrome, CDP). Ничего не отправляет: ни заказ, ни заявки, ни SMS.
// Окно 18+, ошибки консоли и битые ресурсы на страницах, фильтр, сортировка, пагинация, поиск,
// «Зарезервировать» → счётчик → пометка после перезагрузки → корзина ± → оформление (только открыть) → очистка корзины.
// node flow3.mjs [mobile]
import { spawn } from 'node:child_process';
import { writeFileSync } from 'node:fs';

const BASE = 'https://krasnikovwine.ru';
const mobile = process.argv[2] === 'mobile';
const tag = mobile ? 'm' : 'd';
const port = 9600 + Math.floor(Math.random() * 300);
const chrome = spawn(
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new', '--disable-gpu', `--remote-debugging-port=${port}`, `--user-data-dir=/tmp/kw/cdp/f3${port}`, 'about:blank'],
  { stdio: 'ignore' },
);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ws;
for (let i = 0; i < 50 && !ws; i++) {
  await sleep(200);
  try {
    const t = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
    const p = t.find((x) => x.type === 'page');
    if (p) ws = new WebSocket(p.webSocketDebuggerUrl);
  } catch {}
}
await new Promise((r) => ws.addEventListener('open', r));

let id = 0;
const pend = new Map();
let errors = [];
let failed = [];
const reqUrl = new Map();
ws.addEventListener('message', (m) => {
  const d = JSON.parse(m.data);
  if (d.id && pend.has(d.id)) {
    pend.get(d.id)(d.result);
    pend.delete(d.id);
  }
  const P = d.params || {};
  if (d.method === 'Runtime.exceptionThrown')
    errors.push('exc: ' + (P.exceptionDetails.exception?.description || P.exceptionDetails.text).split('\n')[0].slice(0, 200));
  if (d.method === 'Runtime.consoleAPICalled' && P.type === 'error')
    errors.push('console: ' + P.args.map((a) => a.value ?? a.description).join(' ').slice(0, 200));
  if (d.method === 'Log.entryAdded' && P.entry.level === 'error' && !/mc\.yandex|google|gstatic/.test(P.entry.url || ''))
    errors.push('log: ' + P.entry.text.slice(0, 140) + ' ' + (P.entry.url || '').slice(0, 120));
  if (d.method === 'Network.requestWillBeSent') reqUrl.set(P.requestId, P.request.url);
  if (d.method === 'Network.responseReceived' && P.response.status >= 400 && P.response.url.includes('krasnikovwine.ru'))
    failed.push(P.response.status + ' ' + P.response.url.slice(0, 150));
  if (d.method === 'Network.loadingFailed' && !P.canceled && (reqUrl.get(P.requestId) || '').includes('krasnikovwine.ru'))
    failed.push('fail ' + P.errorText + ' ' + (reqUrl.get(P.requestId) || '').slice(0, 150));
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pend.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const ev = async (e) => (await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true })).result?.value;
const go = async (url, wait = 7000) => {
  await send('Page.navigate', { url: url.startsWith('http') ? url : BASE + url });
  await sleep(wait);
};
const shot = async (name) => {
  const s = await send('Page.captureScreenshot', { format: 'jpeg', quality: 55 });
  writeFileSync(`/tmp/kw/cdp/f3_${tag}_${name}.jpg`, Buffer.from(s.data, 'base64'));
};
const out = [];
const log = (...a) => {
  const s = a.join(' ');
  out.push(s);
  console.log(s);
};
const flush = (where) => {
  const e = [...new Set(errors)];
  const f = [...new Set(failed)];
  if (e.length || f.length) log(`  !! ${where}: ошибок ${e.length}, битых ${f.length}`);
  e.slice(0, 6).forEach((x) => log('     ', x));
  f.slice(0, 6).forEach((x) => log('     ', x));
  errors = [];
  failed = [];
};

await send('Runtime.enable');
await send('Log.enable');
await send('Network.enable');
await send('Page.enable');
await send('Emulation.setFocusEmulationEnabled', { enabled: true });
if (mobile) await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 2, mobile: true });
else await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });

// 1. Окно 18+
await go('/');
log('18+: видно', await ev('getComputedStyle(document.querySelector(".age-check")).display'));
await ev('document.querySelector(".age-check .btn-main").click()');
await sleep(1200);
log('18+: после «Да»', await ev('getComputedStyle(document.querySelector(".age-check")).display'), 'cookie', await ev('document.cookie.includes("age-check")'));
await shot('home');
flush('главная');

// 2. Страницы: ошибки консоли, битые ресурсы, h1
const pages = [
  '/catalog/',
  '/catalog/vino/',
  '/catalog/vino/frantsiya_vino/',
  '/catalog/krepkie_napitki/viski_razdel/',
  '/catalog/bakaleya/',
  '/catalog/vino/rossiya_vine/krym_vine/usadba_zeybel_merlo_vino_sukhoe_krasnoe_0_75_l_4011/',
  '/news/',
  '/events/',
  '/reviews/',
  '/stores/',
  '/about/',
  '/about/discount/',
  '/privacy/',
  '/soglasie/',
  '/personal/',
  '/personal/cart/',
  '/manufacturer/47e4bb7c35c8b28ce97c57bcc4a5763e',
  '/search/?q=%D0%BA%D0%B0%D0%B1%D0%B5%D1%80%D0%BD%D0%B5',
  '/nesushchestvuyushchaya-stranitsa-404/',
];
for (const p of pages) {
  await go(p, 6000);
  const info = await ev(
    '({h1: document.querySelectorAll("h1").length, h1t: (document.querySelector("h1")||{}).textContent?.trim().slice(0,60), items: document.querySelectorAll("[data-entity=item], .item-product").length, imgsBroken: [...document.images].filter(i=>i.complete && i.naturalWidth===0 && i.getAttribute("src") && !i.getAttribute("src").startsWith("data:")).map(i=>i.getAttribute("src")).slice(0,3)})',
  );
  log(p, '| h1', info.h1, JSON.stringify(info.h1t), '| товаров', info.items, info.imgsBroken.length ? '| битые img ' + info.imgsBroken.join(' ') : '');
  flush(p);
}

// 3. Раздел: пагинация, сортировка, фильтр
await go('/catalog/vino/');
const first1 = await ev('(document.querySelector("[data-pid]")||{}).dataset?.pid');
await go('/catalog/vino/?PAGEN_1=2');
const first2 = await ev('(document.querySelector("[data-pid]")||{}).dataset?.pid');
log('пагинация: 1-я стр. первый товар', first1, '| 2-я стр.', first2, first1 === first2 ? '<-- одинаковые!' : 'ок');
await go('/catalog/vino/');
await ev('document.querySelector(".js-sort a[sort=catalog_PRICE_2]").click()');
await sleep(6000);
log('сортировка по цене: адрес', await ev('location.search'), '| цены', await ev('[...document.querySelectorAll(".item-product__price")].slice(0,5).map(e=>e.textContent.replace(/\\D/g,"")).join(",")'));
flush('сортировка');
await go('/catalog/vino/');
await ev('(function(){var c=document.querySelector("input[name^=arrFilter_85_]"); if(c){c.scrollIntoView(); c.click();} return !!c})()');
await sleep(3000);
log('фильтр «В наличии»: всплывашка', await ev('(function(){var m=document.getElementById("modef"); return m ? getComputedStyle(m).display + " " + (document.getElementById("modef_num")||{}).textContent : "нет"})()'));
await ev('(document.getElementById("set_filter")||{}).click && document.getElementById("set_filter").click()');
await sleep(6000);
log('фильтр применён: адрес', await ev('location.pathname + location.search'), '| товаров', await ev('document.querySelectorAll("[data-entity=item], .item-product").length'));
flush('фильтр');

// 4. Поиск в шапке (подсказки)
await go('/');
await ev('(function(){var i=document.getElementById("title-search-input"); if(!i) return; i.focus(); i.value="мерло"; i.dispatchEvent(new KeyboardEvent("keyup",{bubbles:true})); i.dispatchEvent(new Event("input",{bubbles:true}));})()');
await sleep(3500);
log('подсказки поиска: блок', await ev('(function(){var r=document.querySelector(".title-search-result"); return r ? getComputedStyle(r).display + " ссылок " + r.querySelectorAll("a").length : "нет"})()'));
flush('поиск в шапке');

// 5. Корзина: «Зарезервировать» в разделе → счётчик → пометка после перезагрузки
await go('/catalog/vino/');
const cnt = 'document.querySelector(".fixed-links__value") && document.querySelector(".fixed-links__value").textContent.trim()';
const btn = '[...document.querySelectorAll(".btn-add-cart[data-pid]")].find(b=>b.offsetParent!==null)';
const pid = await ev(`(${btn}||{}).dataset?.pid`);
log('корзина до:', await ev(cnt), '| товар', pid);
await ev(`(${btn}).click()`);
await sleep(4000);
log('после клика: счётчик', await ev(cnt), '| кнопка', await ev(`(document.querySelector('.btn-add-cart[data-pid="${pid}"]')||{}).textContent?.trim()`), '| окно', await ev('(function(){var m=[...document.querySelectorAll(".popup-window, .fancybox-container, .modal.show, .bx-popup")].find(x=>x.offsetParent!==null); return m ? m.className.slice(0,60) + " / " + m.textContent.trim().replace(/\\s+/g," ").slice(0,80) : "нет"})()'));
await shot('added');
flush('добавление в корзину');
await go('/catalog/vino/');
log('после перезагрузки: счётчик', await ev(cnt), '| кнопка', await ev(`(document.querySelector('.btn-add-cart[data-pid="${pid}"]')||{}).textContent?.trim()`));
await go('/catalog/vino/?PAGEN_1=2');
log('2-я стр. счётчик', await ev(cnt));
flush('после перезагрузки');

// 6. Страница корзины: плюс, сумма
await go('/personal/cart/', 8000);
const sum = 'document.querySelector(".basket-coupon-block-total-price-current, [data-entity=basket-total-price], .basket-checkout-block-total-price") && document.querySelector(".basket-coupon-block-total-price-current, [data-entity=basket-total-price], .basket-checkout-block-total-price").textContent.trim()';
log('корзина: позиций', await ev('document.querySelectorAll("[data-entity=basket-item]").length'), '| сумма', await ev(sum), '| кол-во', await ev('(document.querySelector("[data-entity=basket-item-quantity-field]")||{}).value'));
await ev('(document.querySelector("[data-entity=basket-item-quantity-plus]")||{}).click && document.querySelector("[data-entity=basket-item-quantity-plus]").click()');
await sleep(4000);
log('после «+»: кол-во', await ev('(document.querySelector("[data-entity=basket-item-quantity-field]")||{}).value'), '| сумма', await ev(sum), '| счётчик', await ev(cnt));
await shot('cart');
flush('корзина');

// 7. Оформление: только открыть и посмотреть поля
await go('/personal/order/make/', 9000);
log(
  'оформление: компонент',
  await ev('typeof (window.BX && BX.Sale && BX.Sale.OrderAjaxComponent)'),
  '| блоков',
  await ev('document.querySelectorAll(".bx-soa-section").length'),
  '| ошибки на странице',
  await ev('[...document.querySelectorAll(".alert-danger, .bx-soa-section-error, .errortext")].map(e=>e.textContent.trim()).filter(Boolean).join(" / ").slice(0,200) || "нет"'),
  '| поле телефона',
  await ev('!!document.querySelector("input[autocomplete=tel], input[name*=PHONE], input.input-phone, input[type=tel]")'),
);
await shot('order');
flush('оформление');

// 8. Очистка корзины
await go('/personal/cart/', 8000);
await ev('[...document.querySelectorAll("[data-entity=basket-item-delete]")].forEach(b=>b.click())');
await sleep(4000);
await go('/personal/cart/', 6000);
log('после удаления: позиций', await ev('document.querySelectorAll("[data-entity=basket-item]").length'), '| счётчик', await ev(cnt));
flush('очистка');

writeFileSync(`/tmp/kw/cdp/flow3_${tag}.txt`, out.join('\n'));
ws.close();
chrome.kill();
