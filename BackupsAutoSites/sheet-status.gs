// Apps Script таблицы «Бекапы сайтов»: принимает отчёт backup.sh и пишет статусы в колонку E по домену (колонка B).
// Установка: Расширения → Apps Script → вставить код → Развернуть → Веб-приложение (от моего имени, доступ: все).
// Адрес веб-приложения — это и есть ключ: хранится только в /opt/sheer-backup/.env.sheet (SHEET_URL).
const SHEET_ID = 909666641;

// Отчёт → { домен: { ok, text } }. Строки «✅ сайт — БД 1 МБ, файлы 2 МБ, 3 мин» и «❌ сайт — причина».
function parseReport(report) {
  const date = report.match(/Бэкап сайтов \d{4}-(\d\d)-(\d\d)/);
  if (!date) return {};
  const day = date[2] + '.' + date[1];
  const sites = {};
  for (const line of report.split('\n')) {
    const m = line.match(/^(✅|❌) (\S+) — (.*)$/);
    if (!m) continue;
    const cms = m[2].endsWith('-cms'); // gdflot.ru-cms — вторая папка того же сайта
    const name = m[2].replace(/-cms$/, '');
    const note = m[3]
      .replace(/,\s*\d+ мин$/, '')
      .replace(', файлы', ' + файлы')
      .slice(0, 200);
    const s = (sites[name] = sites[name] || { ok: true, day, parts: [] });
    s.ok = s.ok && m[1] === '✅';
    s.parts.push((cms ? 'CMS: ' : '') + note);
  }
  return sites;
}

// Новый статус. При ошибке остаётся дата последней удачной копии из старого статуса.
function statusText(site, old) {
  const text = site.day + ' — ' + site.parts.join(', ');
  if (site.ok) return '✅ ' + text + ', md5 сверен';
  const last = String(old).match(/^✅ (\d\d\.\d\d)|последняя копия (\d\d\.\d\d)/);
  return '❌ ' + text + (last ? '; последняя копия ' + (last[1] || last[2]) : '');
}

function domain(cell) {
  return String(cell)
    .trim()
    .toLowerCase()
    .replace(/^https?:\/\//, '')
    .replace(/^www\./, '')
    .replace(/\/.*$/, '');
}

function doPost(e) {
  const sites = parseReport(e.postData.contents);
  const sheet = SpreadsheetApp.getActive()
    .getSheets()
    .find((s) => s.getSheetId() === SHEET_ID);
  const rows = sheet.getRange(1, 2, sheet.getLastRow(), 4).getValues(); // B:E
  const missing = new Set(Object.keys(sites));
  rows.forEach((row, i) => {
    const name = domain(row[0]);
    if (!sites[name]) return;
    sheet.getRange(i + 1, 5).setValue(statusText(sites[name], row[3]));
    missing.delete(name);
  });
  const done = Object.keys(sites).length - missing.size;
  return ContentService.createTextOutput(
    'ok ' + done + (missing.size ? ', нет в таблице: ' + [...missing].join(', ') : ''),
  );
}
