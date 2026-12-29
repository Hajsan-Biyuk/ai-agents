import { SLOTS } from './exercises.js';
import { TECH } from './technique.js';
import { animateFigs, figSvg } from './figures.js';

// Вид упражнений: фото (по умолчанию) или схема-иллюстрация; выбор хранится на устройстве.
let media = localStorage.getItem('forma.media') === 'fig' ? 'fig' : 'photo';
const pic = (id, area = 'card', alt = '') =>
  media === 'fig'
    ? figSvg(id, area)
    : `<img src="img/${id}/0.webp" alt="${alt}" loading="lazy">${area === 'thumb' ? '' : `<img src="img/${id}/1.webp" alt="" loading="lazy">`}`;
import {
  GOALS,
  GROUPS,
  LEVELS,
  LIMITS,
  PHASES,
  PRIO,
  buildPlan,
  dose,
  e1rm,
  isBar,
  isDb,
  isPlyo,
  metrics,
  phase,
  suggest,
  validBackup,
  validProfile,
  validSplit,
  WD,
  preset,
  plates,
  warmup,
} from './plan.js';

const KEY = 'forma.v1';
// shortcut: реквизиты — заглушка, заменить вместе с privacy-policy/ и soglasie-…/ когда заказчик пришлёт
const OPERATOR = '[Наименование оператора], ИНН [ИНН]';
const footer = () => `<footer class="foot"><p>© ${new Date().getFullYear()} ${OPERATOR}</p>
  <p><a href="privacy-policy/">Политика конфиденциальности</a> · <a href="soglasie-na-obrabotku-personalnyh-dannyh/">Согласие на обработку персональных данных</a></p></footer>`;
const WEEK = 7 * 864e5;
const NAME = Object.fromEntries(Object.values(SLOTS).flatMap((s) => s.list.map(([id, ru]) => [id, ru])));
const STEPS = [
  {
    k: 'sex',
    q: 'Кто тренируется?',
    opts: [
      ['m', 'Мужчина', '♂'],
      ['f', 'Женщина', '♀'],
    ],
  },
  {
    q: 'Параметры тела',
    nums: [
      ['age', 'Возраст', 'лет', 14, 80, 1],
      ['height', 'Рост', 'см', 120, 230, 1],
      ['weight', 'Вес', 'кг', 35, 250, 0.1],
    ],
  },
  {
    k: 'goal',
    q: 'Какая цель?',
    opts: [
      ['cut', 'Похудеть', 'Сжечь жир и сохранить мышцы'],
      ['mass', 'Набрать мышцы', 'Сила, объём, рельеф'],
    ],
  },
  {
    k: 'prio',
    q: 'На чём сделать акцент?',
    opts: [
      ['', 'Без акцента', 'Всё тело равномерно'],
      ['glutes', 'Ягодицы', '+1 упражнение в дни ног и всего тела'],
      ['chest', 'Грудь', '+1 упражнение в дни верха'],
      ['back', 'Спина', '+1 упражнение в дни верха'],
      ['delts', 'Плечи', '+1 упражнение в дни верха'],
    ],
  },
  {
    k: 'level',
    q: 'Опыт в зале',
    opts: [
      [0, 'Новичок', 'До 6 месяцев: тренажёры и гантели'],
      [1, 'Средний', 'От 6 месяцев до 2 лет: базовые со штангой'],
      [2, 'Опытный', 'Больше 2 лет: становая, подтягивания, больше объёма'],
    ],
  },
  {
    k: 'days',
    q: 'Сколько дней в неделю?',
    opts: [
      [2, '2 дня', 'Всё тело'],
      [3, '3 дня', 'Всё тело A / B / C'],
      [4, '4 дня', 'Верх / низ'],
      [5, '5 дней', 'Жим / тяга / ноги + верх / низ'],
      [6, '6 дней', 'Жим / тяга / ноги × 2'],
    ],
  },
  {
    k: 'mode',
    q: 'Как распределить мышцы по дням?',
    opts: [
      ['auto', 'Автоматически', 'Схема под ваш опыт и число дней'],
      ['custom', 'Выбрать самому', 'Например: Пн — грудь и трицепс, Ср — спина и бицепс, Пт — ноги и плечи'],
    ],
  },
  {
    split: true,
    q: 'Группы мышц по дням',
    sub: 'Для каждой тренировки — день недели и 1–4 группы. Крупные мышцы идут первыми и получают больше упражнений.',
  },
  {
    k: 'time',
    q: 'Сколько времени на тренировку?',
    opts: [
      [45, '45 минут', 'До 4 упражнений'],
      [60, '60 минут', 'До 6 упражнений'],
      [90, '90 минут', 'До 7 упражнений'],
    ],
  },
  {
    k: 'limits',
    multi: true,
    q: 'Есть ограничения?',
    sub: 'Отметьте, что беспокоит, — уберём рискованные упражнения. Если ничего — просто соберите программу.',
    opts: [
      ['k', 'Колени', 'Без выпадов, приседов и разгибаний ног'],
      ['b', 'Поясница', 'Без осевой нагрузки и тяг в наклоне'],
      ['s', 'Плечи', 'Без жимов над головой, брусьев и разводок'],
    ],
  },
];
const NUM = ['level', 'days', 'time'];

const S = load();
const app = document.getElementById('app');
const timerEl = document.getElementById('timer');
const sheet = document.getElementById('sheet');
let view = S.p ? (S.run ? 'run' : 'plan') : 'form';
let step = 0;
let draft = {
  sex: 'm',
  age: 30,
  height: 175,
  weight: 75,
  goal: 'mass',
  prio: '',
  level: 0,
  days: 3,
  time: 60,
  limits: [],
  mode: 'auto',
  ...copyP(),
};
let plan = [];
let week = 1;
let day = 0;
let cur = 0; // упражнение в режиме тренировки
let last = null; // итог последней тренировки
let story = null; // картинка для сторис
let tId;

// черновик анкеты из сохранённой: сплит копируем, чтобы правки не трогали S.p до «Собрать программу»
function copyP() {
  return S.p
    ? { ...S.p, split: S.p.split?.map((x) => ({ wd: x.wd, g: [...x.g] })), mode: S.p.split ? 'custom' : 'auto' }
    : {};
}

// v1 хранил замену сдвигом-числом, сейчас — id упражнения
function dropOldSwaps(s) {
  if (s?.swaps && typeof s.swaps === 'object')
    for (const k in s.swaps) if (typeof s.swaps[k] !== 'string') delete s.swaps[k];
}

function load() {
  try {
    const s = { log: {}, swaps: {}, mods: {}, ...JSON.parse(localStorage.getItem(KEY)) };
    if (!validProfile(s.p)) delete s.p; // испорченная анкета — пройти заново, журнал сохраняем
    dropOldSwaps(s);
    return s;
  } catch {
    return { log: {}, swaps: {}, mods: {} };
  }
}
const save = () => localStorage.setItem(KEY, JSON.stringify(S));
const todayWd = () => (new Date().getDay() + 6) % 7;
const curWeek = () => Math.max(1, Math.floor((Date.now() - S.start) / WEEK) + 1);
const ord = (e) => e.wk * 10 + e.d;
const topOf = (ds) => parseInt(ds.reps.split('–')[1], 10) || '';
const bestOf = (e) => Math.max(...e.sets.filter((s) => s?.ok && s.w > 0).map((s) => s.w));
const topSet = (e) =>
  e?.sets
    .filter((s) => s?.ok && s.w > 0 && s.r > 0)
    .reduce((a, s) => (!a || e1rm(s.w, s.r) > e1rm(a.w, a.r) ? s : a), null);
