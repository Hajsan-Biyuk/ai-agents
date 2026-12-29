// Проверка sheet-status.gs без Google: node test-sheet-status.mjs
import assert from 'node:assert';
import { readFileSync } from 'node:fs';

const rows = [
  ['Домен', '', '', 'Бекап статус'],
  ['www.grlight.ru', '', '', '✅ 15.12 — БД 1 МБ'],
  ['https://richcomfort.ru/', '', '', 'первый бэкап в вс 03.01'],
  ['prompotok.com', '', '', '✅ 28.12 — БД 1 МБ + файлы 947 МБ, md5 сверен'],
  ['gdflot.ru', '', '', ''],
  ['atriumceramic.ru', '', '', 'пропуск'],
];
const sheet = {
  getSheetId: () => 909666641,
  getLastRow: () => rows.length,
  getRange: (r, c) => ({
    getValues: () => rows.map((x) => [...x]),
    setValue: (v) => {
      assert.equal(c, 5);
      rows[r - 1][3] = v;
    },
  }),
};
const code = readFileSync(new URL('./sheet-status.gs', import.meta.url), 'utf8');
const doPost = new Function('SpreadsheetApp', 'ContentService', `${code}; return doPost;`)(
  { getActive: () => ({ getSheets: () => [sheet] }) },
  { createTextOutput: (t) => t },
);
const post = (t) => doPost({ postData: { contents: t } });

const out = post(`⚠️ Бэкап сайтов 2027-01-03: ошибок 1 из 6

✅ grlight.ru — БД 1 МБ, файлы 1545 МБ, 2 мин
✅ richcomfort.ru — БД 18 МБ, файлы 25000 МБ, 35 мин
❌ prompotok.com — ошибка дампа БД: Host key verification failed.
✅ gdflot.ru — файлы 39 МБ, 0 мин
✅ gdflot.ru-cms — файлы 159 МБ, 0 мин
✅ новый.рф — файлы 1 МБ, 0 мин

Подробности: /var/log/sheer-backup/2027-01-03.log на VPS`);
assert.equal(out, 'ok 4, нет в таблице: новый.рф');
assert.deepEqual(
  rows.slice(1).map((r) => r[3]),
  [
    '✅ 03.01 — БД 1 МБ + файлы 1545 МБ, md5 сверен',
    '✅ 03.01 — БД 18 МБ + файлы 25000 МБ, md5 сверен',
    '❌ 03.01 — ошибка дампа БД: Host key verification failed.; последняя копия 28.12',
    '✅ 03.01 — файлы 39 МБ, CMS: файлы 159 МБ, md5 сверен',
    'пропуск',
  ],
);
// вторая неудача подряд — дата последней копии не теряется
post('⚠️ Бэкап сайтов 2027-01-10: ошибок 1 из 1\n\n❌ prompotok.com — нет связи');
assert.equal(rows[3][3], '❌ 10.01 — нет связи; последняя копия 28.12');
assert.equal(post('мусор'), 'ok 0');
console.log('ok');
