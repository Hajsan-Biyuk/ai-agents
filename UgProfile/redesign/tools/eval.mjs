// usage: node eval.mjs <url> <width> <js-expression> [mobile]
// Скриншот всей страницы через CDP (Chrome Claude, 127.0.0.1:9222) + ошибки консоли.
import { writeFileSync } from "node:fs";

const [url, width, expr, mobile] = process.argv.slice(2);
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
  if (m.method === "Log.entryAdded" && m.params.entry.level === "error") errors.push("LOG " + m.params.entry.text + " " + (m.params.entry.url || ""));
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pending.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

await send("Runtime.enable");
await send("Page.enable");
const w = Number(width);
await send("Emulation.setDeviceMetricsOverride", { width: w, height: Number(process.env.H || 1000), deviceScaleFactor: Number(process.env.DPR || 1), mobile: !!mobile });
await send("Page.navigate", { url });
await sleep(5000);
if (process.env.HOVER) {
  const pos = await send("Runtime.evaluate", { expression: `(()=>{const e=document.querySelector(${JSON.stringify(process.env.HOVER)});e.scrollIntoView({block:"center"});const b=e.getBoundingClientRect();return [b.x+b.width/2,b.y+b.height/2]})()`, returnByValue: true });
  const [x, y] = pos.result.result.value;
  await send("Input.dispatchMouseEvent", { type: "mouseMoved", x, y });
  await sleep(1200);
}
const r = await send("Runtime.evaluate", { expression: expr, returnByValue: true, awaitPromise: true });
console.log(JSON.stringify(r.result.result.value ?? r.result, null, 1));
if (process.env.SHOT) {
  await sleep(800);
  const shot = await send("Page.captureScreenshot", { format: "png" });
  (await import("node:fs")).writeFileSync(process.env.SHOT, Buffer.from(shot.result.data, "base64"));
}
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