const best1rm = (list) => Math.max(0, ...list.map((e) => topSet(e)).map((s) => (s ? e1rm(s.w, s.r) : 0)));
const today = () => new Date().toLocaleDateString('sv'); // ГГГГ-ММ-ДД по местному времени
const ddmm = (iso) => iso.slice(8, 10) + '.' + iso.slice(5, 7);
const mins = (ms) => `${Math.max(1, Math.round(ms / 6e4))} мин`;
const tons = (kg) => (kg >= 1000 ? `${(kg / 1000).toFixed(1).replace('.', ',')} т` : `${kg} кг`);
const clock = () => {
  const t = Math.floor((Date.now() - S.run.start) / 1000);
  const h = Math.floor(t / 3600);
  const mm = String(Math.floor((t % 3600) / 60)).padStart(h ? 2 : 1, '0');
  return `${h ? h + ':' : ''}${mm}:${String(t % 60).padStart(2, '0')}`;
};

function open() {
  plan = buildPlan(S.p, S.swaps, S.mods);
  week = curWeek();
  if (S.run && plan[S.run.d]) {
    ({ wk: week, d: day } = S.run);
    cur = Math.max(
      0,
      plan[day].items.findIndex((it) => !isDone(it)),
    );
    return;
  }
  delete S.run;
  pickDay();
}

// пропущенная тренировка не сгорает: открываем первую несделанную на этой неделе
const wdOf = (d) => S.moves?.[`${week}-${d}`] ?? plan[d].wd; // день недели с учётом переноса
function pickDay() {
  const byDay = plan.map((_, d) => d).sort((a, b) => wdOf(a) - wdOf(b));
  const i = byDay.find((d) => progress(d) < 1);
  const c = byDay.find((d) => wdOf(d) >= todayWd());
  day = i ?? c ?? 0;
}

const entry = (id) => S.log[id]?.find((e) => e.wk === week && e.d === day);
function entryFor(id) {
  let e = entry(id);
  if (!e) (S.log[id] ||= []).push((e = { wk: week, d: day, date: today(), sets: [] }));
  return e;
}
const prevs = (id) =>
  (S.log[id] || [])
    .filter((e) => ord(e) < week * 10 + day && e.sets.some((s) => s?.ok))
    .sort((a, b) => ord(a) - ord(b));

function isDone(it, d = day) {
  const e = S.log[it.id]?.find((x) => x.wk === week && x.d === d);
  return !!e && e.sets.slice(0, dose(it, S.p, week).sets).filter((s) => s?.ok).length >= dose(it, S.p, week).sets;
}

function progress(d) {
  let all = 0;
  let ok = 0;
  for (const it of plan[d].items) {
    const n = dose(it, S.p, week).sets;
    const e = S.log[it.id]?.find((x) => x.wk === week && x.d === d);
    all += n;
    ok += e ? e.sets.slice(0, n).filter((s) => s?.ok).length : 0;
  }
  return all ? ok / all : 0;
}

/* ---------- Анкета ---------- */
function formView() {
  const s = STEPS[step];
  const body = s.split
    ? splitEditor()
    : s.multi
      ? `<div class="opts">${s.opts
          .map(
            ([
              v,
              t,
              sub,
            ]) => `<button class="opt ${draft.limits.includes(v) ? 'on' : ''}" data-act="limit" data-v="${v}" aria-pressed="${draft.limits.includes(v)}">
            <b>${t}</b><small>${sub}</small></button>`,
          )
          .join('')}</div><button class="cta" data-act="finish">Собрать программу</button>`
      : s.nums
        ? `<form class="nums">${s.nums
            .map(
              ([k, l, u, min, max, st]) => `<label class="num"><span>${l}</span>
            <input name="${k}" type="number" inputmode="decimal" min="${min}" max="${max}" step="${st}" value="${draft[k]}" required>
            <em>${u}</em></label>`,
            )
            .join('')}<button class="cta">Далее</button></form>`
        : `<div class="opts opts-${s.k}">${s.opts
            .map(
              ([v, t, sub]) => `<button class="opt ${draft[s.k] === v ? 'on' : ''}" data-act="pick" data-v="${v}">
            <b>${t}</b><small>${sub}</small></button>`,
            )
            .join('')}</div>`;
  return `<main class="wrap wizard">
    <header class="top"><div class="logo">FORMA<i>.</i></div>
      ${S.p ? '<button class="ghost" data-act="go" data-v="plan">Отмена</button>' : ''}</header>
    <div class="bar"><i style="--p:${(step + 1) / STEPS.length}"></i></div>
    ${step === 0 && !S.p ? '<p class="hero-line">Персональная программа в зал <span>за 30 секунд</span></p>' : ''}
    <p class="eyebrow">Шаг ${step + 1} из ${STEPS.length}</p>
    <h1 class="q">${s.q}</h1>
    ${s.sub ? `<p class="sub">${s.sub}</p>` : ''}
    ${body}
    ${step ? '<button class="back" data-act="back">← Назад</button>' : ''}
    ${footer()}
  </main>`;
}

function splitEditor() {
  const sp = draft.split;
  const used = new Set(sp.flatMap((x) => x.g));
  const miss = Object.keys(GROUPS)
    .filter((k) => !used.has(k))
    .map((k) => GROUPS[k][0].toLowerCase());
  return `<div class="split">${sp
    .map(
      (row, i) => `<section class="srow"><p class="eyebrow">Тренировка ${i + 1}</p>
      <div class="wds" role="group" aria-label="День недели, тренировка ${i + 1}">${WD.map(
        (w, j) =>
          `<button class="wd ${row.wd === j ? 'on' : ''}" data-act="wd" data-i="${i}" data-v="${j}" aria-pressed="${row.wd === j}">${w}</button>`,
      ).join('')}</div>
      <div class="gchips" role="group" aria-label="Группы мышц, тренировка ${i + 1}">${Object.entries(GROUPS)
        .map(([k, [name]]) => {
          const on = row.g.includes(k);
          return `<button class="gchip ${on ? 'on' : ''}" data-act="grp" data-i="${i}" data-v="${k}" aria-pressed="${on}" ${
            !on && row.g.length >= 4 ? 'disabled' : ''
          }>${name}</button>`;
        })
        .join('')}</div>
      ${row.g.length ? '' : '<p class="warn">Выберите хотя бы одну группу</p>'}</section>`,
    )
    .join('')}</div>
    ${miss.length ? `<p class="hint">За неделю не тренируются: ${miss.join(', ')}</p>` : ''}
    <button class="cta" data-act="split-next" ${validSplit(sp, draft.days) ? '' : 'disabled'}>Далее</button>`;
}

function finish() {
  const { mode, ...p } = draft;
  if (mode === 'custom') p.split = p.split.slice().sort((a, b) => a.wd - b.wd);
  else delete p.split;
  S.p = p;
  S.swaps = {}; // индексы дней меняются вместе с анкетой
  S.mods = {};
  delete S.moves; // дни недели могли поменяться
  delete S.run;
  if (!S.start) {
    const d = new Date();
    d.setHours(0, 0, 0, 0);
    d.setDate(d.getDate() - todayWd());
    S.start = +d;
  }
  save();
  navigator.storage?.persist?.(); // просим браузер не чистить данные при нехватке места
  open();
  go('plan');
}

/* ---------- Программа ---------- */
const ICON = {
  user: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>',
};

// кольцо прогресса тренировки дня
function ring(p) {
  const c = r1(2 * Math.PI * 34);
  return `<svg class="ring" viewBox="0 0 80 80" aria-hidden="true"><circle cx="40" cy="40" r="34"/>
    <circle class="fg" cx="40" cy="40" r="34" stroke-dasharray="${c}" stroke-dashoffset="${r1(c * (1 - p))}"/></svg>`;
}

