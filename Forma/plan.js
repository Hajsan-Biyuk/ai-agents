import { SLOTS } from './exercises.js';

export const LEVELS = ['Новичок', 'Средний', 'Опытный'];
export const GOALS = { cut: 'Похудение', mass: 'Набор мышц' };
export const WD = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];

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
  const safe = p.age >= 50 || bmiOf(p) >= 30;
  return SLOTS[slot].list.filter(([, , lvl, ax]) => lvl <= p.level && !(safe && ax));
}

export function buildPlan(p, swaps = {}) {
  const [codes, wd] = SPLITS[p.days];
  const list = codes.split(' ');
  const keep = [5, 6, 7][p.level];
  return list.map((code, d) => {
    const [t, shift = 0] = code.split('+');
    const twice = list.filter((c) => c.startsWith(t)).length > 1;
    const slots = T[t].slice(0, keep).concat(p.goal === 'cut' ? ['cardio'] : []);
    const items = slots.map((s, pos) => {
      const [slot, v = 0] = s.split('#');
      const opts = options(slot, p);
      const key = `${d}-${pos}`;
      const [id, ru] = opts[(+v + +shift + (swaps[key] || 0)) % opts.length];
      const { m, base, lower } = SLOTS[slot];
      return { key, slot, id, ru, muscle: m, base: !!base, lower: !!lower, alts: opts.length };
    });
    return { wd: wd[d], day: WD[wd[d]], title: NAMES[t] + (twice ? (+shift ? ' B' : ' A') : ''), items };
  });
}

export function dose(it, p, week) {
  const ph = phase(week);
  if (it.slot === 'cardio') return { sets: 1, reps: `${[20, 25, 30][p.level] - (ph.d < 0 ? 5 : 0)} мин`, rest: 0 };
  const mass = p.goal === 'mass';
  const sets = (it.base && mass ? [3, 4, 4][p.level] : 3) + (ph.d < 0 ? -1 : it.base ? ph.d : 0);
  const reps = it.base ? (mass ? (p.level && p.age < 50 ? '6–10' : '8–12') : '10–12') : mass ? '10–15' : '12–15';
  const rest = (it.base ? (mass ? 120 : 75) : mass ? 75 : 45) + (p.age >= 50 ? 30 : 0);
  return { sets: Math.max(2, sets), reps, rest };
}

const half = (x) => Math.round(x * 2) / 2;

// Двойная прогрессия: все подходы рабочим весом на верхней границе повторов → прибавляем вес.
export function suggest(prev, it, ds, week) {
  if (it.slot === 'cardio') return { w: null, text: 'Пульс 120–140: говорить можешь, петь уже нет' };
  const done = prev?.sets.filter((s) => s?.ok && s.w > 0) || [];
  if (!done.length) return { w: null, text: 'Подбери вес: последние 2 повтора с усилием, техника чистая' };
  const w = Math.max(...done.map((s) => s.w));
  const top = parseInt(ds.reps.split('–')[1], 10);
  if (phase(week).d < 0) {
    const x = half(w * 0.85);
    return { w: x, text: `Разгрузка: ${x} кг, без отказа` };
  }
  if (done.filter((s) => s.w === w).every((s) => s.r >= top)) {
    const x = w + (it.base ? (it.lower ? 5 : 2.5) : 1);
    return { w: x, text: `В прошлый раз ${w} кг × ${top}. Прибавляем: ${x} кг` };
  }
  return { w, text: `Держи ${w} кг и добери до ${top} повторов` };
}
