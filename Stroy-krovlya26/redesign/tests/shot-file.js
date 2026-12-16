// node shot-file.js <url> <width> <out.png> [js-before-shot]
const fs = require('fs');
const [url, w, out, js] = process.argv.slice(2);
const cdp = 'http://127.0.0.1:9444';
(async () => {
	const tab = await (await fetch(cdp + '/json/new?about:blank', { method: 'PUT' })).json();
	const ws = new WebSocket(tab.webSocketDebuggerUrl);
	let id = 0; const wait = {};
	const send = (method, params = {}) => new Promise(r => { const i = ++id; wait[i] = r; ws.send(JSON.stringify({ id: i, method, params })); });
	ws.onmessage = e => { const m = JSON.parse(e.data); if (m.id && wait[m.id]) { wait[m.id](m.result || m); delete wait[m.id]; } };
	await new Promise(r => ws.onopen = r);
	const width = +w;
	await send('Emulation.setDeviceMetricsOverride', { width, height: width < 768 ? 844 : 900, deviceScaleFactor: 1, mobile: width < 768 });
	await send('Page.enable'); await send('Runtime.enable');
	await send('Page.navigate', { url });
	await new Promise(r => setTimeout(r, 4000));
	// lazy-картинки — грузим сразу, чтобы попали в снимок
	await send('Runtime.evaluate', { expression: "document.querySelectorAll('img[loading=lazy]').forEach(i=>i.loading='eager')" });
	await new Promise(r => setTimeout(r, 2000));
	let clip;
	if (js) {
		const res = await send('Runtime.evaluate', { expression: js, returnByValue: true, awaitPromise: true });
		console.log(JSON.stringify(res.result ? res.result.value : res));
		await new Promise(r => setTimeout(r, 1200));
	}
	const m = await send('Page.getLayoutMetrics');
	const h = js ? (width < 768 ? 844 : 900) : Math.min(Math.ceil(m.cssContentSize.height), 16000);
	const s = await send('Page.captureScreenshot', { format: 'png', clip: { x: 0, y: 0, width, height: h, scale: 1 }, captureBeyondViewport: !js });
	fs.writeFileSync(out, Buffer.from(s.data, 'base64'));
	console.log('height', h);
	await fetch(cdp + '/json/close/' + tab.id);
	process.exit(0);
})().catch(e => { console.error(e); process.exit(1); });