function planView() {
  const p = S.p;
  const m = metrics(p);
  const ph = phase(week);
  const d = plan[day];
  const mins = d.items.reduce((t, it) => {
    const ds = dose(it, p, week);
    return t + (it.slot === 'cardio' ? parseInt(ds.reps, 10) : (ds.sets * (45 + ds.rest)) / 60);
  }, 0);
  const pr = progress(day);
  const now = week === curWeek();
  const monday = S.start + (week - 1) * WEEK;
  const byWd = Object.fromEntries(plan.map((_, i) => [wdOf(i), i]));
  return `<main class="wrap">
    <header class="top"><div class="logo">FORMA<i>.</i></div>
      <button class="iconbtn" data-act="edit" aria-label="Анкета и настройки">${ICON.user}</button></header>

    <section class="greet">
      <p class="eyebrow">${LEVELS[p.level]} · ${p.days} ${p.days < 5 ? 'тренировки' : 'тренировок'} в неделю · ${p.time || 90} мин${
        p.prio ? ` · акцент: ${PRIO[p.prio][0].toLowerCase()}` : ''
      }${p.limits?.length ? ` · без нагрузки: ${p.limits.map((c) => LIMITS[c].toLowerCase()).join(', ')}` : ''}</p>
      <h1>${GOALS[p.goal]}</h1>
    </section>

    <nav class="cal" aria-label="Неделя">${WD.map((w, j) => {
      const i = byWd[j];
      const date = new Date(monday + j * 864e5).getDate();
      const today = now && j === todayWd() ? 'now' : '';
      if (i === undefined) return `<div class="cd rest ${today}"><small>${w}</small><b>${date}</b><i></i></div>`;
      const pp = progress(i);
      return `<button class="cd ${i === day ? 'on' : ''} ${pp >= 1 ? 'ok' : ''} ${today}" data-act="day" data-v="${i}"
        aria-label="${w}, ${plan[i].title}${pp >= 1 ? ', выполнено' : ''}"><small>${w}</small><b>${date}</b><i style="--p:${pp}"></i></button>`;
    }).join('')}</nav>

    <section class="today">
      <div class="today-top">
        <div>
          <p class="eyebrow">${WD[wdOf(day)]}${now && wdOf(day) === todayWd() ? ' · сегодня' : ''} · тренировка ${day + 1} из ${plan.length}</p>
          <h2>${d.title}</h2>
          <p class="today-meta">${d.items.length} упражнений · ~${Math.round(mins / 5) * 5} мин</p>
        </div>
        <div class="ringbox" role="img" aria-label="Выполнено ${Math.round(pr * 100)}%">${ring(pr)}<b>${Math.round(pr * 100)}<small>%</small></b></div>
      </div>
      <button class="cta start" data-act="start">${
        S.run ? `Продолжить · <span data-clock>${clock()}</span>` : 'Начать тренировку'
      }</button>
      <label class="move"><span>Перенести</span><select data-move aria-label="Перенести тренировку на другой день этой недели">${WD.map(
        (w, j) =>
          `<option value="${j}" ${j === wdOf(day) ? 'selected' : ''} ${byWd[j] !== undefined && byWd[j] !== day ? 'disabled' : ''}>${w}, ${new Date(monday + j * 864e5).getDate()}</option>`,
      ).join('')}</select></label>
      <button class="link" data-act="edit-split">Настроить группы мышц по дням</button>
    </section>

    <section class="weekbar">
      <button class="arrow" data-act="week" data-v="-1" ${week <= 1 ? 'disabled' : ''} aria-label="Предыдущая неделя">‹</button>
      <div>
        <p class="eyebrow">Неделя ${week}${now ? ' · текущая' : ''} · тренировок ${
          (S.sessions || []).filter((x) => x.wk === week).length
        } из ${p.days}</p>
        <b>${ph.name}</b><p>${ph.note}</p>
        <div class="cycle">${PHASES.map((x, i) => `<i class="${i === (week - 1) % 4 ? 'on' : ''}" title="${x.name}"></i>`).join('')}</div>
      </div>
      <button class="arrow" data-act="week" data-v="1" aria-label="Следующая неделя">›</button>
    </section>

    <div class="stats">
      <div><b>${m.kcal}</b><span>ккал в день</span></div>
      <div><b>${m.protein}<small> г</small></b><span>белок</span></div>
      <div><b>${m.fat}<small>/</small>${m.carbs}</b><span>жиры / углеводы, г</span></div>
      <div><b>${m.bmi}</b><span>ИМТ · ${m.label}</span></div>
    </div>

    <div class="dayhead">
      <div class="dayhead-top">
        <h2>Упражнения</h2>
        <div class="seg" role="group" aria-label="Вид упражнений">${[
          ['photo', 'Фото'],
          ['fig', 'Схема'],
        ]
          .map(([v, t]) => `<button data-act="media" data-v="${v}" aria-pressed="${media === v}">${t}</button>`)
          .join('')}</div>
      </div>
      <p class="warm">Разминка: 5–7 минут кардио, затем разминочные подходы — они указаны в карточке</p>
    </div>

    <section class="list">${d.items.map(card).join('')}</section>
    <div class="dayfoot">
      <button class="addex" data-act="add-ex">+ Добавить упражнение</button>
      ${hiddenCount() ? `<button class="link" data-act="unhide">Убрано из дня: ${hiddenCount()} · вернуть</button>` : ''}
    </div>

    <p class="note">Программа носит информационный характер и не заменяет консультацию врача и тренера.
      При болях, травмах и хронических заболеваниях — сначала к врачу.</p>
    ${footer()}
  </main>`;
}

function card(it, i) {
  const ds = dose(it, S.p, week);
  const sg = suggest(prevs(it.id), it, ds, week);
  const e = entry(it.id);
  const tech = TECH[it.id];
  const sets = Array.from({ length: ds.sets }, (_, k) => e?.sets[k] || {});
  const cardio = it.slot === 'cardio';
  const rows = cardio
    ? `<button class="chk wide ${sets[0].ok ? 'ok' : ''}" data-act="set" data-k="${it.key}" data-i="0" aria-pressed="${!!sets[0].ok}">
        ${sets[0].ok ? '✓ Сделано' : 'Отметить'}</button>`
    : sets
        .map(
          (s, k) => `<div class="set ${s.ok ? 'ok' : ''}">
          <button class="chk" data-act="set" data-k="${it.key}" data-i="${k}" aria-pressed="${!!s.ok}" aria-label="Подход ${k + 1}">${s.ok ? '✓' : k + 1}</button>
          <label><input data-k="${it.key}" data-i="${k}" data-f="w" type="number" inputmode="decimal" step="0.5" min="0" max="500"
            value="${s.w ?? ''}" placeholder="${sg.w ?? '—'}" aria-label="Вес${isDb(it.id) ? ' одной гантели' : ''}, подход ${k + 1}"><span>кг</span></label>
          <label><input data-k="${it.key}" data-i="${k}" data-f="r" type="number" inputmode="numeric" min="0" max="100"
            value="${s.r ?? ''}" placeholder="${topOf(ds)}" aria-label="Повторы, подход ${k + 1}"><span>повт</span></label>
        </div>`,
        )
        .join('');
  const done = sets.every((s) => s.ok);
  const w = sets[0].w ?? sg.w;
  const bar = isBar(it.id) ? S.p.bar || 20 : 0;
  const wu = it.base && w && !isPlyo(it.id) ? warmup(w, bar) : [];
  const pl = bar && w > bar ? plates(w, bar) : null;
  return `<article class="ex ${done ? 'done' : ''}">
    <div class="media">${pic(it.id, 'card', it.ru)}
      <span class="n">${String(i + 1).padStart(2, '0')}</span>
      <div class="ov">
        <div class="chips"><span class="chip">${it.muscle}</span>${it.prio ? '<span class="chip acc">Акцент</span>' : ''}</div>
        <h3><button class="exname" data-act="ex" data-v="${it.id}">${it.ru}</button></h3>
        <p class="dose"><b>${cardio ? ds.reps : `${ds.sets} × ${ds.reps}`}</b>${ds.rest ? ` · отдых ${fmt(ds.rest)}` : ''}</p>
      </div></div>
    <div class="body">
      <div class="meta">
        ${it.alts.length > 1 ? `<button class="swap" data-act="swap" data-k="${it.key}">⇄ Заменить</button>` : ''}
        <button class="swap tunebtn" data-act="tune" data-k="${it.key}" aria-label="Настроить: ${it.ru}">⚙ Настроить</button></div>
      ${it.edit ? '<p class="extra"><b>Свои подходы и повторы</b></p>' : ''}
      <p class="tip">${sg.text}</p>
      ${wu.length ? `<p class="extra"><b>Разминка</b> ${wu.map(([x, r]) => `${x}×${r}`).join(' · ')}</p>` : ''}
      ${
        bar && w > bar
          ? `<p class="extra"><b>Блины на сторону</b> ${pl ? `${pl.join(' + ')} кг` : 'не собрать стандартными блинами'}
            <button class="barbtn" data-act="bar" aria-label="Сменить гриф, сейчас ${bar} кг">гриф ${bar} кг ⇄</button></p>`
          : ''
      }
      ${tech ? `<details class="tech"><summary>Техника</summary><ol>${tech.map((t) => `<li>${t}</li>`).join('')}</ol></details>` : ''}
      ${isDb(it.id) ? '<p class="sets-cap">Вес — одной гантели</p>' : ''}
      <div class="sets">${rows}</div>
    </div>
  </article>`;
}

