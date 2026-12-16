// QA страниц: скриншот первого экрана и всей страницы, число h1, вылезание вбок, ошибки JS.
// node shots.mjs outDir URL... (ширины 1920, 1440, 1100, 375). Нужен Chrome с CDP на 9222.
import { writeFileSync, mkdirSync } from "node:fs";

const [outDir, ...urls] = process.argv.slice(2);
mkdirSync(outDir, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function open() {
  const tab = await (
    await fetch("http://127.0.0.1:9222/json/new?about:blank", { method: "PUT" })
  ).json();
  const ws = new WebSocket(tab.webSocketDebuggerUrl);
  let id = 0;
  const pending = new Map();
  const errors = [];
  ws.onmessage = (e) => {
    const m = JSON.parse(e.data);
    if (m.id && pending.has(m.id)) {
      pending.get(m.id)(m);
      pending.delete(m.id);
    } else if (m.method === "Runtime.exceptionThrown") {
      errors.push(
        "JS " +
          (
            m.params.exceptionDetails.exception?.description ||
            m.params.exceptionDetails.text
          ).split("\n")[0],
      );
    } else if (
      m.method === "Log.entryAdded" &&
      m.params.entry.level === "error"
    ) {
      errors.push(
        "LOG " +
          m.params.entry.text.slice(0, 160) +
          " " +
          (m.params.entry.url || ""),
      );
    }
  };
  await new Promise((r) => (ws.onopen = r));
  const send = (method, params = {}) =>
    new Promise((r) => {
      const i = ++id;
      pending.set(i, r);
      ws.send(JSON.stringify({ id: i, method, params }));
    });
  const ev = async (expression) =>
    (
      await send("Runtime.evaluate", {
        returnByValue: true,
        awaitPromise: true,
        expression,
      })
    ).result.result.value;
  await send("Page.enable");
  await send("Runtime.enable");
  await send("Log.enable");
  return {
    send,
    ev,
    errors,
    close: () => fetch(`http://127.0.0.1:9222/json/close/${tab.id}`),
  };
}

for (const url of urls) {
  for (const w of (process.env.W || "1920,1440,1100,375")
    .split(",")
    .map(Number)) {
    const t = await open();
    const mobile = w < 768;
    await t.send("Emulation.setDeviceMetricsOverride", {
      width: w,
      height: mobile ? 812 : 1080,
      deviceScaleFactor: 1,
      mobile,
    });
    await t.send("Page.navigate", { url });
    await sleep(6000);
    const shot = await t.send("Page.captureScreenshot", {
      format: "jpeg",
      quality: 70,
    });
    const name = `${new URL(url).pathname.replace(/\W+/g, "_") || "home"}-${w}`;
    writeFileSync(
      `${outDir}/${name}-top.jpg`,
      Buffer.from(shot.result.data, "base64"),
    );
    const info = JSON.parse(
      await t.ev(
        `JSON.stringify({ h1: document.querySelectorAll('h1').length, over: document.documentElement.scrollWidth - innerWidth, wide: [...document.querySelectorAll('body *')].filter(e => { const r = e.getBoundingClientRect(); return r.width && r.right > innerWidth + 1 && getComputedStyle(e).position !== 'fixed'; }).slice(0, 3).map(e => e.tagName + '.' + String(e.className).split(' ')[0]) })`,
      ),
    );
    if (process.env.FULL) {
      // вся страница уменьшенной картинкой (ленивые картинки — после прокрутки)
      await t.ev(
        `(async () => { for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight * 0.7) { scrollTo(0, y); await new Promise(r => setTimeout(r, 150)); } scrollTo(0, 0); })()`,
      );
      await sleep(1500);
      const h = await t.ev("document.documentElement.scrollHeight");
      const full = await t.send("Page.captureScreenshot", {
        format: "jpeg",
        quality: 60,
        captureBeyondViewport: true,
        clip: { x: 0, y: 0, width: w, height: h, scale: w > 800 ? 0.4 : 0.8 },
      });
      writeFileSync(
        `${outDir}/${name}-full.jpg`,
        Buffer.from(full.result.data, "base64"),
      );
    }
    console.log(
      name,
      JSON.stringify(info),
      t.errors.length ? t.errors.join(" | ") : "без ошибок",
    );
    await t.close();
  }
}
process.exit(0);
