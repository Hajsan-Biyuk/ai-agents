// Гость кладёт товар в корзину (wc-ajax add_to_cart), затем открывает каталог: боковая корзина должна подгрузиться сразу.
const tab = await (await fetch('http://127.0.0.1:9222/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(tab.webSocketDebuggerUrl);
let id = 0; const pending = new Map(); let reqs = [];
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
ws.onmessage = (e) => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) { pending.get(m.id)(m.result || m.error); pending.delete(m.id); return; }
  if (m.method === 'Network.requestWillBeSent') reqs.push(m.params.request.method + ' ' + m.params.request.url); };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (expr) => (await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true })).result.value;
await new Promise((r) => (ws.onopen = r));
await send('Network.enable'); await send('Runtime.enable'); await send('Page.enable'); await send('Network.clearBrowserCookies');
await send('Page.navigate', { url: 'https://sabona-crimea.ru/katalog/' }); await sleep(12000);
const add = await ev(`fetch('/?wc-ajax=add_to_cart',{method:'POST',body:new URLSearchParams({product_id:'22012',quantity:'1'}),credentials:'same-origin'}).then(r=>r.json()).then(j=>Object.keys(j.fragments||{}).length+' fragments, cookie='+/woocommerce_items_in_cart=1/.test(document.cookie))`);
console.log('add_to_cart:', add);
reqs = [];
await send('Page.navigate', { url: 'https://sabona-crimea.ru/katalog/' }); await sleep(20000);
console.log('fetchCart:', await ev('xoo_wsc_params.fetchCart'), '| count in basket:', await ev(`(document.querySelector('.xoo-wsc-items-count')||{}).textContent`));
console.log('dyn:', reqs.filter((u) => /admin-ajax|wc-ajax|wp-json/.test(u)));
// убрать за собой: очистить корзину гостя
console.log('cleanup:', await ev(`(function(){var k=document.querySelector('.xoo-wsc-product[data-key]');if(!k)return 'no item';return fetch('/?wc-ajax=xoo_wsc_update_item_quantity',{method:'POST',body:new URLSearchParams({cart_key:k.getAttribute('data-key'),qty:'0'}),credentials:'same-origin'}).then(r=>r.status+' cookie='+/woocommerce_items_in_cart=1/.test(document.cookie));})()`));
await send('Network.clearBrowserCookies');
await fetch('http://127.0.0.1:9222/json/close/' + tab.id); ws.close();
