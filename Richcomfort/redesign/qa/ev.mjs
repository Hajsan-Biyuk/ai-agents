// node ev.mjs URL W H "выражение" [mobile] — открыть страницу и вывести результат выражения (Chrome CDP 9222)
const [url, w, h, expr, mobile = "0"] = process.argv.slice(2);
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
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
await send("Page.enable");
await send("Runtime.enable");
await send("Emulation.setDeviceMetricsOverride", {
  width: +w,
  height: +h,
  deviceScaleFactor: 1,
  mobile: mobile === "1",
});
await send("Page.navigate", { url });
await sleep(6000);
const r = await send("Runtime.evaluate", {
  returnByValue: true,
  awaitPromise: true,
  expression: expr,
});
console.log(
  typeof r.result.result.value === "string"
    ? r.result.result.value
    : JSON.stringify(r.result.result.value ?? r.result, null, 1),
);
await fetch("http://127.0.0.1:9222/json/close/" + t.id);
process.exit(0);
