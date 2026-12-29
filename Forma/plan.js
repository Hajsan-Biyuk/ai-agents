import { SLOTS } from './exercises.js';

export const LEVELS = ['Новичок', 'Средний', 'Опытный'];
export const GOALS = { cut: 'Похудение', mass: 'Набор мышц' };
export const WD = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
export const LIMITS = { k: 'Колени', b: 'Поясница', s: 'Плечи' };
export const TIMES = { 45: 4, 60: 6, 90: 7 }; // минут → максимум упражнений (без кардио)
const FULL = ['FA', 'FB', 'FC'];
// Акцент: [название, слот, в какие дни добавлять +1 упражнение]
// Акцент: [название, слот, шаблоны дней, группы своего сплита] — где добавлять +1 упражнение
export const PRIO = {
  glutes: ['Ягодицы', 'glute', [...FULL, 'LO', 'LG'], ['legs', 'glutes']],
  chest: ['Грудь', 'chestiso', [...FULL, 'UP', 'PU'], ['chest']],
  back: ['Спина', 'hpull', [...FULL, 'UP', 'PL'], ['back']],
  delts: ['Плечи', 'lateral', [...FULL, 'UP', 'PU'], ['delts']],
};

// Свой сплит: группа → [название, вес (крупным мышцам больше упражнений), слоты по порядку]
export const GROUPS = {
  chest: ['Грудь', 2, ['hpush', 'incline', 'chestiso', 'hpush#1', 'chestiso#1']],
  back: ['Спина', 2, ['vpull', 'hpull', 'hpull#1', 'vpull#1', 'reardelt']],
  legs: ['Ноги', 2, ['squat', 'hinge', 'lunge', 'legext', 'hamcurl', 'calf']],
  glutes: ['Ягодицы', 2, ['glute', 'hinge', 'glute#1', 'lunge', 'glute#2']],
  delts: ['Плечи', 1, ['vpush', 'lateral', 'reardelt', 'lateral#1']],
  biceps: ['Бицепс', 1, ['biceps', 'biceps#1', 'biceps#2']],
  triceps: ['Трицепс', 1, ['triceps', 'triceps#1', 'triceps#2']],
  core: ['Пресс', 1, ['core', 'core#1']],
};
// Заготовки своего сплита по числу дней
export const PRESETS = {
  2: [
    ['chest', 'back', 'biceps'],
    ['legs', 'delts', 'triceps'],
  ],
  3: [
    ['chest', 'triceps'],
    ['back', 'biceps'],
    ['legs', 'delts'],
  ],
  4: [
    ['chest', 'triceps'],
    ['back', 'biceps'],
    ['legs', 'core'],
    ['delts', 'glutes'],
  ],
  5: [['chest'], ['back'], ['legs'], ['delts', 'core'], ['biceps', 'triceps']],
  6: [
    ['chest', 'delts', 'triceps'],
    ['back', 'biceps'],
    ['legs', 'core'],
    ['chest', 'delts', 'triceps'],
    ['back', 'biceps'],
    ['legs', 'glutes'],
  ],
};
export const preset = (days) => PRESETS[days].map((g, i) => ({ wd: SPLITS[days][1][i], g: [...g] }));

// Делим лимит упражнений между группами пропорционально весу; крупные группы — первыми.
function customSlots(groups, keep, p) {
  const used = new Set();
  const gs = groups
    .map((k) => ({ w: GROUPS[k][1], list: GROUPS[k][2].filter((s) => options(s.split('#')[0], p).length), out: [] }))
    .sort((a, b) => b.w - a.w);
  for (let left = keep; left > 0; left--) {
    const g = gs
      .filter((x) => x.list.some((s) => !used.has(s)))
      .sort((a, b) => a.out.length / a.w - b.out.length / b.w)[0];
    if (!g) break;
    const s = g.list.find((x) => !used.has(x));
    used.add(s);
    g.out.push(s);
  }
  return gs.flatMap((g) => g.out);
}

