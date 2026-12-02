import { SLOTS } from './exercises.js';
import { TECH } from './technique.js';
import {
  GOALS,
  LEVELS,
  LIMITS,
  PHASES,
  PRIO,
  buildPlan,
  dose,
  metrics,
  phase,
  suggest,
  validBackup,
  validProfile,
} from './plan.js';

const KEY = 'forma.v1';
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
let view = S.p ? 'plan' : 'form';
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
  ...S.p,
};
let plan = [];
let week = 1;
let day = 0;
let tId;

// v1 хранил замену сдвигом-числом, сейчас — id упражнения
function dropOldSwaps(s) {
  if (s?.swaps && typeof s.swaps === 'object')
    for (const k in s.swaps) if (typeof s.swaps[k] !== 'string') delete s.swaps[k];
}

function load() {
  try {
    const s = { log: {}, swaps: {}, ...JSON.parse(localStorage.getItem(KEY)) };
    if (!validProfile(s.p)) delete s.p; // испорченная анкета — пройти заново, журнал сохраняем
    dropOldSwaps(s);
    return s;
  } catch {
    return { log: {}, swaps: {} };
  }
}
const save = () => localStorage.setItem(KEY, JSON.stringify(S));
const todayWd = () => (new Date().getDay() + 6) % 7;
const curWeek = () => Math.max(1, Math.floor((Date.now() - S.start) / WEEK) + 1);
const ord = (e) => e.wk * 10 + e.d;
const topOf = (ds) => parseInt(ds.reps.split('–')[1], 10) || '';
const bestOf = (e) => Math.max(...e.sets.filter((s) => s?.ok && s.w > 0).map((s) => s.w));

function open() {
  plan = buildPlan(S.p, S.swaps);
  week = curWeek();
  const i = plan.findIndex((d) => d.wd >= todayWd());
  day = i < 0 ? 0 : i;
}

