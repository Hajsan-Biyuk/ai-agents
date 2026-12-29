// node Forma/plan.test.mjs
import assert from "node:assert/strict";
import { existsSync } from "node:fs";
import { SLOTS } from "./exercises.js";
import { TECH } from "./technique.js";
import { FIG, scene } from "./figures.js";
import {
  GROUPS,
  PRIO,
  preset,
  validMods,
  validSplit,
  buildPlan,
  dose,
  e1rm,
  metrics,
  options,
  plates,
  suggest,
  validBackup,
  validMoves,
  validProfile,
  warmup,
} from "./plan.js";

const P = {
  sex: "m",
  age: 30,
  height: 180,
  weight: 80,
  goal: "mass",
  level: 1,
  days: 3,
};

// У каждого слота есть безопасный вариант для новичка; у каждого упражнения фото, схема и техника.
for (const [slot, s] of Object.entries(SLOTS)) {
  assert.ok(options(slot, { ...P, level: 0, age: 60 }).length >= 2, slot);
  for (const [id] of s.list) {
    assert.ok(FIG[id], `иллюстрация: ${id}`);
    for (const f of [0, 1]) assert.ok(existsSync(new URL(`img/${id}/${f}.webp`, import.meta.url)), `фото: ${id}`);
    for (const k of [0, 0.5, 1])
      assert.ok(!/NaN|undefined/.test(scene(id, k)), `поза ${id} ${k}`);
    assert.equal(TECH[id]?.length, 3, `техника: ${id}`);
  }
}

// Все комбинации собираются: верное число дней, упражнений хватает, без повторов в дне.
for (const days of [2, 3, 4, 5, 6])
  for (const level of [0, 1, 2])
    for (const goal of ["mass", "cut"])
      for (const age of [25, 60])
        for (const time of [45, 60, 90])
          for (const prio of ["", ...Object.keys(PRIO)])
            for (const limits of [[], ["k", "b", "s"]]) {
              const p = { ...P, days, level, goal, age, time, prio, limits };
              assert.ok(validProfile(p));
              const plan = buildPlan(p);
              assert.equal(plan.length, days);
              for (const d of plan) {
                const n = d.items.filter((i) => i.slot !== "cardio").length;
                const max =
                  Math.min([5, 6, 7][level], { 45: 4, 60: 6, 90: 7 }[time]) + 1;
                assert.ok(
                  n >= 3 && n <= max,
                  `${JSON.stringify(p)} ${d.title}: ${n}`,
                );
                const ids = d.items.map((i) => i.id);
                assert.equal(
                  new Set(ids).size,
                  ids.length,
                  `${d.title}: ${ids}`,
                );
                for (let w = 1; w <= 4; w++)
                  assert.ok(dose(d.items[0], p, w).sets >= 2);
              }
            }

// 50+: без осевой нагрузки; новичок не получает штангу в приседе.
const old = buildPlan({ ...P, age: 55, level: 2 }).flatMap((d) =>
  d.items.map((i) => i.id),
);
assert.ok(!old.includes("Barbell_Squat") && !old.includes("Pullups"));
assert.equal(buildPlan({ ...P, level: 0 })[0].items[0].id, "Hack_Squat");
assert.equal(buildPlan(P)[0].items[0].id, "Barbell_Squat");

// Колени: без выпадов и разгибаний; присед остаётся только жимом ногами.
const knees = buildPlan({ ...P, days: 4, limits: ["k"] })[1].items.map(
  (i) => i.id,
);
assert.ok(
  knees.includes("Leg_Press") &&
    !knees.some((id) => /Lunge|Extension|Squat/.test(id)),
  knees,
);

// Акцент на ягодицы: второе упражнение в днях ног, в днях верха нет.
const g = buildPlan({ ...P, days: 4, prio: "glutes" });
assert.equal(g[1].items[1].slot, "glute");
assert.ok(!g[0].items.some((i) => i.slot === "glute"));

// Замена: выбранное упражнение из списка; чужой id игнорируется.
assert.equal(buildPlan(P, { "0-0": "Leg_Press" })[0].items[0].id, "Leg_Press");
assert.equal(
  buildPlan(P, { "0-0": "Butterfly" })[0].items[0].id,
  "Barbell_Squat",
);