// Шаблоны дней: слоты по порядку (база → изоляция). «#1» — второй вариант слота, чтобы дни не повторялись.
const T = {
  FA: ['squat', 'hpush', 'vpull', 'hamcurl', 'lateral', 'core', 'triceps'],
  FB: ['hinge', 'incline', 'hpull', 'lunge', 'biceps', 'triceps', 'calf'],
  FC: ['squat#1', 'vpush', 'vpull#1', 'legext', 'chestiso', 'reardelt', 'core#1'],
  UP: ['hpush', 'hpull', 'vpush', 'vpull', 'lateral', 'biceps', 'triceps'],
  LO: ['squat', 'hinge', 'lunge', 'hamcurl', 'legext', 'calf', 'core'],
  PU: ['hpush', 'incline', 'vpush', 'chestiso', 'lateral', 'triceps', 'triceps#1'],
  PL: ['vpull', 'hpull', 'hpull#1', 'reardelt', 'biceps', 'biceps#1', 'core'],
  LG: ['squat', 'hinge', 'lunge', 'legext', 'hamcurl', 'calf', 'core#1'],
};
const NAMES = {
  FA: 'Всё тело A',
  FB: 'Всё тело B',
  FC: 'Всё тело C',
  UP: 'Верх',
  LO: 'Низ',
  PU: 'Жимовой',
  PL: 'Тяговый',
  LG: 'Ноги',
};
// Дни → шаблоны («+1» сдвигает все варианты) и дни недели (0 = Пн), с отдыхом между нагрузкой на одни мышцы.
const SPLITS = {
  2: ['FA FB', [0, 3]],
  3: ['FA FB FC', [0, 2, 4]],
  4: ['UP LO UP+1 LO+1', [0, 1, 3, 4]],
  5: ['PU PL LG UP+1 LO+1', [0, 1, 2, 4, 5]],
  6: ['PU PL LG PU+1 PL+1 LG+1', [0, 1, 2, 3, 4, 5]],
};

export const PHASES = [
  { name: 'Вход', note: 'Оставляй 2–3 повтора в запасе, отрабатывай технику', d: 0 },
  { name: 'Рост', note: 'Прибавь вес или повтор к прошлой неделе', d: 0 },
  { name: 'Пик', note: '+1 подход к базовым, 1 повтор в запасе', d: 1 },
  { name: 'Разгрузка', note: '−1 подход и вес −15%: восстановление перед новым циклом', d: -1 },
];
export const phase = (week) => PHASES[(week - 1) % 4];

const bmiOf = (p) => p.weight / (p.height / 100) ** 2;

export function metrics(p) {
  const bmi = bmiOf(p);
  const bmr = 10 * p.weight + 6.25 * p.height - 5 * p.age + (p.sex === 'm' ? 5 : -161); // Миффлин — Сан Жеор
  const tdee = bmr * (p.days <= 2 ? 1.375 : p.days <= 4 ? 1.55 : 1.725);
  const kcal = Math.round((tdee * (p.goal === 'cut' ? 0.85 : 1.1)) / 10) * 10;
  const lean = Math.min(p.weight, 25 * (p.height / 100) ** 2); // БЖУ от веса при ИМТ 25, иначе при ожирении завышено
  const protein = Math.round(lean * (p.goal === 'cut' ? 2 : 1.8));
  const fat = Math.round(lean * 0.9);
  const carbs = Math.max(0, Math.round((kcal - protein * 4 - fat * 9) / 4));
  const label = bmi < 18.5 ? 'ниже нормы' : bmi < 25 ? 'норма' : bmi < 30 ? 'выше нормы' : 'ожирение';
  return { bmi: Math.round(bmi * 10) / 10, label, kcal, protein, fat, carbs };
}

export function options(slot, p) {
  const ban = (p.limits || []).join('') + (p.age >= 50 || bmiOf(p) >= 30 ? 'bw' : '');
  return SLOTS[slot].list.filter(([, , lvl, f]) => lvl <= p.level && ![...f].some((c) => ban.includes(c)));
}

// в том же порядке, что и упражнения: крупные группы первыми
const groupTitle = (g) =>
  g
    .slice()
    .sort((a, b) => GROUPS[b][1] - GROUPS[a][1])
    .map((k, i) => (i ? GROUPS[k][0].toLowerCase() : GROUPS[k][0]))
    .join(' + ');

// Дни программы: свой сплит (p.split) или автоматический шаблон по числу дней.
function daysOf(p, keep, pr) {
  if (p.split)
    return p.split.map(({ wd, g }) => ({
      wd,
      shift: 0,
      title: groupTitle(g),
      slots: customSlots(g, keep, p),
      prio: !!pr?.[3].some((k) => g.includes(k)),
    }));
  const [codes, wd] = SPLITS[p.days];
  const list = codes.split(' ');
  return list.map((code, d) => {
    const [t, shift = 0] = code.split('+');
    const twice = list.filter((c) => c.startsWith(t)).length > 1;
    return {
      wd: wd[d],
      shift: +shift,
      title: NAMES[t] + (twice ? (+shift ? ' B' : ' A') : ''),
      // всё в слоте под запретом (ограничения) — пропускаем
      slots: T[t].filter((s) => options(s.split('#')[0], p).length).slice(0, keep),
      prio: !!pr?.[2].includes(t),
    };
  });
}

