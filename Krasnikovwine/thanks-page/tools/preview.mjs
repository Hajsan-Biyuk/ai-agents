// usage: node preview.mjs <width> <out.png> [mobile] [url]
// Без url: на живой /privacy/ подменяет .article разметкой spasibo/index.php (вариант «заявка») + стили .kw-thanks из add_style.css — вид до заливки.
// С url (например https://krasnikovwine.ru/spasibo/) — просто снимок страницы на бою.
import { readFileSync, writeFileSync } from "node:fs";

const [width, out, mobile, url] = process.argv.slice(2);
const KW = new URL("../../", import.meta.url);
let html = "";
let css = "";
if (!url) {
  const php = readFileSync(new URL("spasibo/index.php", KW), "utf8");
  html = php
    .slice(php.indexOf("?>") + 2, php.lastIndexOf("<?php require"))
    .replace(/<\?php if \(\$isReview\): \?>[\s\S]*?<\?php else: \?>/, "")
    .replace("<?php endif; ?>", "");
  const all = readFileSync(new URL("bitrix/templates/eshop_bootstrap_v4/css/add_style.css", KW), "utf8");
  css = all.slice(all.indexOf("/* Sheer 21.12.2026: страница «Спасибо»"));
}
const t = await (await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })).json();
const ws = new WebSocket(t.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let id = 0;
const pend = new Map();
const errors = [];
ws.addEventListener("message", (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pend.has(m.id)) {
    pend.get(m.id)(m);
    pend.delete(m.id);
  }
  if (m.method === "Runtime.exceptionThrown") errors.push("EXC " + m.params.exceptionDetails.exception?.description?.split("\n")[0]);
});
const send = (method, params = {}) =>
  new Promise((r) => {
    const i = ++id;
    pend.set(i, r);
    ws.send(JSON.stringify({ id: i, method, params }));
  });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ev = async (expression) => (await send("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true })).result.result?.value;

await send("Runtime.enable");
await send("Page.enable");
await send("Emulation.setDeviceMetricsOverride", { width: Number(width), height: mobile ? 844 : 1000, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile)
  await send("Emulation.setUserAgentOverride", {
    userAgent: "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
  });
const base = url || "https://krasnikovwine.ru/privacy/";
await send("Page.navigate", { url: base + (base.includes("?") ? "&" : "?") + "kwchk=" + Date.now() });
await sleep(7000);
await ev(`void ($('.age-check').remove(), $('.cookies-modal').hide())`);
if (!url) {
  await ev(`void document.head.insertAdjacentHTML('beforeend', ${JSON.stringify("<style>" + css + "</style>")})`);
  await ev(`void (document.querySelector('.article').outerHTML = ${JSON.stringify(html)})`);
}
await sleep(800);
const info = await ev(
  `({ h1: [...document.querySelectorAll('h1')].map((h) => h.textContent.trim()), robots: document.querySelector('meta[name=robots]')?.content || null, title: document.title, back: document.getElementById('kw-thanks-back')?.href })`,
);
console.log(JSON.stringify(info));
const s = await send("Page.captureScreenshot", { format: "png" });
writeFileSync(out, Buffer.from(s.result.data, "base64"));
console.log("errors", JSON.stringify(errors));
await fetch(`http://127.0.0.1:9222/json/close/${t.id}`);
ws.close();
