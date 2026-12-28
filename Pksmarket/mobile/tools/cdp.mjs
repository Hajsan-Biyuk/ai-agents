// Общий помощник: свой headless Chrome (порт 9455, профиль /tmp/pks-mob-chrome) для проверки мобильной версии.
// Метрика и чат Б24 заблокированы, чтобы не портить статистику.
import { spawn } from "node:child_process";
import { writeFileSync } from "node:fs";
const PORT = 9455;
export const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function up() {
  try {
    return (await fetch(`http://127.0.0.1:${PORT}/json/version`)).ok;
  } catch {
    return false;
  }
}
export async function open({
  width = 390,
  height = 844,
  mobile = true,
  scale = 2,
  block = [],
} = {}) {
  if (!(await up())) {
    spawn(
      "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome",
      [
        "--headless=new",
        "--disable-gpu",
        `--remote-debugging-port=${PORT}`,
        "--user-data-dir=/tmp/pks-mob-chrome",
        "about:blank",
      ],
      { stdio: "ignore", detached: true },
    ).unref();
    for (let i = 0; i < 50 && !(await up()); i++) await sleep(200);
  }
  const t = await (
    await fetch(`http://127.0.0.1:${PORT}/json/new?about:blank`, {
      method: "PUT",
    })
  ).json();
  const ws = new WebSocket(t.webSocketDebuggerUrl);
  await new Promise((r) => ws.addEventListener("open", r, { once: true }));
  let id = 0;
  const pend = new Map();
  const errors = [];
  const requests = [];
  const subs = [];
  ws.addEventListener("message", (e) => {
    const m = JSON.parse(e.data);
    if (m.id) {
      pend.get(m.id)?.(m);
      pend.delete(m.id);
    }
    if (m.method === "Runtime.exceptionThrown")
      errors.push(
        (
          m.params.exceptionDetails.exception?.description ||
          m.params.exceptionDetails.text
        ).slice(0, 300),
      );
    if (m.method === "Network.requestWillBeSent")
      requests.push(m.params.request.url);
    if (
      m.method === "Network.responseReceived" &&
      m.params.response.status >= 400
    )
      errors.push(
        m.params.response.status + " " + m.params.response.url.slice(0, 160),
      );
    subs.forEach((f) => f(m));
  });
  const send = (method, params = {}) =>
    new Promise((r) => {
      const i = ++id;
      pend.set(i, r);
      ws.send(JSON.stringify({ id: i, method, params }));
    });
  const ev = async (x) => {
    const r = await send("Runtime.evaluate", {
      expression: x,
      returnByValue: true,
      awaitPromise: true,
    });
    if (r.error) throw new Error(JSON.stringify(r.error));
    if (r.result.exceptionDetails)
      throw new Error(
        r.result.exceptionDetails.exception?.description ||
          JSON.stringify(r.result.exceptionDetails),
      );
    return r.result.result.value;
  };
  await send("Runtime.enable");
  await send("Page.enable");
  await send("Network.enable");
  await send("Network.setBlockedURLs", {
    urls: ["*mc.yandex.ru*", "*bitrix24*", ...block],
  });
  await send("Emulation.setDeviceMetricsOverride", {
    width,
    height,
    deviceScaleFactor: scale,
    mobile,
  });
  if (mobile) {
    await send("Emulation.setTouchEmulationEnabled", { enabled: true });
    await send("Emulation.setUserAgentOverride", {
      userAgent:
        "Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1",
    });
  }
  await send("Page.addScriptToEvaluateOnNewDocument", {
    source:
      "try{localStorage.setItem('pks_show_cookies','true')}catch(e){};document.cookie='show_dropdown_city=shows;path=/'",
  });
  const go = async (url, wait = 1500) => {
    const loaded = new Promise((r) => {
      const f = (m) => {
        if (m.method === "Page.loadEventFired") {
          subs.splice(subs.indexOf(f), 1);
          r();
        }
      };
      subs.push(f);
    });
    await send("Page.navigate", { url });
    await Promise.race([loaded, sleep(20000)]);
    await sleep(wait);
  };
  const shot = async (file, full = false) => {
    const p = { format: "png" };
    if (full) {
      const { result } = await send("Page.getLayoutMetrics");
      const s = result.cssContentSize;
      p.captureBeyondViewport = true;
      p.clip = {
        x: 0,
        y: 0,
        width: s.width,
        height: Math.min(s.height, 9000),
        scale: 1,
      };
    }
    writeFileSync(
      file,
      Buffer.from(
        (await send("Page.captureScreenshot", p)).result.data,
        "base64",
      ),
    );
  };
  const close = async () => {
    await fetch(`http://127.0.0.1:${PORT}/json/close/${t.id}`);
    ws.close();
  };
  return { send, ev, go, shot, close, errors, requests, subs };
}