// Метрики: 30 лет, 180 см, 80 кг, 3 дня, набор → BMR 1780, ×1.55 ×1.1 = 3035 → 3030.
const m = metrics(P);
assert.deepEqual(
  [m.bmi, m.label, m.kcal, m.protein, m.fat],
  [24.7, "норма", 3030, 144, 72],
);
assert.equal(metrics({ ...P, weight: 150 }).protein, 146); // от веса при ИМТ 25, не 270

// Прогрессия (присед, 6–10 повторов).
const it = buildPlan(P)[0].items[0];
const ds = dose(it, P, 2);
const s = (w, r) => ({
  sets: [
    { ok: 1, w, r },
    { ok: 1, w, r },
  ],
});
assert.equal(suggest([], it, ds, 2).w, null);
assert.equal(suggest([s(100, 10)], it, ds, 2).w, 105);
assert.equal(suggest([s(100, 8)], it, ds, 2).w, 100);
assert.equal(suggest([s(100, 5)], it, ds, 2).w, 100); // один провал — держим
assert.equal(suggest([s(100, 5), s(100, 4)], it, ds, 2).w, 90); // два подряд — минус 10%
assert.equal(suggest([s(90, 5), s(100, 4)], it, ds, 2).w, 100); // разный вес — не считаем
assert.equal(suggest([s(100, 10)], it, ds, 4).w, 85);
assert.deepEqual([dose(it, P, 3).sets, dose(it, P, 4).sets], [5, 3]);
// Прыжки на куб: 3 × 4–6 (разгрузка — 2), вес не растёт даже на верхней границе.
const jump = { ...it, id: "Front_Box_Jump" };
assert.deepEqual([dose(jump, P, 3).sets, dose(jump, P, 3).reps, dose(jump, P, 4).sets], [3, "4–6", 2]);
assert.equal(suggest([s(10, 6)], jump, dose(jump, P, 2), 2).w, 10);

// Резервная копия: своя проходит, мусор и HTML — нет.
const ok = {
  p: P,
  start: 1,
  swaps: { "0-0": "Leg_Press" },
  log: {
    Leg_Press: [{ wk: 1, d: 0, sets: [null, { ok: true, w: 50, r: 10 }] }],
  },
};
assert.ok(validBackup(ok));
assert.ok(!validBackup({ ...ok, log: { "<img onerror=alert(1)>": [] } }));
assert.ok(
  !validBackup({
    ...ok,
    log: { Leg_Press: [{ wk: 1, d: 0, sets: [{ w: '"><script>' }] }] },
  }),
);
assert.ok(!validBackup({ ...ok, swaps: null }));
// переносы тренировок
assert.ok(validMoves({ "3-2": 1 }) && validBackup({ ...ok, moves: { "3-2": 1 } }));
for (const bad of [{ "3-2": 7 }, { "3-2": "1" }, { x: 1 }, [1], null])
  assert.ok(!validBackup({ ...ok, moves: bad }), JSON.stringify(bad));
assert.ok(
  !validBackup({
    ...ok,
    log: { Leg_Press: [{ wk: 1, d: 0, date: "<img onerror=x>", sets: [] }] },
  }),
);
assert.ok(!validBackup({ ...ok, p: { ...P, days: 9 } }));
assert.ok(!validBackup(null));

// Свой сплит: пример заказчика — Пн грудь+трицепс, Ср спина+бицепс, Пт ноги+плечи.
const cs = buildPlan({ ...P, time: 60, split: preset(3) });
assert.deepEqual(
  cs.map((d) => `${d.day} ${d.title}`),
  ["Пн Грудь + трицепс", "Ср Спина + бицепс", "Пт Ноги + плечи"],
);
assert.deepEqual(
  cs[0].items.map((i) => i.slot),
  ["hpush", "incline", "chestiso", "hpush", "triceps", "triceps"], // крупная группа первой, 4 : 2
);
assert.deepEqual(
  cs[2].items.map((i) => i.slot),
  ["squat", "hinge", "lunge", "legext", "vpush", "lateral"],
);
// Акцент на ягодицы попадает только в день с ногами/ягодицами.
const csg = buildPlan({ ...P, split: preset(3), prio: "glutes" });
assert.ok(
  csg[2].items.some((i) => i.prio) && !csg[0].items.some((i) => i.prio),
);
// Любая группа и пара групп собираются при любых ограничениях: ≥1 упражнение, без повторов.
const keys = Object.keys(GROUPS);
for (const a of keys)
  for (const b of [null, ...keys])
    for (const limits of [[], ["k", "b", "s"]])
      for (const level of [0, 2]) {
        if (a === b) continue;
        const g = b ? [a, b] : [a];
        const p = {
          ...P,
          level,
          limits,
          days: 2,
          split: [
            { wd: 0, g },
            { wd: 3, g: ["core"] },
          ],
        };
        assert.ok(validProfile(p), JSON.stringify(g));
        const ids = buildPlan(p)[0].items.map((i) => i.id);
        assert.ok(
          ids.length >= 1 && new Set(ids).size === ids.length,
          `${g} ${limits}: ${ids}`,
        );
      }