const fmt = (sec) => (sec % 60 ? `${Math.floor(sec / 60)}:${String(sec % 60).padStart(2, '0')}` : `${sec / 60} мин`);

/* ---------- Режим тренировки ---------- */
function runView() {
  const d = plan[day];
  if (!d.items.length) return ((view = 'plan'), planView()); // всё убрано из дня
  cur = Math.min(cur, d.items.length - 1);
  const it = d.items[cur];
  const lastOne = cur === d.items.length - 1;
  return `<main class="wrap run">
    <header class="top"><button class="ghost" data-act="go" data-v="plan">↓ Свернуть</button>
      <div class="clock" data-clock role="timer" aria-label="Время тренировки">${clock()}</div>
      <button class="ghost" data-act="end">Завершить</button></header>
    <nav class="dots">${d.items
      .map(
        (x, i) =>
          `<button class="${i === cur ? 'on' : ''} ${isDone(x) ? 'ok' : ''}" data-act="cur" data-v="${i}" aria-label="Упражнение ${i + 1}: ${x.ru}"></button>`,
      )
      .join('')}</nav>
    <p class="eyebrow">${d.title} · упражнение ${cur + 1} из ${d.items.length}</p>
    ${card(it, cur)}
    <div class="runnav">
      <button class="ghost" data-act="cur" data-v="${cur - 1}" ${cur ? '' : 'disabled'}>← Назад</button>
      ${
        lastOne
          ? '<button class="cta" data-act="end">Завершить тренировку</button>'
          : `<button class="cta" data-act="cur" data-v="${cur + 1}">Дальше →</button>`
      }
    </div>
  </main>`;
}

function finishRun() {
  const { wk, d, start, lastSet } = S.run;
  let sets = 0;
  let ton = 0;
  const prs = [];
  for (const it of plan[d].items) {
    const e = entry(it.id);
    const ok = e?.sets.filter((s) => s?.ok) || [];
    sets += ok.length;
    ton += ok.reduce((t, s) => t + (s.w || 0) * (s.r || 0), 0);
    const before = best1rm(prevs(it.id));
    if (before > 0 && e && best1rm([e]) > before) prs.push(it.id); // рекорд по расчётному 1ПМ
  }
  delete S.run;
  if (!sets) return (save(), go('plan'));
  const end = lastSet && Date.now() - lastSet > 30 * 6e4 ? lastSet : Date.now(); // забыли нажать «Завершить»
  const date = new Date(start).toLocaleDateString('sv');
  last = { wk, d, date, dur: end - start, ton: Math.round(ton), sets, prs };
  S.sessions = (S.sessions || []).filter((x) => x.wk !== wk || x.d !== d).concat(last);
  save();
  pickDay();
  story = null;
  go('done');
  makeStory(last).then((b) => {
    story = b;
    const img = document.getElementById('story');
    if (img) img.src = URL.createObjectURL(b);
  });
}

const prText = (id, r) => {
  const s = topSet(S.log[id].find((e) => e.wk === r.wk && e.d === r.d));
  return `${NAME[id]} — ${s.w} кг × ${s.r}`;
};

function doneView() {
  const r = last;
  return `<main class="wrap">
    <header class="top"><div class="logo">FORMA<i>.</i></div></header>
    <p class="eyebrow">Тренировка завершена</p>
    <h1 class="q">${plan[r.d].title}: <span class="acc">готово</span></h1>
    <div class="stats">
      <button class="stat-edit" data-act="dur" data-v="${r.wk}-${r.d}" aria-label="Изменить время тренировки"><b>${mins(r.dur)}</b><span>время ✎</span></button>
      <div><b>${tons(r.ton)}</b><span>тоннаж</span></div>
      <div><b>${r.sets}</b><span>подходов</span></div>
      <div><b>${r.prs.length}</b><span>${r.prs.length ? 'новых рекордов' : 'рекордов'}</span></div>
    </div>
    ${r.prs.length ? `<section class="prs"><h2>Новые рекорды</h2>${r.prs.map((id) => `<p>${prText(id, r)}</p>`).join('')}</section>` : ''}
    <section class="share">
      <img id="story" alt="Карточка тренировки для сторис" ${story ? `src="${URL.createObjectURL(story)}"` : ''}>
      <button class="cta" data-act="share">Поделиться в сторис</button>
    </section>
    <button class="ghost wide" data-act="go" data-v="plan">К программе</button>
  </main>`;
}

async function makeStory(r) {
  await Promise.all(['800 110px Unbounded', '700 40px Unbounded'].map((f) => document.fonts.load(f)));
  const c = document.createElement('canvas');
  c.width = 1080;
  c.height = 1920;
  const g = c.getContext('2d');
  const css = getComputedStyle(document.documentElement);
  const ac = css.getPropertyValue('--ac').trim();
  g.fillStyle = css.getPropertyValue('--bg').trim();
  g.fillRect(0, 0, 1080, 1920);
  const text = (t, x, y, font, color) => {
    g.font = font;
    g.fillStyle = color;
    g.fillText(t, x, y);
    return g.measureText(t).width;
  };
  const w = text('FORMA', 90, 180, '800 56px Unbounded', '#f1ece3');
  text('.', 90 + w, 180, '800 56px Unbounded', ac);
  const date = new Date(r.date).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' });
  text(`${date} · неделя ${r.wk}`.toUpperCase(), 90, 470, '600 34px system-ui, sans-serif', '#8e887e');
  text(plan[r.d].title, 90, 600, '800 110px Unbounded', '#f1ece3');
  text('готово', 90, 730, '800 110px Unbounded', ac);
  const tiles = [
    [mins(r.dur), 'время'],
    [tons(r.ton), 'тоннаж'],
    [String(r.sets), 'подходов'],
    [String(r.prs.length), 'рекордов'],
  ];
  tiles.forEach(([v, l], i) => {
    const x = 90 + (i % 2) * 460;
    const y = 830 + Math.floor(i / 2) * 260;
    g.fillStyle = 'rgba(255,255,255,.06)';
    g.beginPath();
    g.roundRect(x, y, 440, 230, 40);
    g.fill();
    text(v, x + 44, y + 120, '700 76px Unbounded', '#f1ece3');
    text(l, x + 44, y + 180, '500 34px system-ui, sans-serif', '#8e887e');
  });
  let y = 1440;
  if (r.prs.length) {
    text('НОВЫЕ РЕКОРДЫ', 90, y, '600 30px system-ui, sans-serif', ac);
    for (const id of r.prs.slice(0, 3)) text(prText(id, r), 90, (y += 64), '500 40px system-ui, sans-serif', '#f1ece3');
  }
  text('Персональная программа тренировок', 90, 1820, '500 32px system-ui, sans-serif', '#8e887e');
  return new Promise((res) => c.toBlob(res, 'image/png'));
}