const slotOf = (id) => Object.keys(SLOTS).find((k) => SLOTS[k].list.some((r) => r[0] === id));

// mods — ручные правки: add {день: [id]}, hide [ключ], edits {ключ: {sets, lo, hi}}
export function buildPlan(p, swaps = {}, mods = {}) {
  const keep = Math.min([5, 6, 7][p.level], TIMES[p.time] ?? 7);
  const pr = PRIO[p.prio];
  return daysOf(p, keep, pr).map(({ wd, shift, title, slots: list, prio }, d) => {
    const slots = list.map((s, pos) => [s, `${d}-${pos}`]);
    if (prio) {
      const n = slots.filter(([s]) => s.split('#')[0] === pr[1]).length; // следующий вариант, чтобы не повторить
      slots.splice(1, 0, [`${pr[1]}#${n}`, `${d}-p`]);
    }
    (mods.add?.[d] || []).forEach((id, i) => slots.push([`=${id}`, `${d}-x${i}`]));
    if (p.goal === 'cut') slots.push(['cardio', `${d}-c`]);
    const items = slots
      .map(([s, key]) => {
        const fixed = s[0] === '=' && s.slice(1); // добавлено вручную
        const [slot, v = 0] = fixed ? [slotOf(fixed)] : s.split('#');
        const opts = options(slot, p);
        const [id, ru] =
          opts.find((o) => o[0] === swaps[key]) ||
          (fixed ? SLOTS[slot].list.find((r) => r[0] === fixed) : opts[(+v + shift) % opts.length]);
        const { m, base, lower } = SLOTS[slot];
        const alts = opts.map(([i, r]) => [i, r]);
        const edit = mods.edits?.[key];
        return {
          key,
          slot,
          id,
          ru,
          muscle: m,
          base: !!base,
          lower: !!lower,
          prio: key.endsWith('p'),
          added: !!fixed,
          edit,
          alts,
        };
      })
      .filter((it, i, a) => !mods.hide?.includes(it.key) && a.findIndex((x) => x.id === it.id) === i);
    return { wd, day: WD[wd], title, items };
  });
}

export function dose(it, p, week) {
  const ph = phase(week);
  if (it.slot === 'cardio') return { sets: 1, reps: `${[20, 25, 30][p.level] - (ph.d < 0 ? 5 : 0)} мин`, rest: 0 };
  const mass = p.goal === 'mass';
  const delta = ph.d < 0 ? -1 : it.base ? ph.d : 0;
  if (it.edit) {
    const { sets, lo, hi } = it.edit; // ручные подходы/повторы, недельная волна сохраняется
    return { sets: Math.max(1, sets + delta), reps: `${lo}–${hi}`, rest: dose({ ...it, edit: null }, p, week).rest };
  }
  if (PLYO.has(it.id)) return { sets: ph.d < 0 ? 2 : 3, reps: '4–6', rest: 180 }; // прыжки: мало повторов, без волны
  const sets = (it.base && mass ? [3, 4, 4][p.level] : 3) + delta;
  const reps = it.base ? (mass ? (p.level && p.age < 50 ? '6–10' : '8–12') : '10–12') : mass ? '10–15' : '12–15';
  const rest = it.base ? 180 : 120; // база — 3 мин, изоляция — 2 мин
  return { sets: Math.max(2, sets), reps, rest };
}

const half = (x) => Math.round(x * 2) / 2;

const work = (e) => e?.sets.filter((s) => s?.ok && s.w > 0) || [];

