// usage: node preview.mjs <url> <width> <out.png> [mobile]
// shot.mjs + подстановка work/.../css/ny.css в живую страницу (картинки data:), на сервере ничего не меняется.
import { readFileSync, writeFileSync } from "node:fs";
const root = new URL("../work/local/templates/pks/", import.meta.url);
let css = readFileSync(new URL("css/ny.css", root), "utf8");
for (const f of ["ng-corner", "ng-branch", "ng-garland"])
  css = css.replace(
    `../img/ny/${f}.webp`,
    "data:image/webp;base64," +
      readFileSync(new URL(`img/ny/${f}.webp`, root)).toString("base64"),
  );
const inject = `(()=>{const s=document.createElement('style');s.textContent=${JSON.stringify(css)};document.head.appendChild(s);document.cookie='cookie_agree=1;path=/'})()`;

const [url, width, out, mobile] = process.argv.slice(2);
const target = await (
  await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })
).json();
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pending = new Map();
ws.addEventListener("message", (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) (pending.get(m.id)(m), pending.delete(m.id));
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pending.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const w = Number(width),
  vh = mobile ? 844 : 900;
await send("Page.enable");
await send("Emulation.setDeviceMetricsOverride", {
  width: w,
  height: vh,
  deviceScaleFactor: 1,
  mobile: !!mobile,
});
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent:
      "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
await send("Page.navigate", { url });
await sleep(6000);
if (!process.env.NOINJECT) await send("Runtime.evaluate", { expression: inject });
await sleep(800);
const ev = async (x) =>
  (await send("Runtime.evaluate", { expression: x, returnByValue: true }))
    .result.result.value;
const shot = async (name) =>
  writeFileSync(
    out.replace(".png", `-${name}.png`),
    Buffer.from(
      (await send("Page.captureScreenshot", { format: "png" })).result.data,
      "base64",
    ),
  );
await shot("top");
await ev("window.scrollTo(0, 900), 0");
await sleep(600);
await shot("scroll");
await ev("window.scrollTo(0, document.documentElement.scrollHeight), 0");
await sleep(800);
await shot("bottom");
console.log(
  JSON.stringify({
    overflowX: await ev("document.documentElement.scrollWidth - innerWidth"),
  }),
);
await fetch(`http://127.0.0.1:9222/json/close/${target.id}`);
ws.close();
