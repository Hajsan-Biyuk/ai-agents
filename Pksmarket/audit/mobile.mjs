// Телефон 390px в headless Chrome: ошибки консоли, горизонтальная прокрутка, запросы, скриншот первого экрана.
// node mobile.mjs <папка> <url>...
import { spawn } from "node:child_process";
import { mkdirSync, writeFileSync } from "node:fs";

const [out, ...urls] = process.argv.slice(2);
mkdirSync(out, { recursive: true });
const port = 9300 + Math.floor(Math.random() * 500);
const chrome = spawn(
  "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome",
  [
    "--headless=new",
    "--disable-gpu",
    `--remote-debugging-port=${port}`,
    `--user-data-dir=/tmp/pks-cdp-${port}`,
    "about:blank",
  ],
  { stdio: "ignore" },
);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ws;
for (let i = 0; i < 50 && !ws; i++) {
  await sleep(200);
  try {
    const t = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
    const p = t.find((x) => x.type === "page");
    if (p) ws = new WebSocket(p.webSocketDebuggerUrl);
  } catch {}
}
await new Promise((r) => ws.addEventListener("open", r));
let id = 0;
const pend = new Map();
let errors = [],
  reqs = [],
  bytes = 0,
  failed = [];
ws.addEventListener("message", (m) => {
  const d = JSON.parse(m.data);
  if (d.id && pend.has(d.id)) {
    pend.get(d.id)(d.result);
    pend.delete(d.id);
  }
  if (d.method === "Runtime.exceptionThrown")
    errors.push(
      "exc: " +
        (
          d.params.exceptionDetails.exception?.description ||
          d.params.exceptionDetails.text
        ).slice(0, 180),
    );
  if (d.method === "Runtime.consoleAPICalled" && d.params.type === "error")
    errors.push(
      "console: " +
        d.params.args
          .map((a) => a.value ?? a.description)
          .join(" ")
          .slice(0, 180),
    );
  if (d.method === "Log.entryAdded" && d.params.entry.level === "error")
    errors.push(
      "log: " +
        d.params.entry.text.slice(0, 140) +
        " " +
        (d.params.entry.url || "").slice(0, 100),
    );
  if (d.method === "Network.requestWillBeSent") reqs.push(d.params.request.url);
  if (d.method === "Network.loadingFinished")
    bytes += d.params.encodedDataLength;
  if (d.method === "Network.loadingFailed" && !d.params.canceled)
    failed.push(d.params.errorText);
  if (
    d.method === "Network.responseReceived" &&
    d.params.response.status >= 400
  )
    failed.push(
      d.params.response.status + " " + d.params.response.url.slice(0, 120),
    );
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pend.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const ev = async (e) =>
  (await send("Runtime.evaluate", { expression: e, returnByValue: true }))
    .result?.value;
await send("Runtime.enable");
await send("Log.enable");
await send("Network.enable");
await send("Page.enable");
await send("Emulation.setDeviceMetricsOverride", {
  width: 390,
  height: 844,
  deviceScaleFactor: 2,
  mobile: true,
});
await send("Emulation.setUserAgentOverride", {
  userAgent:
    "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
});
for (const [i, url] of urls.entries()) {
  errors = [];
  reqs = [];
  bytes = 0;
  failed = [];
  await send("Page.navigate", { url });
  await sleep(12000);
  const r =
    await ev(`(function(){var w=innerWidth,o=[];document.querySelectorAll('body *').forEach(function(e){var b=e.getBoundingClientRect();if(b.right>w+2&&b.width>0&&getComputedStyle(e).position!=='fixed'&&o.length<6)o.push((e.tagName+'.'+(e.className||'').toString().split(' ')[0]).slice(0,50)+' '+Math.round(b.right))});
    var small=[].filter.call(document.querySelectorAll('a,button,input,select'),function(e){var b=e.getBoundingClientRect();return b.width>0&&b.height>0&&(b.height<24||b.width<24)&&e.offsetParent}).length;
    var fs=[].filter.call(document.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]),textarea,select'),function(e){return e.offsetParent&&parseFloat(getComputedStyle(e).fontSize)<16}).length;
    return {sw:document.documentElement.scrollWidth,w:w,over:o,small:small,inputsUnder16:fs,h1:document.querySelectorAll('h1').length,city:(document.querySelector('[class*=city]')||{}).textContent}})()`);
  const s = await send("Page.captureScreenshot", {
    format: "jpeg",
    quality: 55,
  });
  writeFileSync(`${out}/m${i}.jpg`, Buffer.from(s.data, "base64"));
  console.log(
    JSON.stringify({
      url,
      requests: reqs.length,
      kb: Math.round(bytes / 1024),
      hosts: [
        ...new Set(
          reqs.map((u) => {
            try {
              return new URL(u).host;
            } catch {
              return u.slice(0, 20);
            }
          }),
        ),
      ],
      scrollWidth: r.sw,
      width: r.w,
      overflow: r.over,
      smallTargets: r.small,
      inputsUnder16px: r.inputsUnder16,
      h1: r.h1,
      city: (r.city || "").trim().slice(0, 40),
      errors: [...new Set(errors)].slice(0, 12),
      failed: [...new Set(failed)].slice(0, 12),
    }),
  );
}
ws.close();
chrome.kill();