/* ---------- Графики (одна серия, акцентный цвет; таблица-дубль для доступности) ---------- */
const r1 = (x) => Math.round(x * 10) / 10;

function lineChart(pts, unit, label) {
  const W = 600;
  const H = 200;
  const L = 48;
  const R = 16;
  const T = 14;
  const B = 30;
  const ys = pts.map((p) => p[1]);
  let lo = Math.min(...ys);
  let hi = Math.max(...ys);
  if (hi - lo < 2) ((lo -= 1), (hi += 1));
  const pad = (hi - lo) * 0.15;
  const x = (i) => L + (pts.length < 2 ? (W - L - R) / 2 : (i * (W - L - R)) / (pts.length - 1));
  const y = (v) => T + ((hi + pad - v) / (hi - lo + 2 * pad)) * (H - T - B);
  const xy = pts.map((p, i) => [r1(x(i)), r1(y(p[1])), p[0], p[1]]);
  const line = xy.map(([a, b], i) => `${i ? 'L' : 'M'}${a},${b}`).join('');
  const grid = [hi, (hi + lo) / 2, lo]
    .map(
      (v) => `<line class="g" x1="${L}" x2="${W - R}" y1="${r1(y(v))}" y2="${r1(y(v))}"/>
      <text x="${L - 8}" y="${r1(y(v)) + 5}" text-anchor="end">${r1(v)}</text>`,
    )
    .join('');
  const [ex, ey] = xy.at(-1);
  return `<figure class="lc" data-unit="${unit}" data-pts='${JSON.stringify(xy)}'>
    <figcaption>${label}</figcaption>
    <svg viewBox="0 0 ${W} ${H}" role="img" aria-label="${label}: ${pts.map((p) => `${p[0]} — ${p[1]} ${unit}`).join(', ')}">
      ${grid}
      <text x="${L}" y="${H - 6}">${pts[0][0]}</text><text x="${W - R}" y="${H - 6}" text-anchor="end">${pts.at(-1)[0]}</text>
      <path class="area" d="${line}L${xy.at(-1)[0]},${H - B}L${xy[0][0]},${H - B}Z"/>
      <path class="ln" d="${line}"/>
      <circle class="end" cx="${ex}" cy="${ey}" r="5"/>
      <line class="cx" y1="${T}" y2="${H - B}" style="display:none"/><circle class="cd end" r="5" style="display:none"/>
    </svg><div class="tt" hidden></div></figure>`;
}

function spark(vals) {
  const lo = Math.min(...vals);
  const hi = Math.max(...vals);
  const x = (i) => (vals.length < 2 ? 60 : 4 + (i * 112) / (vals.length - 1));
  const y = (v) => (hi === lo ? 18 : 30 - ((v - lo) / (hi - lo)) * 24);
  const d = vals.map((v, i) => `${i ? 'L' : 'M'}${r1(x(i))},${r1(y(v))}`).join('');
  return `<svg class="spark" viewBox="0 0 120 36" aria-hidden="true"><path d="${d}"/>
    <circle cx="${r1(x(vals.length - 1))}" cy="${r1(y(vals.at(-1)))}" r="4"/></svg>`;
}

function volumeView() {
  const per = {};
  plan.forEach((d, di) =>
    d.items
      .filter((it) => it.slot !== 'cardio')
      .forEach((it) => {
        const n = dose(it, S.p, week).sets;
        const e = S.log[it.id]?.find((x) => x.wk === week && x.d === di);
        const v = (per[it.muscle] ||= [0, 0]);
        v[0] += Math.min(n, e?.sets.filter((s) => s?.ok).length || 0);
        v[1] += n;
      }),
  );
  return Object.entries(per)
    .sort((a, b) => b[1][1] - a[1][1])
    .map(
      ([m, [done, all]]) => `<div class="meter" title="${m}: сделано ${done} из ${all} подходов">
        <span>${m}</span><div class="track"><i style="--p:${done / all}"></i></div><b>${done}<small>/${all}</small></b></div>`,
    )
    .join('');
}

/* ---------- Журнал ---------- */
function logView() {
  const body = (S.body || []).slice().sort((a, b) => (a.date < b.date ? -1 : 1));
  const wPts = body.filter((x) => x.w).map((x) => [ddmm(x.date), x.w]);
  const waistPts = body.filter((x) => x.waist).map((x) => [ddmm(x.date), x.waist]);
  const lastBody = body.at(-1);
  const rows = Object.entries(S.log)
    .map(([id, list]) => {
      const done = list.filter((e) => topSet(e)).sort((a, b) => ord(a) - ord(b));
      if (!done.length) return '';
      const vals = done.map((e) => best1rm([e]));
      const diff = r1(vals.at(-1) - vals[0]);
      return `<article class="logrow">${pic(id, 'thumb', NAME[id])}
        <div><h3><button class="exname" data-act="ex" data-v="${id}">${NAME[id]}</button></h3>
          <div class="strength"><p><b>${Math.round(vals.at(-1))} кг</b> 1ПМ ${diff > 0 ? `<em>+${diff}</em>` : ''}<br>
            <small>${done.length} трен. · лучший вес ${bestOf(done.at(-1))} кг</small></p>${done.length > 1 ? spark(vals) : ''}</div>
          <div class="hist">${done
            .slice(-8)
            .map((e) => `<span><small>Н${e.wk}</small>${topSet(e).w}×${topSet(e).r}</span>`)
            .join('')}</div></div></article>`;
    })
    .join('');
  const sessions = (S.sessions || []).slice().reverse();
  return `<main class="wrap">
    <header class="top"><div class="logo">FORMA<i>.</i></div>
      <button class="iconbtn" data-act="edit" aria-label="Анкета и настройки">${ICON.user}</button></header>
    <p class="eyebrow">Прогресс</p>
    <h1 class="q">Журнал</h1>

    <section class="panel">
      <h2>Тело</h2>
      <form class="bodyf" data-body>
        <label><span>Вес</span><input name="w" type="number" inputmode="decimal" step="0.1" min="35" max="250" placeholder="${S.p.weight}"><em>кг</em></label>
        <label><span>Талия</span><input name="waist" type="number" inputmode="decimal" step="0.5" min="40" max="200" placeholder="${lastBody?.waist ?? '—'}"><em>см</em></label>
        <button class="cta">Записать</button>
      </form>
      ${wPts.length > 1 ? lineChart(wPts, 'кг', 'Вес тела, кг') : ''}
      ${waistPts.length > 1 ? lineChart(waistPts, 'см', 'Талия, см') : ''}
      ${
        body.length
          ? `<details class="tbl"><summary>Все замеры</summary><table><thead><tr><th>Дата</th><th>Вес, кг</th><th>Талия, см</th></tr></thead><tbody>${body
              .slice()
              .reverse()
              .map((x) => `<tr><td>${ddmm(x.date)}</td><td>${x.w ?? '—'}</td><td>${x.waist ?? '—'}</td></tr>`)
              .join('')}</tbody></table></details>`
          : '<p class="hint">Записывай вес раз в неделю утром натощак. Калории пересчитаются по новому весу.</p>'
      }
    </section>

    <section class="panel">
      <h2>Фото «до и после»</h2>
      <p class="hint">Фото хранятся только на этом устройстве и не попадают в резервную копию.</p>
      <label class="ghost addphoto">+ Добавить фото<input type="file" accept="image/*" data-photo multiple hidden></label>
      <div id="photos"></div>
    </section>

    <section class="panel">
      <h2>Подходы на мышцу · неделя ${week}</h2>
      <p class="hint">Сделано / по плану. Для роста мышц ориентир — 10–20 рабочих подходов в неделю.</p>
      <div class="meters">${volumeView()}</div>
    </section>

    <section class="panel">
      <h2>Сила по упражнениям</h2>
      <p class="hint">1ПМ — расчётный максимум на 1 повтор по лучшему подходу (формула Эпли).</p>
      <div class="log">${rows || '<p class="empty">Пока пусто. Отмечай подходы с весом — здесь появится прогресс.</p>'}</div>
    </section>

    ${
      sessions.length
        ? `<section class="panel"><h2>Тренировки</h2><div class="sess">${sessions
            .map(
              (x) =>
                `<p><b>${ddmm(x.date)}</b> · неделя ${x.wk} · <button class="link" data-act="dur" data-v="${x.wk}-${x.d}" aria-label="Изменить время тренировки ${ddmm(x.date)}">${mins(x.dur)} ✎</button> · ${tons(x.ton)} · ${x.sets} подх.${
                  x.prs.length ? ` · <em>рекордов: ${x.prs.length}</em>` : ''
                }</p>`,
            )
            .join('')}</div></section>`
        : ''
    }
    <section class="backup">
      <h2>Резервная копия</h2>
      <p>Данные хранятся только в этом браузере. Сохраняй копию, чтобы не потерять историю при смене телефона или очистке браузера.</p>
      <div><button class="ghost" data-act="export">Скачать копию</button>
        <label class="ghost">Восстановить из файла<input type="file" accept=".json,application/json" data-import hidden></label></div>
    </section>
    <button class="danger" data-act="reset">Удалить все данные</button>
    ${footer()}
  </main>`;
}