const entry = (id) => S.log[id]?.find((e) => e.wk === week && e.d === day);
function entryFor(id) {
  let e = entry(id);
  if (!e) (S.log[id] ||= []).push((e = { wk: week, d: day, date: new Date().toISOString().slice(0, 10), sets: [] }));
  return e;
}
const prevs = (id) =>
  (S.log[id] || [])
    .filter((e) => ord(e) < week * 10 + day && e.sets.some((s) => s?.ok))
    .sort((a, b) => ord(a) - ord(b));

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
  const body = s.multi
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
  </main>`;
}

function finish() {
  S.p = { ...draft };
  S.swaps = {}; // индексы дней меняются вместе с анкетой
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
function planView() {
  const p = S.p;
  const m = metrics(p);
  const ph = phase(week);
  const d = plan[day];
  const mins = d.items.reduce((t, it) => {
    const ds = dose(it, p, week);
    return t + (it.slot === 'cardio' ? parseInt(ds.reps, 10) : (ds.sets * (45 + ds.rest)) / 60);
  }, 0);
  return `<main class="wrap">
    <header class="top"><div class="logo">FORMA<i>.</i></div>
      <nav><button class="ghost" data-act="go" data-v="log">Журнал</button><button class="ghost" data-act="edit">Анкета</button></nav></header>

    <section class="hero">
      <p class="eyebrow">${LEVELS[p.level]} · ${p.days} ${p.days < 5 ? 'тренировки' : 'тренировок'} в неделю · ${p.time || 90} мин${
        p.prio ? ` · акцент: ${PRIO[p.prio][0].toLowerCase()}` : ''
      }${p.limits?.length ? ` · без нагрузки: ${p.limits.map((c) => LIMITS[c].toLowerCase()).join(', ')}` : ''}</p>
      <h1>Программа<br><span>${GOALS[p.goal].toLowerCase()}</span></h1>
      <div class="stats">
        <div><b>${m.bmi}</b><span>ИМТ · ${m.label}</span></div>
        <div><b>${m.kcal}</b><span>ккал в день</span></div>
        <div><b>${m.protein}<small> г</small></b><span>белок</span></div>
        <div><b>${m.fat}<small>/</small>${m.carbs}</b><span>жиры / углеводы, г</span></div>
      </div>
    </section>

    <section class="week">
      <button class="arrow" data-act="week" data-v="-1" ${week <= 1 ? 'disabled' : ''} aria-label="Предыдущая неделя">‹</button>
      <div>
        <p class="eyebrow">Неделя ${week}${week === curWeek() ? ' · текущая' : ''}</p>
        <b>${ph.name}</b><p>${ph.note}</p>
        <div class="cycle">${PHASES.map((x, i) => `<i class="${i === (week - 1) % 4 ? 'on' : ''}" title="${x.name}"></i>`).join('')}</div>
      </div>
      <button class="arrow" data-act="week" data-v="1" aria-label="Следующая неделя">›</button>
    </section>

    <nav class="days">${plan
      .map(
        (x, i) => `<button class="day ${i === day ? 'on' : ''}" data-act="day" data-v="${i}">
          <small>${x.day}${x.wd === todayWd() && week === curWeek() ? ' · сегодня' : ''}</small><b>${x.title}</b>
          <i style="--p:${progress(i)}"></i></button>`,
      )
      .join('')}</nav>

    <div class="dayhead">
      <h2>${d.day} · ${d.title}</h2>
      <p>${d.items.length} упражнений · ~${Math.round(mins / 5) * 5} мин</p>
      <p class="warm">Разминка: 5–7 минут кардио и 2 лёгких подхода в первом упражнении</p>
    </div>

    <section class="list">${d.items.map(card).join('')}</section>

    <p class="note">Программа носит информационный характер и не заменяет консультацию врача и тренера.
      При болях, травмах и хронических заболеваниях — сначала к врачу.</p>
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
            value="${s.w ?? ''}" placeholder="${sg.w ?? '—'}" aria-label="Вес, подход ${k + 1}"><span>кг</span></label>
          <label><input data-k="${it.key}" data-i="${k}" data-f="r" type="number" inputmode="numeric" min="0" max="100"
            value="${s.r ?? ''}" placeholder="${topOf(ds)}" aria-label="Повторы, подход ${k + 1}"><span>повт</span></label>
        </div>`,
        )
        .join('');
  const done = sets.every((s) => s.ok);
  return `<article class="ex ${done ? 'done' : ''}">
    <div class="media"><img src="img/${it.id}/0.jpg" alt="${it.ru}" loading="lazy"><img src="img/${it.id}/1.jpg" alt="" loading="lazy">
      <span class="n">${String(i + 1).padStart(2, '0')}</span></div>
    <div class="body">
      <div class="meta"><span class="chip">${it.muscle}</span>${it.prio ? '<span class="chip acc">Акцент</span>' : ''}
        ${it.alts.length > 1 ? `<button class="swap" data-act="swap" data-k="${it.key}">⇄ Заменить</button>` : ''}</div>
      <h3>${it.ru}</h3>
      <p class="dose"><b>${cardio ? ds.reps : `${ds.sets} × ${ds.reps}`}</b>${ds.rest ? ` · отдых ${fmt(ds.rest)}` : ''}</p>
      <p class="tip">${sg.text}</p>
      ${tech ? `<details class="tech"><summary>Техника</summary><ol>${tech.map((t) => `<li>${t}</li>`).join('')}</ol></details>` : ''}
      <div class="sets">${rows}</div>
    </div>
  </article>`;
}

const fmt = (sec) => (sec % 60 ? `${Math.floor(sec / 60)}:${String(sec % 60).padStart(2, '0')}` : `${sec / 60} мин`);

/* ---------- Журнал ---------- */
function logView() {
  const rows = Object.entries(S.log)
    .map(([id, list]) => {
      const done = list.filter((e) => e.sets.some((s) => s?.ok && s.w > 0)).sort((a, b) => ord(a) - ord(b));
      if (!done.length) return '';
      const first = bestOf(done[0]);
      const last = bestOf(done.at(-1));
      const diff = Math.round((last - first) * 10) / 10;
      return `<article class="logrow"><img src="img/${id}/0.jpg" alt="${NAME[id] || id}" loading="lazy">
        <div><h3>${NAME[id] || id}</h3>
          <p>${done.length} трен. · ${first} → <b>${last} кг</b> ${diff > 0 ? `<em>+${diff}</em>` : ''}</p>
          <div class="hist">${done
            .slice(-8)
            .map((e) => `<span><small>Н${e.wk}</small>${bestOf(e)}</span>`)
            .join('')}</div></div></article>`;
    })
    .join('');
  return `<main class="wrap">
    <header class="top"><div class="logo">FORMA<i>.</i></div>
      <nav><button class="ghost" data-act="go" data-v="plan">← Программа</button></nav></header>
    <p class="eyebrow">Рабочие веса</p>
    <h1 class="q">Журнал прогресса</h1>
    <section class="log">${rows || '<p class="empty">Пока пусто. Отмечай подходы с весом — здесь появится прогресс по каждому упражнению.</p>'}</section>
    <section class="backup">
      <h2>Резервная копия</h2>
      <p>Данные хранятся только в этом браузере. Сохраняй копию, чтобы не потерять историю при смене телефона или очистке браузера.</p>
      <div><button class="ghost" data-act="export">Скачать копию</button>
        <label class="ghost">Восстановить из файла<input type="file" accept=".json,application/json" data-import hidden></label></div>
    </section>
    <button class="danger" data-act="reset">Удалить все данные</button>
  </main>`;
}

/* ---------- Таймер отдыха ---------- */
function timer(sec) {
  clearInterval(tId);
  const end = Date.now() + sec * 1000;
  const label = timerEl.querySelector('span');
  label.textContent = 'Отдых';
  timerEl.hidden = false;
  const tick = () => {
    const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
    timerEl.querySelector('b').textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
    timerEl.style.setProperty('--p', left / sec);
    if (left) return;
    clearInterval(tId);
    label.textContent = 'Поехали!';
    navigator.vibrate?.([200, 100, 200]);
    tId = setTimeout(() => (timerEl.hidden = true), 2500);
  };
  tick();
  tId = setInterval(tick, 250);
}

/* ---------- События ---------- */
function render() {
  app.innerHTML = view === 'form' ? formView() : view === 'log' ? logView() : planView();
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
  if (act === 'back') return (step--, render());
  if (act === 'edit') return ((step = 0), (draft = { ...draft, ...S.p }), go('form'));
  if (act === 'go') return go(v);
  if (act === 'week') return ((week = Math.max(1, week + +v)), render());
  if (act === 'day') return ((day = +v), render());
  if (act === 'swap') return openSheet(item(k));
  if (act === 'pick-ex') {
    S.swaps[k] = v;
    save();
    plan = buildPlan(S.p, S.swaps);
    sheet.close();
    return render();
  }
  if (act === 'close') return sheet.close();
  if (act === 'export') {
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([JSON.stringify(S)], { type: 'application/json' }));
    a.download = `forma-${new Date().toISOString().slice(0, 10)}.json`;
    a.click();
    return URL.revokeObjectURL(a.href);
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
    save();
    render();
    if (s.ok && ds.rest) timer(ds.rest);
    return;
  }
  if (act === 'skip') return (clearInterval(tId), (timerEl.hidden = true));
  if (act === 'reset' && confirm('Удалить анкету, программу и журнал весов?')) {
    localStorage.removeItem(KEY);
    location.reload();
  }
});

app.addEventListener('change', async (e) => {
  const t = e.target;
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
  if (!t.dataset.f) return;
  const s = (entryFor(item(t.dataset.k).id).sets[+t.dataset.i] ||= {});
  s[t.dataset.f] = t.value === '' ? null : +t.value;
  save();
});

app.addEventListener('submit', (e) => {
  e.preventDefault();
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
          <img src="img/${id}/0.jpg" alt="" loading="lazy"><span>${ru}</span>${id === it.id ? '<em>сейчас</em>' : ''}</button>`,
      )
      .join('')}</div></div>`;
  sheet.showModal();
}
sheet.addEventListener('click', (e) => e.target === sheet && sheet.close()); // клик по фону

if (S.p) open();
render();
if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js');