// Двойная прогрессия: все подходы рабочим весом на верхней границе → +вес;
// две тренировки подряд ниже нижней границы на том же весе → −10%. prevs — прошлые сессии по порядку.
export function suggest(prevs, it, ds, week) {
  if (it.slot === 'cardio') return { w: null, text: 'Пульс 120–140: говорить можешь, петь уже нет' };
  const done = work(prevs.at(-1));
  if (!done.length)
    return {
      w: null,
      text: PLYO.has(it.id)
        ? 'Начни с лёгкого веса: гантели 2–5 кг или жилет'
        : 'Подбери вес: последние 2 повтора с усилием, техника чистая',
    };
  const w = Math.max(...done.map((s) => s.w));
  const [low, top] = ds.reps.split('–').map((x) => parseInt(x, 10));
  const miss = (e) => work(e).some((s) => s.w === w && s.r < low);
  if (phase(week).d < 0) {
    const x = half(w * 0.85);
    return { w: x, text: `Разгрузка: ${x} кг, без отказа` };
  }
  if (PLYO.has(it.id)) return { w, text: `Держи ${w} кг: в прыжках важны скорость и мягкое приземление, вес не прибавляем` };
  if (done.filter((s) => s.w === w).every((s) => s.r >= top)) {
    const x = w + (it.base ? (it.lower ? 5 : 2.5) : 1);
    return { w: x, text: `В прошлый раз ${w} кг × ${top}. Прибавляем: ${x} кг` };
  }
  if (miss(prevs.at(-1)) && miss(prevs.at(-2))) {
    const x = half(w * 0.9);
    return { w: x, text: `Две тренировки подряд меньше ${low} повторов на ${w} кг. Снижаем: ${x} кг` };
  }
  return { w, text: `Держи ${w} кг и добери до ${top} повторов` };
}

const has = (o, k) => Object.hasOwn(o, k);
const num = (x, a, b) => typeof x === 'number' && x >= a && x <= b;
const IDS = new Set(Object.values(SLOTS).flatMap((s) => s.list.map(([id]) => id)));

export const validProfile = (p) =>
  !!p &&
  (p.sex === 'm' || p.sex === 'f') &&
  has(GOALS, p.goal) &&
  has(SPLITS, p.days) &&
  num(p.level, 0, 2) &&
  num(p.age, 14, 80) &&
  num(p.height, 120, 230) &&
  num(p.weight, 35, 250) &&
  (p.time === undefined || has(TIMES, p.time)) &&
  (p.limits === undefined || (Array.isArray(p.limits) && p.limits.every((c) => has(LIMITS, c)))) &&
  (!p.prio || has(PRIO, p.prio)) &&
  (p.split === undefined || validSplit(p.split, p.days)) &&
  (p.bar === undefined || p.bar === 15 || p.bar === 20);

export const validSplit = (sp, days) =>
  Array.isArray(sp) &&
  sp.length === days &&
  new Set(sp.map((x) => x?.wd)).size === days &&
  sp.every(
    (x) =>
      Number.isInteger(x?.wd) &&
      num(x.wd, 0, 6) &&
      Array.isArray(x.g) &&
      x.g.length >= 1 &&
      x.g.length <= 4 &&
      new Set(x.g).size === x.g.length &&
      x.g.every((k) => has(GROUPS, k)),
  );

// Резервная копия — чужой файл: пропускаем только известную форму, иначе попадёт в innerHTML.
const okSet = (s) => s === null || (typeof s === 'object' && num(s.w ?? 0, 0, 1000) && num(s.r ?? 0, 0, 1000));
const okEntry = (e) =>
  e &&
  num(e.wk, 1, 1e4) &&
  num(e.d, 0, 6) &&
  (e.date === undefined || /^\d{4}-\d{2}-\d{2}$/.test(e.date)) &&
  Array.isArray(e.sets) &&
  e.sets.every(okSet);
const okBody = (x) =>
  x &&
  /^\d{4}-\d{2}-\d{2}$/.test(x.date) &&
  (x.w === null || num(x.w, 35, 250)) &&
  (x.waist === null || num(x.waist, 40, 200));
const okSession = (x) =>
  okEntry({ ...x, sets: [] }) &&
  /^\d{4}-\d{2}-\d{2}$/.test(x.date) &&
  num(x.dur, 0, 1e11) &&
  num(x.ton, 0, 1e7) &&
  num(x.sets, 0, 1000) &&
  Array.isArray(x.prs) &&
  x.prs.every((id) => IDS.has(id));
const KEY_RE = /^\d-(\d+|p|c|x\d+)$/;
export const validMods = (m) =>
  !!m &&
  typeof m === 'object' &&
  (m.add === undefined ||
    (typeof m.add === 'object' &&
      Object.entries(m.add).every(
        ([d, l]) => /^\d$/.test(d) && Array.isArray(l) && l.length <= 10 && l.every((id) => IDS.has(id)),
      ))) &&
  (m.hide === undefined || (Array.isArray(m.hide) && m.hide.every((k) => KEY_RE.test(k)))) &&
  (m.edits === undefined ||
    (typeof m.edits === 'object' &&
      Object.entries(m.edits).every(
        ([k, e]) =>
          KEY_RE.test(k) &&
          Number.isInteger(e?.sets) &&
          num(e.sets, 1, 10) &&
          Number.isInteger(e.lo) &&
          Number.isInteger(e.hi) &&
          num(e.lo, 1, 50) &&
          num(e.hi, e.lo, 60),
      )));

