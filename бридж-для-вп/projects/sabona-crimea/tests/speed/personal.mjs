// Этап 2: избранное и «Ранее смотрели» в браузере. node personal.mjs <url> [with|none]
// with — у посетителя 2 товара в избранном и 3 просмотренных; none — новый посетитель.
const [, , url, mode = 'with'] = process.argv;
const tab = await (await fetch('http://127.0.0.1:9222/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(tab.webSocketDebuggerUrl);
let id = 0;
const pending = new Map(), reqs = [], errs = [];
const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
ws.onmessage = (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) { pending.get(m.id)(m.result || m.error); pending.delete(m.id); return; }
  if (m.method === 'Network.requestWillBeSent') reqs.push(m.params.request.method + ' ' + m.params.request.url);
  if (m.method === 'Runtime.exceptionThrown') errs.push(m.params.exceptionDetails.exception?.description?.split('\n')[0] || m.params.exceptionDetails.text);
};
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (expr) => (await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true })).result.value;
await new Promise((r) => (ws.onopen = r));
await send('Network.enable'); await send('Runtime.enable'); await send('Page.enable');
await send('Network.clearBrowserCookies');
if (mode === 'with') {
  const fav = encodeURIComponent(JSON.stringify([{ site_id: 1, posts: [22012, 21969], groups: [{ group_id: 1, site_id: 1, group_name: 'Default List', posts: [22012, 21969] }] }]));
  await send('Network.setCookie', { name: 'simplefavorites', value: fav, url, path: '/' });
  await send('Network.setCookie', { name: 'woocommerce_recently_viewed', value: '21969%7C23253%7C22012%7C24694', url, path: '/' });
}
await send('Page.navigate', { url });
await sleep(+(process.env.WAIT || 20000));
const state = await ev(`(function(){var $=jQuery,$v=$('#sabona-viewed');
  var before=$v.find('.input-text.qty').first().val(); $v.find('.quantity-plus').first().click(); var after=$v.find('.input-text.qty').first().val();
  return {count:$('.btn-header__value').map(function(){return $(this).text()}).get(),
    mainActive:$('.btn-like .simplefavorite-button[data-postid=22012]').closest('.btn-like').map(function(){return this.className}).get(),
    btnActive:$('.simplefavorite-button.active').map(function(){return $(this).attr('data-postid')}).get(),
    viewedCards:$v.find('.item-catalog').length, viewedIds:$v.find('.simplefavorite-button').map(function(){return $(this).attr('data-postid')}).get(),
    slick:$v.find('.slider-catalog').hasClass('slick-initialized'), qty:[before,after],
    rv:decodeURIComponent((document.cookie.match(/woocommerce_recently_viewed=([^;]*)/)||[])[1]||'')};})()`);
console.log(JSON.stringify({ url, mode, state, viewedReq: reqs.filter((u) => /sabona_viewed|mock-viewed/.test(u)), errs: errs.filter((e) => !/recaptcha|settings/.test(e)) }, null, 1));
await send('Network.clearBrowserCookies');
await fetch('http://127.0.0.1:9222/json/close/' + tab.id);
ws.close();