/* ---------- Таймер отдыха ---------- */
let ac; // AudioContext создаём по нажатию на подход — иначе iOS не даст звук
let lock; // экран не гаснет во время отдыха: в фоне iOS усыпляет приложение, сигнал не прозвучит
const wake = (on) => {
  lock?.release().catch(() => {});
  lock = null;
  if (on) navigator.wakeLock?.request('screen').then((l) => (lock = l), () => {});
};
const beep = (f, len, at = 0, vol = 0.4) => {
  const t = ac.currentTime + at;
  const o = ac.createOscillator();
  const g = ac.createGain();
  o.type = 'triangle';
  o.frequency.value = f;
  g.gain.setValueAtTime(0.0001, t);
  g.gain.exponentialRampToValueAtTime(vol, t + 0.01);
  g.gain.exponentialRampToValueAtTime(0.0001, t + len);
  o.connect(g).connect(ac.destination);
  o.start(t);
  o.stop(t + len + 0.05);
};
function timer(sec) {
  clearInterval(tId);
  try {
    if (navigator.audioSession) navigator.audioSession.type = 'ambient'; // поверх музыки, не ставит её на паузу
    ac ||= new (window.AudioContext || window.webkitAudioContext)();
    ac.resume();
    beep(440, 0.02, 0, 0.0002); // неслышный звук в момент нажатия «разблокирует» аудио на iOS
  } catch {
    ac = null;
  }
  wake(true);
  const end = Date.now() + sec * 1000;
  const label = timerEl.querySelector('span');
  label.textContent = 'Отдых';
  timerEl.classList.remove('go');
  timerEl.hidden = false;
  let said = sec;
  const tick = () => {
    const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
    timerEl.querySelector('b').textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
    timerEl.style.setProperty('--p', left / sec);
    if (ac && left && left <= 3 && left < said) beep(880, 0.12); // 3, 2, 1
    said = left;
    if (left) return;
    clearInterval(tId);
    if (ac) (beep(988, 0.18), beep(1319, 0.6, 0.2));
    label.textContent = 'Поехали!';
    timerEl.classList.add('go');
    navigator.vibrate?.([200, 100, 200]); // Android; на iPhone вибрации из браузера нет
    wake(false);
    tId = setTimeout(() => (timerEl.hidden = true), 2500);
  };
  tick();
  tId = setInterval(tick, 250);
}

/* ---------- События ---------- */
const VIEWS = { form: formView, log: logView, plan: planView, run: runView, done: doneView };
const tabbar = document.getElementById('tabbar');
function render() {
  app.innerHTML = VIEWS[view]();
  if (tabbar) {
    tabbar.hidden = !(view === 'plan' || view === 'log');
    tabbar.dataset.view = view;
    const l = tabbar.querySelector('[data-tablabel]');
    l.toggleAttribute('data-clock', !!S.run);
    l.textContent = S.run ? clock() : 'Старт';
  }
  if (view === 'log') fillPhotos();
}

/* ---------- Фото «до и после»: IndexedDB, в localStorage не поместятся ---------- */
const openDb = () =>
  new Promise((res, rej) => {
    const r = indexedDB.open('forma', 1);
    r.onupgradeneeded = () => r.result.createObjectStore('photos', { keyPath: 'id', autoIncrement: true });
    r.onsuccess = () => res(r.result);
    r.onerror = () => rej(r.error);
  });
async function photos(mode, fn) {
  const db = await openDb();
  const t = db.transaction('photos', mode);
  const req = fn(t.objectStore('photos'));
  return new Promise((res, rej) => {
    t.oncomplete = () => (db.close(), res(req.result)); // закрываем, иначе «удалить все данные» зависнет на deleteDatabase
    t.onerror = () => (db.close(), rej(t.error));
  });
}

// уменьшаем до 1080 px по большей стороне — фото с телефона весят 3–8 МБ
async function shrink(file) {
  const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
  const k = Math.min(1, 1080 / Math.max(bmp.width, bmp.height));
  const c = document.createElement('canvas');
  c.width = Math.round(bmp.width * k);
  c.height = Math.round(bmp.height * k);
  c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
  return new Promise((res) => c.toBlob(res, 'image/jpeg', 0.82));
}

let photoUrls = [];
async function fillPhotos() {
  const box = document.getElementById('photos');
  let list;
  try {
    list = await photos('readonly', (s) => s.getAll());
  } catch {
    if (box) box.innerHTML = '<p class="hint">Браузер не дал доступ к хранилищу фото.</p>';
    return;
  }
  if (!box) return;
  photoUrls.forEach((u) => URL.revokeObjectURL(u));
  photoUrls = [];
  const url = (p) => (photoUrls.push(URL.createObjectURL(p.blob)), photoUrls.at(-1));
  list.sort((a, b) => (a.date === b.date ? a.id - b.id : a.date < b.date ? -1 : 1));
  const fig = (p, cap) => `<figure><img src="${url(p)}" alt="${cap}"><figcaption>${cap}</figcaption></figure>`;
  box.innerHTML =
    (list.length > 1
      ? `<div class="ba">${fig(list[0], `До · ${ddmm(list[0].date)}`)}${fig(list.at(-1), `После · ${ddmm(list.at(-1).date)}`)}</div>`
      : '') +
    `<div class="pgrid">${list
      .slice()
      .reverse()
      .map(
        (
          p,
        ) => `<figure><img src="${url(p)}" alt="Фото ${ddmm(p.date)}" loading="lazy"><figcaption>${ddmm(p.date)}</figcaption>
          <button class="pdel" data-act="photo-del" data-v="${p.id}" aria-label="Удалить фото ${ddmm(p.date)}">✕</button></figure>`,
      )
      .join('')}</div>`;
}
function go(v) {
  view = v;
  render();
  scrollTo(0, 0);
}

const item = (key) => plan[day].items.find((x) => x.key === key);