// Проверка сплита: число дней, уникальные дни недели, известные группы.
assert.ok(validSplit(preset(5), 5));
assert.ok(!validSplit(preset(3), 4));
assert.ok(
  !validSplit(
    [
      { wd: 0, g: ["chest"] },
      { wd: 0, g: ["back"] },
    ],
    2,
  ),
);
assert.ok(
  !validSplit(
    [
      { wd: 0, g: [] },
      { wd: 1, g: ["back"] },
    ],
    2,
  ),
);
assert.ok(
  !validSplit(
    [
      { wd: 0, g: ["<b>"] },
      { wd: 1, g: ["back"] },
    ],
    2,
  ),
);
for (const n of [2, 3, 4, 5, 6])
  assert.ok(validSplit(preset(n), n), `preset ${n}`);

// Ручные правки: добавить, скрыть, свои подходы/повторы с недельной волной.
const mods = {
  add: { 0: ["Hammer_Curls"] },
  hide: ["0-1"],
  edits: { "0-0": { sets: 5, lo: 3, hi: 5 } },
};
const md = buildPlan(P, {}, mods)[0];
assert.ok(
  md.items.some((i) => i.id === "Hammer_Curls" && i.added && i.key === "0-x0"),
);
assert.ok(!md.items.some((i) => i.key === "0-1"));
assert.deepEqual(
  [1, 3, 4]
    .map((w) => dose(md.items[0], P, w))
    .map((x) => `${x.sets}×${x.reps}`),
  ["5×3–5", "6×3–5", "4×3–5"],
);
assert.ok(validMods(mods));
assert.ok(!validMods({ add: { 0: ["<img>"] } }));
assert.ok(!validMods({ edits: { "0-0": { sets: 5, lo: 8, hi: 3 } } }));
assert.ok(!validMods({ hide: ['"><b>'] }));
assert.ok(validBackup({ ...ok, mods }));

// Разминка, блины, 1ПМ.
assert.deepEqual(warmup(100, 20), [
  [40, 10],
  [60, 5],
  [80, 3],
]);
assert.deepEqual(warmup(30, 20), [
  [20, 10],
  [25, 3],
]); // не легче грифа, без повторов веса
assert.deepEqual(warmup(20, 20), []);
assert.deepEqual(warmup(10, 0), [
  [5, 10],
  [7.5, 3],
]);
assert.deepEqual(plates(100), [25, 15]);
assert.deepEqual(plates(62.5), [20, 1.25]);
assert.equal(plates(20), null);
assert.deepEqual(plates(50, 15), [15, 2.5]); // женский гриф 15 кг
assert.deepEqual(warmup(40, 15), [
  [15, 10],
  [25, 5],
  [32.5, 3],
]);
assert.equal(plates(61), null); // 20,5 на сторону не собрать
assert.equal(e1rm(100, 5), 116.7);

// Копия с телом и историей тренировок.
const full = {
  ...ok,
  body: [{ date: "2026-12-02", w: 75, waist: null }],
  sessions: [
    {
      wk: 1,
      d: 0,
      date: "2026-12-02",
      dur: 3600000,
      ton: 5000,
      sets: 20,
      prs: ["Leg_Press"],
    },
  ],
};
assert.ok(validBackup(full));
assert.ok(
  !validBackup({ ...full, body: [{ date: "<b>", w: 75, waist: null }] }),
);
assert.ok(
  !validBackup({
    ...full,
    sessions: [{ ...full.sessions[0], prs: ["<img>"] }],
  }),
);

console.log("ok");
