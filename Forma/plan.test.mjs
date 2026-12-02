// node Forma/plan.test.mjs
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { SLOTS } from './exercises.js';
import { buildPlan, dose, metrics, options, suggest } from './plan.js';

const dir = new URL('.', import.meta.url).pathname;
const P = { sex: 'm', age: 30, height: 180, weight: 80, goal: 'mass', level: 1, days: 3 };

// У каждого слота есть безопасный вариант для новичка, и все фото на месте.
for (const [slot, s] of Object.entries(SLOTS)) {
  assert.ok(options(slot, { ...P, level: 0, age: 60 }).length >= 2, slot);
  for (const [id] of s.list) for (const f of [0, 1]) assert.ok(existsSync(`${dir}img/${id}/${f}.jpg`), id);
}

// Все комбинации собираются; число дней и упражнений верное, без повторов в дне.
for (const days of [2, 3, 4, 5, 6])
  for (const level of [0, 1, 2])
    for (const goal of ['mass', 'cut'])
      for (const age of [25, 60]) {
        const p = { ...P, days, level, goal, age };
        const plan = buildPlan(p);
        assert.equal(plan.length, days);
        for (const d of plan) {
          assert.equal(d.items.length, [5, 6, 7][level] + (goal === 'cut'));
          const ids = d.items.map((i) => i.id);
          assert.equal(new Set(ids).size, ids.length, `${days}/${level}/${goal}/${d.title}: ${ids}`);
          for (let w = 1; w <= 4; w++) assert.ok(dose(d.items[0], p, w).sets >= 2);
        }
      }

// 50+: без осевой нагрузки; новичок не получает штангу в приседе.
const old = buildPlan({ ...P, age: 55, level: 2 }).flatMap((d) => d.items.map((i) => i.id));
assert.ok(!old.includes('Barbell_Squat') && !old.includes('Pullups'));
assert.equal(buildPlan({ ...P, level: 0 })[0].items[0].id, 'Hack_Squat');
assert.equal(buildPlan(P)[0].items[0].id, 'Barbell_Squat');

// Замена: следующий вариант слота.
assert.equal(buildPlan(P, { '0-0': 1 })[0].items[0].id, 'Hack_Squat');

// Метрики: 30 лет, 180 см, 80 кг, 3 дня, набор → BMR 1780, ×1.55 ×1.1 = 3035 → 3030.
const m = metrics(P);
assert.deepEqual([m.bmi, m.label, m.kcal, m.protein, m.fat], [24.7, 'норма', 3030, 144, 72]);
assert.equal(metrics({ ...P, weight: 150 }).protein, 146); // от веса при ИМТ 25, не 270

// Прогрессия.
const it = buildPlan(P)[0].items[0];
const ds = dose(it, P, 2);
const sets = (w, r) => ({
  sets: [
    { ok: 1, w, r },
    { ok: 1, w, r },
  ],
});
assert.equal(suggest(null, it, ds, 2).w, null);
assert.equal(suggest(sets(100, 10), it, ds, 2).w, 105);
assert.equal(suggest(sets(100, 8), it, ds, 2).w, 100);
assert.equal(suggest(sets(100, 10), it, ds, 4).w, 85);
assert.deepEqual([dose(it, P, 3).sets, dose(it, P, 4).sets], [5, 3]);

console.log('ok');