document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-act]');
  if (!b) return;
  const { act, v, k } = b.dataset;
  const i = +b.dataset.i;
  if (act === 'pick' && STEPS[step].k === 'mode') {
    draft.mode = v;
    if (v === 'custom' && !validSplit(draft.split, draft.days)) draft.split = preset(draft.days);
    step += v === 'custom' ? 1 : 2; // автоматически — пропускаем редактор
    return render();
  }
  if (act === 'wd') {
    const row = draft.split[i];
    const other = draft.split.find((x) => x.wd === +v);
    if (other) other.wd = row.wd; // день занят — меняем местами
    row.wd = +v;
    return render();
  }
  if (act === 'grp') {
    const g = draft.split[i].g;
    draft.split[i].g = g.includes(v) ? g.filter((x) => x !== v) : g.length < 4 ? [...g, v] : g;
    return render();
  }
  if (act === 'split-next') return validSplit(draft.split, draft.days) && (step++, render(), scrollTo(0, 0));
  if (act === 'pick') {
    const s = STEPS[step];
    draft[s.k] = NUM.includes(s.k) ? +v : v;
    if (s.k === 'sex' && !S.p) draft.prio = v === 'f' ? 'glutes' : ''; // подсказка по умолчанию, можно сменить
    step++;
    return render();
  }
  if (act === 'limit') {
    draft.limits = draft.limits.includes(v) ? draft.limits.filter((c) => c !== v) : [...draft.limits, v];
    return render();
  }
  if (act === 'finish') return finish();
  if (act === 'back') {
    step--;
    if (STEPS[step].split && draft.mode !== 'custom') step--;
    return render();
  }
  if (act === 'edit') return ((step = 0), (draft = { ...draft, ...copyP() }), go('form'));
  if (act === 'edit-split')
    return ((step = STEPS.findIndex((x) => x.k === 'mode')), (draft = { ...draft, ...copyP() }), go('form'));
  if (act === 'go') return go(v);
  if (act === 'week') return ((week = Math.max(1, week + +v)), render());
  if (act === 'day') return ((day = +v), render());
  if (act === 'swap') return openSheet(item(k));
  if (act === 'pick-ex') {
    S.swaps[k] = v;
    save();
    plan = buildPlan(S.p, S.swaps, S.mods);
    sheet.close();
    return render();
  }
  if (act === 'close') return sheet.close();
  if (act === 'notice') return (localStorage.setItem('forma.notice', '1'), (b.closest('.notice').hidden = true), iosHint());
  if (act === 'ios-hide') return (localStorage.setItem('forma.ios', '1'), (b.closest('.notice').hidden = true));
  if (act === 'tune') return tuneSheet(item(k));
  if (act === 'tune-reset') return (delete S.mods.edits[k], saveMods());
  if (act === 'hide') return ((S.mods.hide ||= []).push(k), saveMods());
  if (act === 'unhide') return ((S.mods.hide = S.mods.hide.filter((x) => !x.startsWith(`${day}-`))), saveMods());
  if (act === 'add-ex') return addSheet();
  if (act === 'add-pick') {
    const list = ((S.mods.add ||= {})[day] ||= []);
    if (list.length >= 10) return alert('В один день можно добавить до 10 упражнений.');
    list.push(v);
    return saveMods();
  }
  if (act === 'media') return (localStorage.setItem('forma.media', (media = v === 'fig' ? 'fig' : 'photo')), render());
  if (act === 'ex') return exSheet(v);
  if (act === 'photo-del') {
    if (confirm('Удалить фото?')) photos('readwrite', (s) => s.delete(+v)).then(fillPhotos);
    return;
  }
  if (act === 'bar') return ((S.p.bar = (S.p.bar || 20) === 20 ? 15 : 20), save(), render());
  if (act === 'start') {
    if (S.run) ({ wk: week, d: day } = S.run);
    else ((S.run = { wk: week, d: day, start: Date.now() }), save());
    cur = Math.max(
      0,
      plan[day].items.findIndex((it) => !isDone(it)),
    );
    return go('run');
  }
  if (act === 'cur') return ((cur = +v), render(), scrollTo(0, 0));
  if (act === 'end') {
    if (confirm('Завершить тренировку?')) finishRun();
    return;
  }
  if (act === 'share') {
    if (!story) return;
    const file = new File([story], `forma-${last.date}.png`, { type: 'image/png' });
    if (navigator.canShare?.({ files: [file] })) return navigator.share({ files: [file] }).catch(() => {});
    const a = document.createElement('a');
    a.href = URL.createObjectURL(file);
    a.download = file.name;
    return a.click();
  }
  if (act === 'export') {
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([JSON.stringify(S)], { type: 'application/json' }));
    a.download = `forma-${new Date().toISOString().slice(0, 10)}.json`;
    a.click();
    return setTimeout(() => URL.revokeObjectURL(a.href), 1000); // Safari/Firefox не успевают скачать при мгновенном revoke
  }
  if (act === 'set') {
    const it = item(k);
    const ds = dose(it, S.p, week);
    const sg = suggest(prevs(it.id), it, ds, week);
    const s = (entryFor(it.id).sets[i] ||= {});
    s.ok = !s.ok;
    if (s.ok && it.slot !== 'cardio') {
      s.w ??= sg.w; // пусто — берём подсказку
      s.r ??= topOf(ds) || null;
    }
    if (s.ok && S.run) S.run.lastSet = Date.now();
    save();
    // в режиме тренировки после последнего подхода — к следующему упражнению
    if (view === 'run' && s.ok && isDone(it) && cur < plan[day].items.length - 1) (cur++, scrollTo(0, 0));
    render();
    if (s.ok && ds.rest) timer(ds.rest);
    return;
  }
  if (act === 'skip') return (clearInterval(tId), (timerEl.hidden = true), wake(false));
  if (act === 'dur') {
    const x = S.sessions?.find((x) => `${x.wk}-${x.d}` === v);
    if (!x) return;
    const m = parseInt(prompt('Сколько длилась тренировка, минут?', Math.round(x.dur / 6e4)), 10);
    if (!(m >= 1 && m <= 600)) return m ? alert('Введите от 1 до 600 минут.') : undefined;
    x.dur = m * 6e4;
    if (last?.wk === x.wk && last.d === x.d) ((last.dur = x.dur), (story = null), makeStory(last).then((b) => (story = b) && render()));
    save();
    return render();
  }
  if (act === 'reset' && confirm('Удалить анкету, программу и журнал весов?')) {
    localStorage.removeItem(KEY);
    indexedDB.deleteDatabase('forma');
    location.reload();
  }
});

app.addEventListener('change', async (e) => {
  const t = e.target;
  if (t.matches('[data-photo]')) {
    try {
      for (const f of t.files) {
        const blob = await shrink(f);
        await photos('readwrite', (s) => s.add({ date: today(), blob }));
      }
    } catch {
      alert('Не удалось сохранить фото. Попробуйте другой файл.');
    }
    t.value = '';
    return fillPhotos();
  }
  if (t.matches('[data-import]')) {
    let b;
    try {
      b = JSON.parse(await t.files[0].text());
      dropOldSwaps(b);
    } catch {
      b = null;
    }
    if (!validBackup(b)) return alert('Это не резервная копия FORMA или файл повреждён.');
    if (!confirm('Заменить текущие данные данными из файла?')) return;
    localStorage.setItem(KEY, JSON.stringify(b));
    return location.reload();
  }
  if (t.matches('[data-move]')) {
    const k = `${week}-${day}`;
    S.moves = { ...S.moves, [k]: +t.value };
    if (+t.value === plan[day].wd) delete S.moves[k]; // вернули на свой день
    save();
    return render();
  }
  if (!t.dataset.f) return;
  const s = (entryFor(item(t.dataset.k).id).sets[+t.dataset.i] ||= {});
  s[t.dataset.f] = t.value === '' ? null : +t.value;
  save();
});

app.addEventListener('submit', (e) => {
  e.preventDefault();
  const f = e.target;
  if (f.matches('[data-body]')) {
    const w = +f.w.value || null;
    const waist = +f.waist.value || null;
    if (!w && !waist) return;
    const date = today();
    const prev = (S.body || []).find((x) => x.date === date);
    S.body = (S.body || [])
      .filter((x) => x.date !== date)
      .concat({ date, w: w ?? prev?.w ?? null, waist: waist ?? prev?.waist ?? null });
    if (w) ((S.p.weight = w), (plan = buildPlan(S.p, S.swaps, S.mods))); // калории и ограничения по ИМТ — от нового веса
    save();
    return render();
  }
  for (const el of e.target.elements) if (el.name) draft[el.name] = +el.value;
  step++;
  render();
});