// Переносы тренировок: { 'неделя-номер тренировки': день недели 0–6 }.
export const validMoves = (m) =>
  !!m &&
  typeof m === 'object' &&
  !Array.isArray(m) &&
  Object.entries(m).every(([k, v]) => /^\d+-\d$/.test(k) && Number.isInteger(v) && v >= 0 && v <= 6);

export const validBackup = (b) =>
  !!b &&
  validProfile(b.p) &&
  num(b.start, 0, 1e14) &&
  !!b.log &&
  typeof b.log === 'object' &&
  Object.entries(b.log).every(([id, list]) => IDS.has(id) && Array.isArray(list) && list.every(okEntry)) &&
  !!b.swaps &&
  typeof b.swaps === 'object' &&
  Object.values(b.swaps).every((v) => IDS.has(v)) &&
  (b.body === undefined || (Array.isArray(b.body) && b.body.every(okBody))) &&
  (b.sessions === undefined || (Array.isArray(b.sessions) && b.sessions.every(okSession))) &&
  (b.mods === undefined || validMods(b.mods)) &&
  (b.moves === undefined || validMoves(b.moves)) &&
  (b.run === undefined || (okEntry({ ...b.run, sets: [] }) && num(b.run.start, 0, 1e14)));

// Штанга с олимпийским грифом 20 кг — для калькулятора блинов и разминки «пустой гриф».
const BAR = new Set([
  'Barbell_Squat',
  'Front_Barbell_Squat',
  'Romanian_Deadlift',
  'Barbell_Deadlift',
  'Barbell_Walking_Lunge',
  'Barbell_Bench_Press_-_Medium_Grip',
  'Barbell_Incline_Bench_Press_-_Medium_Grip',
  'Standing_Military_Press',
  'Bent_Over_Barbell_Row',
  'Close-Grip_Barbell_Bench_Press',
  'Barbell_Hip_Thrust',
  'Barbell_Glute_Bridge',
]);
export const isBar = (id) => BAR.has(id);
// Упражнения с гантелями: вес вводится за одну гантель (шаг прогрессии рассчитан на неё).
const DB = new Set([
  'Stiff-Legged_Dumbbell_Deadlift',
  'Dumbbell_Lunges',
  'Split_Squat_with_Dumbbells',
  'Dumbbell_Bench_Press',
  'Incline_Dumbbell_Press',
  'Dumbbell_Shoulder_Press',
  'Arnold_Dumbbell_Press',
  'Dumbbell_Flyes',
  'Incline_Dumbbell_Flyes',
  'Dumbbell_Step_Ups',
  'One-Arm_Dumbbell_Row',
  'Side_Lateral_Raise',
  'One-Arm_Incline_Lateral_Raise',
  'Seated_Bent-Over_Rear_Delt_Raise',
  'Dumbbell_Alternate_Bicep_Curl',
  'Hammer_Curls',
  'Seated_Triceps_Press',
]);
export const isDb = (id) => DB.has(id);
// Прыжковые упражнения с весом: 4–6 повторов, без разминки и автоприбавки веса.
const PLYO = new Set(['Front_Box_Jump']);
export const isPlyo = (id) => PLYO.has(id);

export const e1rm = (w, r) => Math.round(w * (1 + r / 30) * 10) / 10; // формула Эпли

// Разминка к рабочему весу: 40% × 10, 60% × 5, 80% × 3 (шаг 2,5 кг, не легче грифа; bar = 0 — не штанга).
export function warmup(w, bar = 0) {
  if (!(w > 0)) return [];
  const sets = [];
  for (const [k, r] of [
    [0.4, 10],
    [0.6, 5],
    [0.8, 3],
  ]) {
    const x = Math.max(bar, Math.round((w * k) / 2.5) * 2.5);
    if (x > 0 && x < w && x !== sets.at(-1)?.[0]) sets.push([x, r]);
  }
  return sets;
}

// Блины на одну сторону грифа (20 или 15 кг); null — если вес не собрать стандартными блинами.
export function plates(w, bar = 20) {
  let side = (w - bar) / 2;
  if (!(side > 0)) return null;
  const out = [];
  for (const p of [25, 20, 15, 10, 5, 2.5, 1.25])
    while (side >= p - 1e-9) {
      out.push(p);
      side -= p;
    }
  return side > 1e-9 ? null : out;
}