/* ---------- Замена упражнения ---------- */
function openSheet(it) {
  sheet.innerHTML = `<div class="sheet-in"><div class="sheet-head"><h2>Замена: ${it.muscle.toLowerCase()}</h2>
      <button class="ghost" data-act="close" aria-label="Закрыть">✕</button></div>
    <div class="alts">${it.alts
      .map(
        ([
          id,
          ru,
        ]) => `<button class="alt ${id === it.id ? 'on' : ''}" data-act="pick-ex" data-k="${it.key}" data-v="${id}">
          ${pic(id, 'thumb')}<span>${ru}</span>${id === it.id ? '<em>сейчас</em>' : ''}</button>`,
      )
      .join('')}</div></div>`;
  sheet.showModal();
}
sheet.addEventListener('click', (e) => e.target === sheet && sheet.close()); // клик по фону

const sheetHead = (title) =>
  `<div class="sheet-head"><h2>${title}</h2><button class="ghost" data-act="close" aria-label="Закрыть">✕</button></div>`;
const hiddenCount = () => (S.mods.hide || []).filter((k) => k.startsWith(`${day}-`)).length;
function saveMods() {
  save();
  plan = buildPlan(S.p, S.swaps, S.mods);
  if (sheet.open) sheet.close();
  render();
}

/* ---------- Ручная правка ---------- */
function tuneSheet(it) {
  const base = dose(it, S.p, 1); // неделя «Вход» — без волны
  const [lo, hi] = it.slot === 'cardio' ? [] : base.reps.split('–').map(Number);
  sheet.innerHTML = `<div class="sheet-in">${sheetHead(it.ru)}
    ${
      it.slot === 'cardio'
        ? ''
        : `<form class="tune" data-tune="${it.key}">
      <label><span>Подходов</span><input name="sets" type="number" inputmode="numeric" min="1" max="10" step="1" value="${base.sets}" required></label>
      <label><span>Повторов от</span><input name="lo" type="number" inputmode="numeric" min="1" max="50" step="1" value="${lo}" required></label>
      <label><span>до</span><input name="hi" type="number" inputmode="numeric" min="1" max="60" step="1" value="${hi}" required></label>
      <p class="hint">Волна сохраняется: на неделе «Пик» к базовым +1 подход, на «Разгрузке» −1.</p>
      <button class="cta">Сохранить</button></form>`
    }
    <div class="tune-actions">
      ${it.edit ? `<button class="ghost" data-act="tune-reset" data-k="${it.key}">Вернуть как было</button>` : ''}
      <button class="ghost" data-act="hide" data-k="${it.key}">Убрать из тренировки</button>
    </div></div>`;
  sheet.showModal();
}

sheet.addEventListener('submit', (e) => {
  e.preventDefault();
  const f = e.target;
  const [sets, lo, hi] = [+f.sets.value, +f.lo.value, +f.hi.value];
  if (hi < lo) {
    f.hi.setCustomValidity('Не меньше, чем «от»');
    f.hi.reportValidity();
    return f.hi.setCustomValidity('');
  }
  (S.mods.edits ||= {})[f.dataset.tune] = { sets, lo, hi };
  saveMods();
});

function addSheet() {
  const inDay = new Set(plan[day].items.map((x) => x.id));
  const groups = {};
  for (const s of Object.values(SLOTS)) (groups[s.m] ||= []).push(...s.list.filter(([id]) => !inDay.has(id)));
  sheet.innerHTML = `<div class="sheet-in">${sheetHead('Добавить упражнение')}${Object.entries(groups)
    .filter(([, l]) => l.length)
    .map(
      ([m, l]) =>
        `<h3 class="grp-h">${m}</h3><div class="alts">${l
          .map(
            ([id, ru]) =>
              `<button class="alt" data-act="add-pick" data-v="${id}">${pic(id, 'thumb')}<span>${ru}</span></button>`,
          )
          .join('')}</div>`,
    )
    .join('')}</div>`;
  sheet.showModal();
}

/* ---------- Страница упражнения ---------- */
function exSheet(id) {
  const list = (S.log[id] || []).filter((e) => topSet(e)).sort((a, b) => ord(a) - ord(b));
  const label = (e) => (e.date ? ddmm(e.date) : `Н${e.wk}`);
  const tech = TECH[id];
  sheet.innerHTML = `<div class="sheet-in">${sheetHead(NAME[id])}
    <div class="media sheet-media">${pic(id, 'full', NAME[id])}</div>
    ${tech ? `<ol class="tech-list">${tech.map((t) => `<li>${t}</li>`).join('')}</ol>` : ''}
    ${
      list.length
        ? `<div class="stats mini">
            <div><b>${Math.round(best1rm(list))} кг</b><span>лучший 1ПМ</span></div>
            <div><b>${Math.max(...list.map(bestOf))} кг</b><span>макс. вес</span></div>
            <div><b>${list.length}</b><span>тренировок</span></div></div>
          ${
            list.length > 1
              ? lineChart(
                  list.map((e) => [label(e), r1(best1rm([e]))]),
                  'кг',
                  'Расчётный 1ПМ по тренировкам, кг',
                )
              : ''
          }
          <table class="tbl-in"><thead><tr><th>Дата</th><th>Подходы, кг × повт</th></tr></thead><tbody>${list
            .slice()
            .reverse()
            .map(
              (e) =>
                `<tr><td>${label(e)}</td><td>${e.sets
                  .filter((s) => s?.ok && s.w > 0)
                  .map((s) => `${s.w}×${s.r ?? '—'}`)
                  .join(', ')}</td></tr>`,
            )
            .join('')}</tbody></table>`
        : '<p class="hint">Истории пока нет — отметь подходы с весом, и здесь появится прогресс.</p>'
    }</div>`;
  sheet.showModal();
}

// графики: перекрестие и подсказка у ближайшей точки
document.addEventListener('pointermove', (e) => {
  const f = e.target.closest?.('.lc');
  if (!f) return;
  const svg = f.querySelector('svg');
  const box = svg.getBoundingClientRect();
  const k = 600 / box.width;
  const px = (e.clientX - box.left) * k;
  const p = JSON.parse(f.dataset.pts).reduce((a, b) => (Math.abs(b[0] - px) < Math.abs(a[0] - px) ? b : a));
  const cx = f.querySelector('.cx');
  const cd = f.querySelector('.cd');
  const tt = f.querySelector('.tt');
  cx.setAttribute('x1', p[0]);
  cx.setAttribute('x2', p[0]);
  cd.setAttribute('cx', p[0]);
  cd.setAttribute('cy', p[1]);
  cx.style.display = cd.style.display = '';
  tt.hidden = false;
  tt.textContent = `${p[2]} · ${p[3]} ${f.dataset.unit}`;
  tt.style.left = `${p[0] / k}px`;
  tt.style.top = `${svg.offsetTop + p[1] / k}px`;
});
document.addEventListener('pointerout', (e) => {
  const f = e.target.closest?.('.lc');
  if (!f || f.contains(e.relatedTarget)) return;
  f.querySelector('.cx').style.display = f.querySelector('.cd').style.display = 'none';
  f.querySelector('.tt').hidden = true;
});

setInterval(() => {
  if (S.run) for (const c of document.querySelectorAll('[data-clock]')) c.textContent = clock();
}, 1000);

const notice = document.getElementById('notice'); // нет в старом index.html из кэша — не падаем
if (notice && !localStorage.getItem('forma.notice')) notice.hidden = false;
// iPhone в Safari: подсказать установку на экран «Домой» (после уведомления о данных, чтобы не перекрывали друг друга)
const iosHint = () => {
  const el = document.getElementById('ios-install');
  if (el && /iP(hone|ad|od)/.test(navigator.userAgent) && !navigator.standalone && !localStorage.getItem('forma.ios'))
    el.hidden = false;
};
if (!notice || notice.hidden) iosHint();
navigator.storage?.persist?.(); // просим браузер не чистить данные при нехватке места
if (S.p) open();
if (view === 'run' && !S.run) view = 'plan';
render();
animateFigs();
if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js');
