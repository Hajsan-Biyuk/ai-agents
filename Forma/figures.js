// Иллюстрации упражнений: SVG, анатомический силуэт атлета, вид сбоку или спереди.
// Поза — точки и углы; локти и колени считаются через IK. Анимация — переход между позами a и b
// (b перечисляет только то, что меняется). Кадр подбирается по габаритам фигуры в браузере.
import { SLOTS } from "./exercises.js";

const B = {
  torso: 62,
  neck: 9,
  head: 12.5,
  ua: 37,
  fa: 33,
  th: 51,
  sh: 49,
  foot: 19,
};
const ARM = B.ua + B.fa;
const LEG = B.th + B.sh;
const FLOOR = 244;
const DEPTH = [6, -3]; // смещение дальних рук и ног — объём

// Профили конечностей: [доля длины, ширина сзади (+perp), ширина спереди].
const PROF = {
  th: [
    [0, 13, 12.5],
    [0.15, 13, 14],
    [0.4, 11.5, 13.5],
    [0.7, 9.5, 11],
    [0.88, 7.5, 9],
    [1, 6.5, 6.5],
  ],
  sh: [
    [0, 6.5, 6],
    [0.2, 9.5, 5.5],
    [0.38, 9, 5],
    [0.65, 5.5, 4.2],
    [0.9, 3.8, 3.8],
    [1, 3.8, 4],
  ],
  ua: [
    [0, 9, 9.5],
    [0.15, 10, 10],
    [0.35, 8.5, 8.5],
    [0.55, 8.2, 8.6],
    [0.8, 6.5, 6.8],
    [1, 5.5, 5.2],
  ],
  fa: [
    [0, 5.5, 5.5],
    [0.2, 6.8, 7],
    [0.5, 5.5, 5.2],
    [0.85, 3.8, 3.8],
    [1, 3.4, 3.4],
  ],
};
// Корпус сбоку: [доля от таза к плечам, смещение вперёд(+)/назад(−)].
const TORSO = [
  [-0.1, 9],
  [0.12, 11],
  [0.32, 10.5],
  [0.52, 13],
  [0.66, 18],
  [0.8, 16.5],
  [0.94, 11],
  [1.03, 6],
  [1.07, -3],
  [0.98, -11],
  [0.82, -15.5],
  [0.62, -14],
  [0.42, -10.5],
  [0.24, -12],
  [0.08, -16.5],
  [-0.08, -14],
];
// Корпус спереди: [доля, полуширина].
const TORSO_F = [
  [-0.1, 14],
  [0.12, 13.5],
  [0.36, 12],
  [0.6, 15],
  [0.8, 18.5],
  [0.93, 17],
  [1.0, 7.5],
  [1.05, 5],
];
// Голова в профиль: [вперёд, вверх] в радиусах.
const HEAD = [
  [-0.98, 0.05],
  [-0.8, 0.68],
  [-0.2, 1.02],
  [0.45, 0.92],
  [0.82, 0.55],
  [0.9, 0.22],
  [1.08, 0.02],
  [0.93, -0.14],
  [0.98, -0.3],
  [0.88, -0.5],
  [0.82, -0.72],
  [0.45, -0.88],
  [0.05, -0.72],
  [-0.55, -0.62],
  [-0.9, -0.35],
];
const HAIR = [
  [-1.06, 0.05],
  [-0.86, 0.75],
  [-0.2, 1.1],
  [0.5, 1.0],
  [0.78, 0.62],
  [0.45, 0.72],
  [-0.1, 0.62],
  [-0.55, 0.35],
  [-0.78, -0.2],
];
const HAIR_F = [
  [-1.06, 0.1],
  [-0.95, 0.68],
  [-0.5, 1.04],
  [0, 1.1],
  [0.5, 1.04],
  [0.95, 0.68],
  [1.06, 0.1],
  [0.82, 0.48],
  [0.3, 0.7],
  [-0.3, 0.7],
  [-0.82, 0.48],
];

const add = (a, b) => [a[0] + b[0], a[1] + b[1]];
const sub = (a, b) => [a[0] - b[0], a[1] - b[1]];
const mul = (a, k) => [a[0] * k, a[1] * k];
const len = (a) => Math.hypot(a[0], a[1]);
const unit = (a) => mul(a, 1 / (len(a) || 1));
const perp = (a) => [-a[1], a[0]];
const dir = (deg) => [
  Math.cos((deg * Math.PI) / 180),
  Math.sin((deg * Math.PI) / 180),
];
const ang = (v) => (Math.atan2(v[1], v[0]) * 180) / Math.PI;
const f = (p) => `${p[0].toFixed(1)} ${p[1].toFixed(1)}`;
const circle = (c, r, attrs = "") =>
  `<circle cx="${c[0].toFixed(1)}" cy="${c[1].toFixed(1)}" r="${r}" ${attrs}/>`;

// Двухзвенная IK: сустав между P и T; bend выбирает сторону сгиба. Цель дальше длины — конечность прямая.
function ik(P, T, a, b, bend) {
  const u = unit(sub(T, P));
  const d = Math.min(
    Math.max(len(sub(T, P)), Math.abs(a - b) + 0.01),
    a + b - 0.01,
  );
  const x = (a * a - b * b + d * d) / (2 * d);
  const mid = add(
    add(P, mul(u, x)),
    mul(perp(u), Math.sqrt(Math.max(0, a * a - x * x)) * bend),
  );
  return [mid, add(P, mul(u, d))];
}

// Сглаженная кривая через точки (Catmull-Rom → Безье).
function smooth(P, closed = true) {
  let s = `M${f(P[0])}`;
  const n = P.length;
  for (let i = 0; i < (closed ? n : n - 1); i++) {
    const at = (k) =>
      P[closed ? (i + k + n) % n : Math.min(Math.max(i + k, 0), n - 1)];
    const [p0, p1, p2, p3] = [at(-1), at(0), at(1), at(2)];
    s += `C${f(add(p1, mul(sub(p2, p0), 1 / 6)))} ${f(sub(p2, mul(sub(p3, p1), 1 / 6)))} ${f(p2)}`;
  }
  return closed ? `${s}Z` : s;
}

function width(prof, t) {
  for (let i = 1; i < prof.length; i++)
    if (t <= prof[i][0]) {
      const [t0, b0, f0] = prof[i - 1];
      const [t1, b1, f1] = prof[i];
      const k = (t - t0) / (t1 - t0);
      return [b0 + (b1 - b0) * k, f0 + (f1 - f0) * k];
    }
  return prof.at(-1).slice(1);
}

// Система координат звена p→q: точка по доле длины t и смещению o (+ — сторона perp).
function frame(p, q) {
  const u = unit(sub(q, p));
  const n = perp(u);
  const L = len(sub(q, p));
  return (t, o) => add(add(p, mul(u, t * L)), mul(n, o));
}

// Контур конечности по профилю, с округлыми концами.
function limb(p, q, prof) {
  const P = frame(p, q);
  const L = len(sub(q, p)) || 1;
  const [, b0, f0] = prof[0];
  const [, b1, f1] = prof.at(-1);
  return smooth([
    P(-(b0 + f0) / 2 / L, 0),
    ...prof.map(([t, b]) => P(t, b)),
    P(1 + (b1 + f1) / 2 / L, 0),
    ...prof.map(([t, , fr]) => P(t, -fr)).reverse(),
  ]);
}

// Мышца на одной стороне конечности (side +1 / −1) или по центру (side 0).
function belly(p, q, prof, side, t0, t1) {
  const P = frame(p, q);
  const ts = Array.from({ length: 6 }, (_, i) => t0 + ((t1 - t0) * i) / 5);
  if (!side)
    return smooth([
      ...ts.map((t) => P(t, width(prof, t)[0] * 0.62)),
      ...ts.reverse().map((t) => P(t, -width(prof, t)[1] * 0.62)),
    ]);
  const w = (t) => width(prof, t)[side > 0 ? 0 : 1];
  return smooth([
    ...ts.map((t) => P(t, side * (w(t) - 1.2))),
    ...ts
      .slice(1, -1)
      .reverse()
      .map((t) => P(t, side * w(t) * 0.25)),
  ]);
}

// ---------- Суставы ----------

// Цель кисти: hand — от плеча в осях корпуса (доли руки); handS — от плеча в осях мира; handW — точка мира;
// handH — от таза в осях корпуса, px.
function target(p, key, J, sh, mirror = 1) {
  if (p[`${key}W`]) return p[`${key}W`];
  if (p[`${key}H`])
    return J.at(p[`${key}H`][0] / B.torso, p[`${key}H`][1] * mirror);
  if (p[`${key}S`])
    return add(sh, mul([p[`${key}S`][0] * mirror, p[`${key}S`][1]], ARM));
  if (p[key])
    return add(
      sh,
      add(mul(J.d, p[key][0] * ARM), mul(J.n, p[key][1] * ARM * mirror)),
    );
  return null;
}

function sideJoints(p) {
  const hip = p.hipA ? add(p.ankle, mul(p.hipA, LEG)) : p.hip;
  const d = dir(p.torso);
  const n = perp(d);
  const at = (t, o) => add(add(hip, mul(d, t * B.torso)), mul(n, o));
  const J = { hip, d, n, at, neck: at(1, 0), sh: at(0.88, -2) };
  J.head = add(J.neck, mul(dir(p.neck ?? p.torso), B.neck + B.head));
  const z = p.armZ ?? 1;
  [J.elbow, J.wrist] = ik(
    J.sh,
    target(p, "hand", J, J.sh),
    B.ua * z,
    B.fa * z,
    p.elbow,
  );
  const t2 = target(p, "hand2", J, J.sh);
  [J.elbow2, J.wrist2] = t2
    ? ik(J.sh, t2, B.ua * z, B.fa * z, p.elbow2 ?? p.elbow)
    : [J.elbow, J.wrist];
  [J.knee, J.ankle] = ik(hip, p.ankle, B.th, B.sh, p.knee);
  [J.knee2, J.ankle2] = p.ankle2
    ? ik(hip, p.ankle2, B.th, B.sh, p.knee2 ?? p.knee)
    : [J.knee, J.ankle];
  const toe = (k, a, abs, rel) =>
    add(a, mul(dir(rel != null ? ang(sub(a, k)) + rel : (abs ?? 0)), B.foot));
  J.toe = toe(J.knee, J.ankle, p.toe, p.toeR);
  J.toe2 = toe(J.knee2, J.ankle2, p.toe2 ?? p.toe, p.toeR2 ?? p.toeR);
  return J;
}

// Вид спереди: правая рука и нога — на экране справа; левые зеркальны (hand, handS) или заданы handL.
function frontJoints(p) {
  const hip = p.hip;
  const d = dir(p.torso ?? -90);
  const n = perp(d);
  const s = p.torsoS ?? 1;
  const at = (t, o) => add(add(hip, mul(d, t * B.torso * s)), mul(n, o));
  const J = { front: true, hip, d, n, at, neck: at(1, 0) };
  J.head = add(J.neck, mul(dir(p.neck ?? p.torso ?? -90), B.neck * s + B.head));
  J.shR = at(0.86, 16);
  J.shL = at(0.86, -16);
  J.hipR = at(0, 8.5);
  J.hipL = at(0, -8.5);
  const z = p.armZ ?? 1;
  [J.elbowR, J.wristR] = ik(
    J.shR,
    target(p, "hand", J, J.shR),
    B.ua * z,
    B.fa * z,
    p.elbow,
  );
  const tl = target(p, "handL", J, J.shL) || target(p, "hand", J, J.shL, -1);
  [J.elbowL, J.wristL] = ik(
    J.shL,
    tl,
    B.ua * z,
    B.fa * z,
    -(p.elbowL ?? p.elbow),
  );
  const lz = p.legZ ?? 1;
  const [fx, fy] = p.feet;
  [J.kneeR, J.ankleR] = ik(J.hipR, [hip[0] + fx, fy], B.th * lz, B.sh, p.knee);
  [J.kneeL, J.ankleL] = ik(J.hipL, [hip[0] - fx, fy], B.th * lz, B.sh, -p.knee);
  return J;
}

// ---------- Тело ----------

const LINE =
  'fill="none" stroke="#2f2b26" stroke-opacity=".35" stroke-width="1" stroke-linecap="round"';
const glow = (d) =>
  `<path d="${d}" style="fill: var(--ac)" fill-opacity=".9" filter="url(#fgG)"/>`;
const part = (d, fill = "url(#fgB)") => `<path d="${d}" fill="${fill}"/>`;

function footSide(A, T) {
  const u = unit(sub(T, A));
  const dn = perp(u);
  const P = (x, y) => add(add(A, mul(u, x)), mul(dn, y));
  const L = len(sub(T, A));
  return smooth([
    P(-4.5, -5),
    P(-7, 1),
    P(-5, 5.5),
    P(L * 0.55, 6),
    P(L + 1.5, 5.5),
    P(L + 1, 2),
    P(L * 0.55, -2),
    P(3.5, -5.5),
  ]);
}

function headSide(J) {
  const up = unit(sub(J.head, J.neck));
  const fw = perp(up);
  const P = ([x, y]) =>
    add(J.head, add(mul(fw, x * B.head), mul(up, y * B.head)));
  const ear = P([-0.15, 0.02]);
  return (
    part(smooth(HEAD.map(P))) +
    part(smooth(HAIR.map(P)), "#2a2723") +
    `<ellipse cx="${ear[0].toFixed(1)}" cy="${ear[1].toFixed(1)}" rx="2.6" ry="3.6" fill="#8a8378"/>` +
    `<path d="${smooth([P([0.62, 0.34]), P([0.78, 0.36])], false)}" ${LINE} stroke-width="1.4"/>`
  );
}

function headFront(J) {
  const up = unit(sub(J.head, J.neck));
  const rt = mul(perp(up), -1);
  const P = ([x, y]) =>
    add(J.head, add(mul(rt, x * 10.5), mul(up, y * B.head)));
  const face = smooth(
    Array.from({ length: 16 }, (_, i) => {
      const a = (i / 16) * Math.PI * 2;
      return P([Math.cos(a), Math.sin(a)]);
    }),
  );
  const ear = (x) => circle(P([x, 0.02]), 2.8, 'fill="#a49d91"');
  return (
    ear(-1.02) + ear(1.02) + part(face) + part(smooth(HAIR_F.map(P)), "#2a2723")
  );
}

function sidePerson(J, h) {
  const far = (p) => add(p, DEPTH);
  const torsoShape = (pts) => smooth(pts.map(([t, o]) => J.at(t, o)));
  const fist = (w, e, fill) =>
    circle(
      add(w, mul(unit(sub(w, e)), 2.5)),
      4.6,
      fill ? `fill="${fill}"` : "",
    );
  const arm = frame(J.sh, J.elbow);
  const thigh = frame(J.hip, J.knee);
  const shin = frame(J.knee, J.ankle);
  return [
    `<g fill="url(#fgF)" filter="url(#fgS)">`,
    part(limb(far(J.hip), far(J.knee2), PROF.th), "url(#fgF)"),
    part(limb(far(J.knee2), far(J.ankle2), PROF.sh), "url(#fgF)"),
    part(footSide(far(J.ankle2), far(J.toe2)), "url(#fgF)"),
    part(limb(far(J.sh), far(J.elbow2), PROF.ua), "url(#fgF)"),
    part(limb(far(J.elbow2), far(J.wrist2), PROF.fa), "url(#fgF)"),
    fist(far(J.wrist2), far(J.elbow2)),
    `</g><g filter="url(#fgS)">`,
    part(
      limb(add(J.neck, mul(J.d, -7)), J.head, [
        [0, 6.5, 6],
        [1, 5.5, 5],
      ]),
    ),
    part(smooth(TORSO.map(([t, o]) => J.at(t, o)))),
    headSide(J),
    `</g>`,
    `<path d="${smooth([J.at(0.56, 14), J.at(0.6, 7), J.at(0.66, 2.5)], false)}" ${LINE}/>`,
    `<path d="${smooth([J.at(0.18, 9.5), J.at(0.3, 9), J.at(0.45, 10)], false)}" ${LINE}/>`,
    `<path d="${smooth([J.at(0.86, -9), J.at(0.7, -8), J.at(0.5, -6)], false)}" ${LINE}/>`,
    h.has("chest")
      ? glow(
          torsoShape([
            [0.84, 4],
            [0.86, 12],
            [0.74, 17],
            [0.58, 14.5],
            [0.55, 6],
            [0.68, 3],
          ]),
        )
      : "",
    h.has("glutes")
      ? glow(
          torsoShape([
            [0.22, -6],
            [0.18, -13],
            [0.06, -16],
            [-0.06, -13],
            [-0.05, -5],
            [0.08, -3],
          ]),
        )
      : "",
    h.has("back")
      ? glow(
          torsoShape([
            [0.88, -6],
            [0.82, -14.5],
            [0.62, -13],
            [0.45, -9],
            [0.55, -5],
          ]),
        )
      : "",
    h.has("lowback")
      ? glow(
          torsoShape([
            [0.46, -5],
            [0.42, -10],
            [0.26, -11.5],
            [0.16, -9],
            [0.22, -4],
          ]),
        )
      : "",
    h.has("abs")
      ? glow(
          torsoShape([
            [0.5, 4],
            [0.52, 11.5],
            [0.3, 10],
            [0.1, 10.5],
            [0.08, 4],
          ]),
        )
      : "",
    `<g filter="url(#fgS)">`,
    part(limb(J.hip, J.knee, PROF.th)),
    part(limb(J.knee, J.ankle, PROF.sh)),
    part(footSide(J.ankle, J.toe)),
    `</g>`,
    `<path d="${smooth([thigh(0.2, -6), thigh(0.55, -5), thigh(0.85, -3)], false)}" ${LINE}/>`,
    `<path d="${smooth([shin(0.15, 4), shin(0.35, 5), shin(0.6, 2.5)], false)}" ${LINE}/>`,
    h.has("quads") ? glow(belly(J.hip, J.knee, PROF.th, -1, 0.1, 0.92)) : "",
    h.has("hams") ? glow(belly(J.hip, J.knee, PROF.th, 1, 0.12, 0.9)) : "",
    h.has("calves") ? glow(belly(J.knee, J.ankle, PROF.sh, 1, 0.08, 0.7)) : "",
    `<g filter="url(#fgS)">`,
    part(limb(J.sh, J.elbow, PROF.ua)),
    part(limb(J.elbow, J.wrist, PROF.fa)),
    fist(J.wrist, J.elbow, "url(#fgB)"),
    `</g>`,
    `<path d="${smooth([arm(0.05, -8), arm(0.3, -3), arm(0.38, 3), arm(0.2, 8)], false)}" ${LINE}/>`,
    h.has("delts") ? glow(belly(J.sh, J.elbow, PROF.ua, -1, -0.12, 0.36)) : "",
    h.has("reardelt")
      ? glow(belly(J.sh, J.elbow, PROF.ua, 1, -0.12, 0.32))
      : "",
    h.has("triceps") ? glow(belly(J.sh, J.elbow, PROF.ua, 1, 0.2, 0.92)) : "",
    h.has("biceps") ? glow(belly(J.sh, J.elbow, PROF.ua, -1, 0.3, 0.92)) : "",
  ].join("");
}

function frontPerson(J, h) {
  const torso = smooth([
    ...TORSO_F.map(([t, w]) => J.at(t, w)),
    ...TORSO_F.map(([t, w]) => J.at(t, -w)).reverse(),
  ]);
  const shape = (pts, m = 1) => smooth(pts.map(([t, o]) => J.at(t, o * m)));
  const both = (fn) => fn("R", 1) + fn("L", -1);
  const footF = (a, s) =>
    part(
      limb(a, add(a, [s * 3, 8]), [
        [0, 4.5, 4.5],
        [1, 5.5, 5.5],
      ]),
    );
  const fist = (w, e) =>
    circle(add(w, mul(unit(sub(w, e)), 2.5)), 4.6, 'fill="url(#fgB)"');
  // внешняя сторона конечности: у правой −1, у левой +1
  return [
    `<g filter="url(#fgS)">`,
    both(
      (k, s) =>
        part(limb(J[`hip${k}`], J[`knee${k}`], PROF.th)) +
        part(limb(J[`knee${k}`], J[`ankle${k}`], PROF.sh)) +
        footF(J[`ankle${k}`], s),
    ),
    `</g>`,
    h.has("quads")
      ? both((k) =>
          glow(belly(J[`hip${k}`], J[`knee${k}`], PROF.th, 0, 0.12, 0.85)),
        )
      : "",
    h.has("glutes")
      ? both((k, s) =>
          glow(belly(J[`hip${k}`], J[`knee${k}`], PROF.th, -s, -0.05, 0.5)),
        )
      : "",
    `<g filter="url(#fgS)">`,
    part(
      limb(add(J.neck, mul(J.d, -7)), J.head, [
        [0, 6.5, 6.5],
        [1, 5.5, 5.5],
      ]),
    ),
    part(torso),
    headFront(J),
    `</g>`,
    `<path d="${smooth([J.at(0.62, -14), J.at(0.6, -4), J.at(0.66, 0), J.at(0.6, 4), J.at(0.62, 14)], false)}" ${LINE}/>`,
    `<path d="${smooth([J.at(0.56, 0), J.at(0.1, 0)], false)}" ${LINE}/>`,
    h.has("chest")
      ? both((k, s) =>
          glow(
            shape(
              [
                [0.84, 3],
                [0.86, 15],
                [0.72, 17.5],
                [0.6, 13],
                [0.6, 3],
              ],
              s,
            ),
          ),
        )
      : "",
    h.has("abs")
      ? glow(
          shape([
            [0.55, -6],
            [0.55, 6],
            [0.12, 6],
            [0.12, -6],
          ]),
        )
      : "",
    h.has("back")
      ? both((k, s) =>
          glow(
            shape(
              [
                [0.84, 17],
                [0.7, 18.2],
                [0.5, 14],
                [0.66, 12],
              ],
              s,
            ),
          ),
        )
      : "",
    `<g filter="url(#fgS)">`,
    both(
      (k) =>
        part(limb(J[`sh${k}`], J[`elbow${k}`], PROF.ua)) +
        part(limb(J[`elbow${k}`], J[`wrist${k}`], PROF.fa)) +
        fist(J[`wrist${k}`], J[`elbow${k}`]),
    ),
    `</g>`,
    h.has("delts") || h.has("reardelt")
      ? both((k, s) =>
          glow(belly(J[`sh${k}`], J[`elbow${k}`], PROF.ua, -s, -0.12, 0.38)),
        )
      : "",
    h.has("biceps")
      ? both((k) =>
          glow(belly(J[`sh${k}`], J[`elbow${k}`], PROF.ua, 0, 0.3, 0.88)),
        )
      : "",
  ].join("");
}

// ---------- Инвентарь ----------

const plate = (c, r) =>
  circle(c, r, 'fill="url(#fgP)" stroke="#121110" stroke-width="1.5"') +
  circle(
    c,
    r - 2.6,
    'fill="none" style="stroke: var(--ac)" stroke-opacity=".55" stroke-width="1.6"',
  ) +
  circle(
    c,
    r * 0.62,
    'fill="none" stroke="#fff" stroke-opacity=".07" stroke-width="3"',
  ) +
  circle(c, r * 0.24, 'fill="#1c1b18" stroke="#8a8378" stroke-width="1.5"') +
  circle(c, 2.6, 'fill="#e8e2d8"');
const db = (c) =>
  circle(c, 8.5, 'fill="url(#fgP)" stroke="#121110" stroke-width="1.2"') +
  circle(
    c,
    6.4,
    'fill="none" style="stroke: var(--ac)" stroke-opacity=".5" stroke-width="1.2"',
  ) +
  circle(c, 2.2, 'fill="#e8e2d8"');
const kb = (c) =>
  `<path d="M${f(add(c, [-6, 3]))}Q${f(add(c, [0, -9]))} ${f(add(c, [6, 3]))}" fill="none" stroke="#3a3733" stroke-width="3"/>` +
  circle(
    add(c, [0, 13]),
    11,
    'fill="url(#fgP)" stroke="#121110" stroke-width="1.2"',
  );
const dot = (c, r = 3.2) =>
  circle(c, r, 'fill="#cfc9bf" stroke="#121110" stroke-width="1"');
const rod = (p, q, w = 5) =>
  part(
    limb(p, q, [
      [0, w / 2, w / 2],
      [1, w / 2, w / 2],
    ]),
    "url(#fgM)",
  );
const pad = (p, q, w = 11, fill = "url(#fgPad)") =>
  part(
    limb(p, q, [
      [0, w / 2, w / 2],
      [1, w / 2, w / 2],
    ]),
    fill,
  );
const roller = (c, r = 6.5) =>
  circle(c, r, 'fill="url(#fgPad)" stroke="#0d0c0b" stroke-width="1"');
const cable = (p, q) =>
  `<line x1="${p[0].toFixed(1)}" y1="${p[1].toFixed(1)}" x2="${q[0].toFixed(1)}" y2="${q[1].toFixed(1)}" stroke="#bdb6aa" stroke-opacity=".55" stroke-width="1.2"/>` +
  circle(p, 4.5, 'fill="#2b2925" stroke="#5e5951" stroke-width="1.5"');
const stack = (x, y) =>
  `<rect x="${x - 12}" y="${y}" width="24" height="${FLOOR - y}" rx="2" fill="#1f1d1a" stroke="#34312c"/>` +
  Array.from(
    { length: 6 },
    (_, i) =>
      `<rect x="${x - 10}" y="${FLOOR - 10 - i * 9}" width="20" height="7" rx="1" fill="#34312c"/>`,
  ).join("");
const bench = (x1, x2, y) =>
  rod([x1 + 18, y + 6], [x1 + 18, FLOOR], 7) +
  rod([x2 - 18, y + 6], [x2 - 18, FLOOR], 7) +
  rod([x1 + 6, FLOOR - 1.5], [x1 + 30, FLOOR - 1.5], 3) +
  rod([x2 - 30, FLOOR - 1.5], [x2 - 6, FLOOR - 1.5], 3) +
  pad([x1 + 5.5, y + 5.5], [x2 - 5.5, y + 5.5], 11);
const seat = (x1, x2, y) => {
  const c = (x1 + x2) / 2;
  return (
    rod([c, y + 5], [c, FLOOR], 7) +
    rod([c - 18, FLOOR - 1.5], [c + 18, FLOOR - 1.5], 3) +
    pad([x1 + 5, y + 5], [x2 - 5, y + 5], 10)
  );
};
const rails = (x, top = 40) =>
  rod([x - 6, top], [x - 6, FLOOR], 4) +
  rod([x + 6, top], [x + 6, FLOOR], 4) +
  rod([x - 10, top], [x + 10, top], 5);
const beam = (x1, x2, y) =>
  rod([x1, y], [x2, y], 6) +
  rod([x1, y], [x1, FLOOR], 6) +
  rod([x2, y], [x2, FLOOR], 6);
const backPad = (J, t0 = -0.05, t1 = 1.05, o = -15) =>
  pad(J.at(t0, o), J.at(t1, o), 11);
const block = (x, w) =>
  `<rect x="${x}" y="${FLOOR - 8}" width="${w}" height="8" rx="2" fill="url(#fgM)"/>`;
const panel = (x, y, w, h) =>
  `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="10" fill="url(#fgPad)"/>`;

const box = (x1, x2, y) =>
  `<rect x="${x1}" y="${y}" width="${x2 - x1}" height="${FLOOR - y}" rx="3" fill="url(#fgPad)" stroke="#34312c"/>`;

// ---------- Позы ----------

const STAND = {
  ankle: [220, 238],
  hipA: [-0.02, -0.985],
  torso: -88,
  neck: -86,
  knee: -1,
};
const DEEP = { hipA: [-0.4, -0.56], torso: -52, neck: -64 };
const ON_BACK = { hand: [-0.03, -0.17], elbow: -1 }; // штанга на трапециях
const LYING = {
  hip: [200, 180],
  torso: 180,
  neck: 182,
  ankle: [248, 237],
  knee: -1,
};
const SEAT = {
  hip: [195, 192],
  torso: -91,
  neck: -88,
  ankle: [250, 238],
  knee: -1,
};
const HANG = { handS: [0.05, 0.96], elbow: 1 };
const LUNGE_A = {
  hip: [218, 140],
  torso: -88,
  neck: -86,
  ankle: [222, 238],
  ankle2: [218, 238],
  knee: -1,
  knee2: -1,
  toe: 0,
  toe2: 0,
};
const LUNGE_B = {
  hip: [214, 178],
  torso: -86,
  ankle: [268, 238],
  ankle2: [162, 232],
  toe2: 25,
};
const SPLIT = {
  hip: [214, 156],
  torso: -88,
  neck: -86,
  ankle: [268, 238],
  ankle2: [162, 232],
  knee: -1,
  knee2: -1,
  toe2: 25,
};
const FSTAND = {
  view: "front",
  hip: [215, 140],
  torso: -90,
  feet: [11, 238],
  knee: -1,
};
const FSEAT = {
  view: "front",
  hip: [215, 186],
  torso: -90,
  feet: [17, 238],
  legZ: 0.15,
  knee: -1,
};
const LP = {
  hip: [160, 205],
  torso: -145,
  neck: -140,
  ankle: [234, 143],
  knee: -1,
  hand: [-0.75, 0.12],
  elbow: 1,
};
const PULL = {
  hip: [212, 165],
  torso: -90,
  neck: -88,
  ankle: [196, 255],
  knee: -1,
  toeR: -60,
  handW: [222, 42],
  elbow: 1,
  noFloor: true,
};
const PULL_B = { hip: [208, 112], torso: -84, neck: -80, ankle: [194, 202] };
const LAT = {
  hip: [195, 190],
  torso: -100,
  neck: -96,
  ankle: [248, 238],
  knee: -1,
  handS: [0.12, -0.96],
  elbow: 1,
};
const INC = {
  hip: [215, 192],
  torso: -145,
  neck: -150,
  ankle: [258, 238],
  knee: -1,
  handS: [0.05, -0.97],
  elbow: 1,
};
const LEGX = {
  hip: [190, 175],
  torso: -96,
  neck: -90,
  ankle: [240, 224],
  knee: -1,
  toeR: -90,
  handS: [0.12, 0.78],
  elbow: 1,
};
const ROW = {
  ankle: [220, 238],
  hipA: [-0.16, -0.94],
  torso: -28,
  neck: -18,
  knee: -1,
  handS: [0.04, 0.97],
  elbow: 1,
};
const CURL = { ...STAND, handS: [0.1, 0.94], elbow: 1 };

const barOnBack = (J) => plate(J.wrist, 19);
const dbs = {
  back: (J) => db(add(J.wrist2, DEPTH)),
  front: (J) => db(J.wrist),
};
const legExtRig = () =>
  seat(160, 228, 186) +
  pad([174, 186], [168, 104], 11) +
  rod([250, 182], [250, FLOOR], 7);
const pulley = (x, top = 20) =>
  rod([x, top], [x, FLOOR], 6) + stack(x, Math.max(top + 40, 150));
const lpRig = (J) => {
  const c = add(J.ankle, mul(dir(-40), 7));
  return (
    backPad(J, -0.15, 1.1, -14) +
    rod([108, FLOOR], [150, 222], 6) +
    rod([180, 236], [300, 135], 6) +
    rod(add(c, mul(dir(50), 22)), add(c, mul(dir(-130), 26)), 7)
  );
};
const incRig = (J) =>
  backPad(J, -0.05, 1.25, -15) +
  seat(196, 246, 200) +
  rod(J.at(0.5, -22), [168, FLOOR], 7);
const kneePad = (J) => roller(frame(J.hip, J.knee)(0.78, -11), 6);
const extPad = (J) =>
  roller(frame(J.knee, J.ankle)(0.86, -9)) +
  rod([250, 182], frame(J.knee, J.ankle)(0.86, -9), 4);

export const FIG = {
  // --- Ноги ---
  Barbell_Squat: { a: { ...STAND, ...ON_BACK }, b: DEEP, front: barOnBack },
  Hack_Squat: {
    a: {
      hip: [215, 145],
      ankle: [250, 234],
      torso: -110,
      neck: -100,
      knee: -1,
      toe: -15,
      hand: [0.02, 0.12],
      elbow: 1,
    },
    b: { hip: [229, 183] },
    back: (J) =>
      rod([153, 50], [223, 243], 7) +
      backPad(J, -0.1, 1.05, -15.5) +
      rod([236, 243], [284, 229], 6),
    front: (J) => roller(J.at(1.02, 3), 7),
  },
  Leg_Press: { a: LP, b: { ankle: [202, 170] }, back: lpRig },
  Smith_Machine_Squat: {
    a: { ...STAND, ankle: [232, 238], ...ON_BACK },
    b: { ...DEEP, torso: -60 },
    back: () => rails(212),
    front: barOnBack,
  },
  Goblet_Squat: {
    a: { ...STAND, handS: [0.22, 0.32], elbow: 1 },
    b: { hipA: [-0.36, -0.58], torso: -64, neck: -72 },
    front: (J) => kb(J.wrist),
  },
  Front_Barbell_Squat: {
    a: { ...STAND, handS: [0.2, 0.08], elbow: -1 },
    b: { hipA: [-0.34, -0.6], torso: -70, neck: -78 },
    front: (J) => plate(J.wrist, 19),
  },
  Romanian_Deadlift: {
    a: { ...STAND, ...HANG },
    b: { hipA: [-0.2, -0.92], torso: -18, neck: -12 },
    front: (J) => plate(J.wrist, 19),
  },
  Barbell_Deadlift: {
    a: { ...STAND, ...HANG, hipA: [-0.3, -0.6], torso: -32, neck: -22 },
    b: { hipA: STAND.hipA, torso: STAND.torso, neck: STAND.neck },
    front: (J) => plate(J.wrist, 21),
  },
  "Stiff-Legged_Dumbbell_Deadlift": {
    a: { ...STAND, ...HANG },
    b: { hipA: [-0.18, -0.94], torso: -14, neck: -8 },
    ...dbs,
  },
  Hyperextensions_Back_Extensions: {
    a: {
      hip: [205, 160],
      torso: 50,
      neck: 62,
      ankle: [138, 228],
      knee: -1,
      toe: 40,
      hand: [0.32, 0.2],
      elbow: -1,
    },
    b: { torso: -42, neck: -38 },
    back: () =>
      roller([216, 174], 9) +
      rod([214, 182], [190, FLOOR], 7) +
      roller([130, 220], 6) +
      rod([130, 226], [150, FLOOR], 6) +
      rod([140, FLOOR - 2], [200, FLOOR - 2], 4),
  },
  Pull_Through: {
    a: {
      ankle: [205, 238],
      hipA: [-0.22, -0.9],
      torso: -22,
      neck: -14,
      knee: -1,
      handS: [-0.12, 0.95],
      elbow: 1,
    },
    b: { hipA: [-0.02, -0.985], torso: -88, neck: -86, handS: [0.1, 0.95] },
    back: (J) => pulley(88, 20) + cable([96, 232], J.wrist),
  },
  Dumbbell_Lunges: { a: { ...LUNGE_A, ...HANG }, b: LUNGE_B, ...dbs },
  Split_Squat_with_Dumbbells: {
    a: { ...SPLIT, ...HANG },
    b: { hip: [214, 180] },
    ...dbs,
  },
  Barbell_Walking_Lunge: {
    a: { ...LUNGE_A, ...ON_BACK },
    b: LUNGE_B,
    front: barOnBack,
  },
  "Smith_Single-Leg_Split_Squat": {
    a: { ...SPLIT, ...ON_BACK },
    b: { hip: [214, 180] },
    back: () => rails(203),
    front: barOnBack,
  },
  Dumbbell_Step_Ups: {
    a: {
      hip: [214, 150],
      torso: -82,
      neck: -84,
      ankle: [262, 194],
      ankle2: [200, 238],
      knee: -1,
      knee2: -1,
      toe: 0,
      toe2: 0,
      ...HANG,
    },
    b: { hip: [254, 102], torso: -88, neck: -86, ankle2: [246, 194] },
    back: (J) => box(236, 300, 200) + dbs.back(J),
    front: dbs.front,
  },
  Front_Box_Jump: {
    a: {
      ankle: [196, 238],
      hipA: [-0.34, -0.66],
      torso: -58,
      neck: -70,
      knee: -1,
      handS: [-0.3, 0.9],
      elbow: 1,
    },
    b: {
      ankle: [266, 192],
      hipA: [-0.26, -0.78],
      torso: -66,
      neck: -74,
      handS: [0.3, 0.7],
    },
    back: (J) => box(234, 300, 198) + dbs.back(J),
    front: dbs.front,
  },
  Leg_Extensions: {
    a: LEGX,
    b: { ankle: [290, 168] },
    back: legExtRig,
    front: extPad,
  },
  "Single-Leg_Leg_Extension": {
    a: { ...LEGX, ankle2: [240, 224] },
    b: { ankle: [290, 168] },
    back: legExtRig,
    front: extPad,
  },
  Lying_Leg_Curls: {
    a: {
      hip: [165, 180],
      torso: 0,
      neck: 6,
      ankle: [68, 186],
      knee: -1,
      toeR: -90,
      hand: [0.55, 0.18],
      elbow: -1,
    },
    b: { ankle: [112, 128] },
    back: () => bench(60, 278, 192),
    front: (J) => roller(frame(J.knee, J.ankle)(0.9, 8)),
  },
  Seated_Leg_Curl: {
    a: { ...LEGX, ankle: [290, 170] },
    b: { ankle: [228, 226] },
    back: legExtRig,
    front: (J) =>
      roller(frame(J.knee, J.ankle)(0.85, 8)) +
      roller(frame(J.hip, J.knee)(0.85, -13), 6),
  },
  Standing_Leg_Curl: {
    a: {
      hip: [218, 141],
      ankle: [222, 238],
      ankle2: [220, 238],
      knee: -1,
      knee2: -1,
      toeR: -90,
      torso: -82,
      neck: -82,
      handS: [0.45, 0.45],
      elbow: 1,
    },
    b: { ankle: [178, 170] },
    back: () =>
      rod([272, 60], [272, FLOOR], 7) +
      pad([238, 118], [238, 160], 10) +
      rod([238, 139], [272, 139], 5),
    front: (J) => roller(frame(J.knee, J.ankle)(0.88, 7)),
  },
  Standing_Calf_Raises: {
    a: { ...STAND, ankle: [220, 234], toe: -18, hand: [0.0, 0.14], elbow: 1 },
    b: { ankle: [220, 220], toe: 42 },
    back: (J) =>
      rod([190, 80], [190, FLOOR], 7) +
      rod([190, J.at(1.03, 0)[1]], J.at(1.03, -12), 5),
    front: (J) => pad(J.at(1.04, -13), J.at(1.04, 9), 9) + block(224, 48),
  },
  Seated_Calf_Raise: {
    a: {
      hip: [185, 190],
      torso: -90,
      neck: -86,
      ankle: [236, 236],
      knee: -1,
      toe: -18,
      hand: [-0.45, 0.5],
      elbow: 1,
    },
    b: { ankle: [236, 224], toe: 40 },
    back: () => seat(150, 215, 198) + block(240, 40),
    front: (J) => {
      const c = frame(J.hip, J.knee)(0.9, -12);
      return (
        pad(add(c, [-14, 0]), add(c, [12, 0]), 8) +
        rod(add(c, [12, 0]), [270, FLOOR], 5)
      );
    },
  },
  Calf_Press_On_The_Leg_Press_Machine: {
    a: { ...LP, toeR: -90 },
    b: { toeR: -45 },
    back: lpRig,
  },
  Barbell_Hip_Thrust: {
    a: {
      hip: [200, 226],
      torso: -150,
      neck: -160,
      ankle: [252, 238],
      knee: -1,
      handH: [0, 20],
      elbow: 1,
    },
    b: { hip: [206, 190], torso: -185, neck: -200 },
    back: () => bench(60, 158, 208),
    front: (J) => plate(J.at(0, 17), 19),
  },
  Thigh_Abductor: {
    a: { ...FSEAT, feet: [12, 238], hand: [-0.62, 0.36], elbow: 1 },
    b: { feet: [34, 238] },
    hi: ["glutes"],
    back: () => panel(188, 110, 54, 92) + seat(176, 254, 200),
    front: (J) =>
      roller(frame(J.hipR, J.kneeR)(0.95, -11), 6) +
      roller(frame(J.hipL, J.kneeL)(0.95, 11), 6),
  },
  "One-Legged_Cable_Kickback": {
    a: {
      hip: [218, 140],
      ankle: [226, 236],
      ankle2: [220, 238],
      torso: -72,
      neck: -76,
      handW: [285, 118],
      hand2W: [285, 118],
      elbow: 1,
      knee: -1,
      knee2: -1,
      toeR: -90,
    },
    b: { ankle: [146, 196] },
    back: (J) => pulley(296, 40) + cable([290, 238], J.ankle),
  },
  Barbell_Glute_Bridge: {
    a: {
      hip: [200, 229],
      torso: 180,
      neck: 180,
      ankle: [246, 238],
      knee: -1,
      handH: [0, 19],
      elbow: 1,
    },
    b: { hip: [205, 200], torso: 152, neck: 162 },
    front: (J) => plate(J.at(0, 16), 19),
  },

  // --- Грудь ---
  "Barbell_Bench_Press_-_Medium_Grip": {
    a: { ...LYING, hand: [-0.04, 0.98], elbow: 1 },
    b: { hand: [-0.24, 0.32] },
    back: () => bench(92, 228, 192),
    front: (J) => plate(J.wrist, 21),
  },
  Dumbbell_Bench_Press: {
    a: { ...LYING, hand: [-0.06, 0.96], elbow: 1 },
    b: { hand: [-0.22, 0.28] },
    back: (J) => bench(92, 228, 192) + dbs.back(J),
    front: dbs.front,
  },
  Machine_Bench_Press: {
    a: { ...SEAT, torso: -96, neck: -90, hand: [-0.02, 0.28], elbow: 1 },
    b: { hand: [0.02, 0.96] },
    back: (J) =>
      seat(160, 222, 198) + backPad(J) + rod([300, 40], [300, FLOOR], 7),
    front: (J) => rod([300, 60], J.wrist, 5) + dot(J.wrist, 4),
  },
  Smith_Machine_Bench_Press: {
    a: { ...LYING, hand: [-0.14, 0.98], elbow: 1 },
    b: { hand: [-0.14, 0.32] },
    back: (J) => bench(92, 228, 192) + rails(J.wrist[0], 80),
    front: (J) => plate(J.wrist, 21),
  },
  Parallel_Bar_Dip: {
    a: {
      hip: [208, 108],
      torso: -86,
      neck: -84,
      ankle: [192, 195],
      knee: -1,
      toeR: -60,
      handW: [214, 122],
      elbow: 1,
      noFloor: true,
    },
    b: { hip: [204, 140], torso: -76, neck: -78, ankle: [186, 225] },
    back: () =>
      rod([170, 124], [262, 124], 6) +
      rod([176, 124], [176, 330], 6) +
      rod([256, 124], [256, 330], 6),
    front: () => dot([214, 124], 3.5),
  },
  "Barbell_Incline_Bench_Press_-_Medium_Grip": {
    a: INC,
    b: { handS: [0.27, -0.21] },
    back: incRig,
    front: (J) => plate(J.wrist, 21),
  },
  Incline_Dumbbell_Press: {
    a: INC,
    b: { handS: [0.27, -0.21] },
    back: (J) => incRig(J) + dbs.back(J),
    front: dbs.front,
  },
  Leverage_Incline_Chest_Press: {
    a: { ...SEAT, torso: -100, neck: -94, hand: [0.16, 0.26], elbow: 1 },
    b: { hand: [0.6, 0.8] },
    back: (J) =>
      seat(160, 222, 198) + backPad(J) + rod([140, 250], [140, 60], 7),
    front: (J) => rod([140, 80], J.wrist, 5) + dot(J.wrist, 4),
  },
  Smith_Machine_Incline_Bench_Press: {
    a: { ...INC, handS: [0.15, -0.97] },
    b: { handS: [0.15, -0.25] },
    back: (J) => incRig(J) + rails(J.wrist[0], 70),
    front: (J) => plate(J.wrist, 21),
  },
  Butterfly: {
    a: { ...FSEAT, hand: [0.47, 0.55], elbow: -1 },
    b: { hand: [0.42, -0.1], armZ: 0.6 },
    back: () =>
      panel(182, 96, 66, 104) +
      seat(180, 250, 198) +
      rod([150, 40], [280, 40], 6),
    front: (J) =>
      pad(J.elbowR, J.wristR, 9, "url(#fgPadA)") +
      pad(J.elbowL, J.wristL, 9, "url(#fgPadA)"),
  },
  Cable_Crossover: {
    a: { ...FSTAND, hand: [0.45, 0.85], elbow: 1 },
    b: { hand: [-0.55, -0.1] },
    back: (J) =>
      beam(122, 308, 26) +
      cable([300, 34], J.wristR) +
      cable([130, 34], J.wristL),
  },
  Dumbbell_Flyes: {
    a: { ...LYING, armZ: 0.45, hand: [-0.02, -0.1], elbow: 1 },
    b: { armZ: 1, hand: [-0.02, 0.95] },
    back: (J) => bench(92, 228, 192) + dbs.back(J),
    front: dbs.front,
  },
  Incline_Dumbbell_Flyes: {
    a: { ...INC, armZ: 0.45, handS: [0.02, 0.08] },
    b: { armZ: 1, handS: [0.05, -0.97] },
    back: (J) => incRig(J) + dbs.back(J),
    front: dbs.front,
  },

  // --- Плечи ---
  Standing_Military_Press: {
    a: { ...STAND, handS: [0.2, -0.05], elbow: 1 },
    b: { handS: [0.03, -0.97] },
    front: (J) => plate(J.wrist, 19),
  },
  Dumbbell_Shoulder_Press: {
    a: { ...SEAT, handS: [0.12, -0.12], elbow: 1 },
    b: { handS: [0.04, -0.97] },
    back: (J) => seat(160, 222, 198) + backPad(J) + dbs.back(J),
    front: dbs.front,
  },
  Machine_Shoulder_Military_Press: {
    a: { ...SEAT, handS: [0.12, -0.12], elbow: 1 },
    b: { handS: [0.04, -0.97] },
    back: (J) => seat(160, 222, 198) + backPad(J),
    front: (J) => rod(J.wrist, [J.wrist[0] - 4, 30], 5) + dot(J.wrist, 4),
  },
  Arnold_Dumbbell_Press: {
    a: { ...SEAT, handS: [0.3, -0.14], elbow: -1 },
    b: { handS: [0.04, -0.97] },
    back: (J) => seat(160, 222, 198) + backPad(J) + dbs.back(J),
    front: dbs.front,
  },
  Side_Lateral_Raise: {
    a: { ...FSTAND, hand: [-0.96, 0.12], elbow: -1 },
    b: { hand: [0.02, 0.96] },
    front: (J) => db(J.wristR) + db(J.wristL),
  },
  Cable_Seated_Lateral_Raise: {
    a: {
      ...FSEAT,
      hand: [-0.78, -0.3],
      handL: [-0.7, 0.3],
      elbow: -1,
      elbowL: 1,
    },
    b: { hand: [0.04, 0.95] },
    back: (J) =>
      seat(180, 250, 198) + pulley(140, 60) + cable([148, 234], J.wristR),
  },
  "One-Arm_Incline_Lateral_Raise": {
    a: {
      ...FSTAND,
      hip: [228, 150],
      torso: -118,
      neck: -110,
      feet: [14, 238],
      handS: [0.05, 0.96],
      handL: [0.3, -0.3],
      elbow: -1,
      elbowL: -1,
    },
    b: { handS: [0.5, -0.8] },
    back: (J) =>
      pad(J.at(-0.1, -22), J.at(1.15, -22), 12) +
      rod(J.at(0.2, -28), [190, FLOOR], 7),
    front: (J) => db(J.wristR),
  },
  Reverse_Machine_Flyes: {
    a: { ...FSEAT, armZ: 0.45, hand: [0.05, 0.2], elbow: -1 },
    b: { armZ: 1, hand: [0.04, 0.97] },
    back: () => panel(190, 70, 50, 130) + seat(180, 250, 198),
    front: (J) => dot(J.wristR, 4) + dot(J.wristL, 4),
  },
  Face_Pull: {
    a: { ...STAND, torso: -92, handS: [0.92, -0.22], elbow: -1 },
    b: { handS: [0.12, -0.24] },
    back: (J) => pulley(300, 30) + cable([296, 84], J.wrist),
  },
  "Seated_Bent-Over_Rear_Delt_Raise": {
    a: {
      ...FSEAT,
      hip: [215, 194],
      torsoS: 0.45,
      handS: [0.08, 0.95],
      elbow: -1,
    },
    b: { handS: [0.95, 0.05] },
    back: () => seat(180, 250, 206),
    front: (J) => db(J.wristR) + db(J.wristL),
  },

  // --- Спина ---
  Pullups: {
    a: PULL,
    b: PULL_B,
    back: () => beam(140, 300, 22) + rod([222, 22], [222, 42], 4),
    front: () => dot([222, 42], 3.5),
  },
  "Wide-Grip_Lat_Pulldown": {
    a: LAT,
    b: { handS: [0.22, 0.02], torso: -106 },
    back: (J) =>
      seat(160, 222, 198) + beam(150, 260, 12) + cable([194, 18], J.wrist),
    front: (J) => kneePad(J) + dot(J.wrist, 4),
  },
  "Close-Grip_Front_Lat_Pulldown": {
    a: LAT,
    b: { handS: [0.26, 0.06], torso: -106 },
    back: (J) =>
      seat(160, 222, 198) + beam(150, 260, 12) + cable([194, 18], J.wrist),
    front: (J) => kneePad(J) + dot(J.wrist, 4),
  },
  "Chin-Up": {
    a: { ...PULL, handW: [218, 42] },
    b: PULL_B,
    back: () => beam(140, 300, 22) + rod([218, 22], [218, 42], 4),
    front: () => dot([218, 42], 3.5),
  },
  Underhand_Cable_Pulldowns: {
    a: LAT,
    b: { handS: [0.24, 0.04], torso: -104 },
    back: (J) =>
      seat(160, 222, 198) + beam(150, 260, 12) + cable([194, 18], J.wrist),
    front: (J) => kneePad(J) + dot(J.wrist, 4),
  },
  Leverage_High_Row: {
    a: LAT,
    b: { handS: [0.22, 0.02], torso: -106 },
    back: (J) => {
      const pv = [120, 104]; // ось рычага позади и выше плеч
      const pl = add(pv, mul(unit(sub(pv, J.wrist)), 26)); // блины на заднем плече рычага
      return (
        rod(pv, [120, FLOOR], 7) +
        seat(160, 222, 198) +
        rod(pl, J.wrist, 6) +
        plate(pl, 15)
      );
    },
    front: (J) => kneePad(J) + dot(J.wrist, 4),
  },
  Bent_Over_Barbell_Row: {
    a: ROW,
    b: { handS: [-0.22, 0.42] },
    front: (J) => plate(J.wrist, 19),
  },
  Seated_Cable_Rows: {
    a: {
      hip: [170, 226],
      torso: -62,
      neck: -66,
      ankle: [255, 226],
      knee: -1,
      toe: -75,
      handS: [0.97, 0.12],
      elbow: 1,
    },
    b: { torso: -98, neck: -92, handS: [0.24, 0.42] },
    back: (J) =>
      pad([128, 241], [196, 241], 8) +
      rod([264, 200], [268, FLOOR], 6) +
      pulley(304, 140) +
      cable([300, 214], J.wrist),
  },
  "One-Arm_Dumbbell_Row": {
    a: {
      hip: [165, 146],
      torso: -6,
      neck: -2,
      ankle: [160, 238],
      knee: -1,
      ankle2: [110, 180],
      knee2: -1,
      toe2: 180,
      ...HANG,
      hand2W: [262, 186],
      elbow2: 1,
    },
    b: { handS: [-0.22, 0.38] },
    back: () => bench(96, 290, 192),
    front: (J) => db(J.wrist),
  },
  "T-Bar_Row_with_Handle": {
    a: { ...ROW, torso: -36, hipA: [-0.18, -0.92] },
    b: { handS: [-0.2, 0.4] },
    back: (J) => rod([96, 240], J.wrist, 5),
    front: (J) => plate(J.wrist, 17),
  },
  Leverage_Iso_Row: {
    a: {
      ...SEAT,
      hip: [180, 192],
      torso: -80,
      neck: -82,
      ankle: [238, 238],
      handS: [0.92, 0.12],
      elbow: 1,
    },
    b: { handS: [0.12, 0.3] },
    back: (J) =>
      seat(150, 212, 198) +
      pad([214, 122], [214, 164], 11) +
      rod([214, 164], [214, FLOOR], 6) +
      rod([288, 230], J.wrist, 5),
  },

  // --- Руки ---
  Barbell_Curl: {
    a: CURL,
    b: { handS: [0.3, 0.02] },
    front: (J) => plate(J.wrist, 15),
  },
  Dumbbell_Alternate_Bicep_Curl: {
    a: { ...CURL, hand2S: [0.05, 0.96] },
    b: { handS: [0.3, 0.02] },
    ...dbs,
  },
  Hammer_Curls: { a: CURL, b: { handS: [0.3, 0.02] }, ...dbs },
  Preacher_Curl: {
    a: {
      hip: [185, 195],
      torso: -80,
      neck: -78,
      ankle: [240, 238],
      knee: -1,
      handS: [0.72, 0.6],
      elbow: 1,
    },
    b: { handS: [0.3, -0.12] },
    back: () => seat(150, 212, 202),
    front: (J) =>
      pad([202, 152], [236, 186], 12) +
      rod([236, 186], [236, FLOOR], 6) +
      plate(J.wrist, 12),
  },
  Standing_Biceps_Cable_Curl: {
    a: CURL,
    b: { handS: [0.3, 0.02] },
    back: (J) => pulley(304, 60) + cable([300, 236], J.wrist),
    front: (J) => dot(J.wrist, 4),
  },
  "Triceps_Pushdown_-_Rope_Attachment": {
    a: { ...STAND, torso: -82, neck: -82, handS: [0.32, 0.3], elbow: 1 },
    b: { handS: [0.14, 0.95] },
    back: (J) => beam(170, 280, 14) + cable([244, 20], J.wrist),
  },
  "EZ-Bar_Skullcrusher": {
    a: { ...LYING, hand: [0.12, 0.97], elbow: 1 },
    b: { hand: [0.52, 0.36] },
    back: () => bench(92, 228, 192),
    front: (J) => plate(J.wrist, 15),
  },
  Cable_Rope_Overhead_Triceps_Extension: {
    a: {
      hip: [212, 142],
      ankle: [232, 238],
      ankle2: [192, 238],
      knee: -1,
      knee2: -1,
      torso: -62,
      neck: -60,
      handS: [-0.12, -0.3],
      elbow: 1,
    },
    b: { handS: [0.62, -0.62] },
    back: (J) => pulley(92, 40) + cable([98, 120], J.wrist),
  },
  Seated_Triceps_Press: {
    a: { ...SEAT, handS: [-0.12, -0.38], elbow: 1 },
    b: { handS: [0.02, -0.97] },
    back: () => seat(160, 222, 198),
    front: (J) => db(J.wrist),
  },
  "Close-Grip_Barbell_Bench_Press": {
    a: { ...LYING, hand: [-0.06, 0.98], elbow: 1 },
    b: { hand: [-0.3, 0.32] },
    back: () => bench(92, 228, 192),
    front: (J) => plate(J.wrist, 21),
  },
  Bench_Dips: {
    a: {
      hip: [196, 180],
      torso: -88,
      neck: -84,
      ankle: [280, 236],
      knee: -1,
      toe: -60,
      handW: [178, 196],
      elbow: 1,
    },
    b: { hip: [194, 214], torso: -82 },
    back: () => bench(100, 184, 198),
  },

  // --- Пресс ---
  Cable_Crunch: {
    a: {
      hip: [212, 188],
      torso: -72,
      neck: -70,
      ankle: [164, 236],
      knee: -1,
      toe: 180,
      hand: [0.2, 0.14],
      elbow: 1,
    },
    b: { torso: 18, neck: 40 },
    back: (J) => pulley(292, 20) + cable([288, 30], J.wrist),
  },
  Reverse_Crunch: {
    a: {
      hip: [200, 231],
      torso: 180,
      neck: 180,
      ankle: [249, 183],
      knee: -1,
      toeR: -90,
      hand: [-0.85, 0.05],
      elbow: 1,
    },
    b: { hip: [204, 226], torso: 172, ankle: [210, 158] },
  },
  Hanging_Leg_Raise: {
    a: { ...PULL, ankle: [208, 262], toeR: -90 },
    b: { hip: [216, 160], torso: -96, ankle: [310, 148] },
    back: () => beam(140, 300, 22) + rod([222, 22], [222, 42], 4),
    front: () => dot([222, 42], 3.5),
  },
  Flat_Bench_Lying_Leg_Raise: {
    a: {
      ...LYING,
      ankle: [296, 186],
      toeR: -90,
      hand: [0.62, -0.1],
      elbow: -1,
    },
    b: { ankle: [214, 84] },
    back: () => bench(92, 228, 192),
  },
  Crunches: {
    a: {
      hip: [200, 231],
      torso: 180,
      neck: 180,
      ankle: [246, 238],
      knee: -1,
      hand: [0.38, 0.12],
      elbow: -1,
    },
    b: { torso: 202, neck: 215 },
  },

  // --- Кардио ---
  Walking_Treadmill: {
    a: {
      hip: [205, 142],
      torso: -86,
      neck: -84,
      ankle: [236, 230],
      ankle2: [176, 226],
      knee: -1,
      knee2: -1,
      toe: -12,
      toe2: 22,
      handS: [-0.22, 0.9],
      hand2S: [0.28, 0.88],
      elbow: 1,
    },
    b: {
      ankle: [176, 226],
      ankle2: [236, 230],
      toe: 22,
      toe2: -12,
      handS: [0.28, 0.88],
      hand2S: [-0.22, 0.9],
    },
    back: () =>
      rod([290, 236], [280, 120], 6) +
      rod([280, 124], [248, 134], 5) +
      `<rect x="276" y="104" width="20" height="16" rx="3" fill="#2b2925"/>`,
    front: () => pad([110, 239], [304, 239], 9),
  },
  Bicycling_Stationary: {
    a: {
      hip: [190, 150],
      torso: -52,
      neck: -64,
      handW: [262, 118],
      hand2W: [262, 118],
      elbow: 1,
      ankle: [222, 186],
      ankle2: [232, 232],
      knee: -1,
      knee2: -1,
      toeR: -90,
    },
    b: { ankle: [232, 232], ankle2: [222, 186] },
    back: () =>
      circle(
        [252, 214],
        22,
        'fill="#1f1d1a" stroke="#34312c" stroke-width="3"',
      ) +
      rod([192, 166], [214, 214], 7) +
      rod([214, 214], [262, 122], 7) +
      rod([160, FLOOR - 2], [290, FLOOR - 2], 5) +
      rod([214, 214], [214, FLOOR], 6),
    front: (J) =>
      pad([176, 162], [206, 162], 7) +
      rod([226, 210], J.ankle, 3) +
      rod([254, 118], [270, 116], 5),
  },
  Elliptical_Trainer: {
    a: {
      hip: [205, 128],
      torso: -84,
      neck: -84,
      ankle: [238, 212],
      ankle2: [180, 222],
      knee: -1,
      knee2: -1,
      toe: 0,
      toe2: 10,
      handW: [246, 122],
      hand2W: [258, 138],
      elbow: 1,
    },
    b: {
      ankle: [180, 222],
      ankle2: [238, 212],
      toe: 10,
      toe2: 0,
      handW: [258, 138],
      hand2W: [246, 122],
    },
    back: (J) =>
      rod([120, FLOOR - 3], [300, FLOOR - 3], 6) +
      rod([292, FLOOR], [276, 100], 7) +
      rod([276, 104], add(J.wrist2, DEPTH), 4) +
      rod([190, 230], [270, 230], 6),
    front: (J) =>
      rod([276, 104], J.wrist, 4) +
      pad(add(J.ankle, [-12, 8]), add(J.ankle, [22, 8]), 6),
  },
  Rowing_Stationary: {
    a: {
      hip: [175, 226],
      torso: -58,
      neck: -64,
      ankle: [230, 226],
      knee: -1,
      toe: -70,
      handS: [0.97, 0.08],
      elbow: 1,
    },
    b: { hip: [148, 226], torso: -112, neck: -100, handS: [0.12, 0.45] },
    back: (J) =>
      rod([96, 240], [300, 240], 6) +
      rod([238, 202], [244, 238], 6) +
      circle(
        [292, 214],
        18,
        'fill="#1f1d1a" stroke="#34312c" stroke-width="3"',
      ) +
      cable([286, 212], J.wrist),
    front: (J) => pad(add(J.hip, [-16, 12]), add(J.hip, [14, 12]), 7),
  },
};

// Подсветка мышц по слоту упражнения.
const HI = {
  squat: ["quads", "glutes"],
  hinge: ["hams", "glutes", "lowback"],
  lunge: ["quads", "glutes"],
  legext: ["quads"],
  hamcurl: ["hams"],
  calf: ["calves"],
  glute: ["glutes", "hams"],
  hpush: ["chest", "triceps", "delts"],
  incline: ["chest", "delts", "triceps"],
  vpush: ["delts", "triceps"],
  chestiso: ["chest"],
  vpull: ["back", "biceps"],
  hpull: ["back", "biceps", "reardelt"],
  lateral: ["delts"],
  reardelt: ["reardelt", "back"],
  biceps: ["biceps"],
  triceps: ["triceps"],
  core: ["abs"],
  cardio: ["quads", "glutes", "calves"],
};
const SLOT_OF = Object.fromEntries(
  Object.entries(SLOTS).flatMap(([slot, s]) =>
    s.list.map(([id]) => [id, slot]),
  ),
);

const lerp = (a, b, k) =>
  typeof a === "number" && typeof b === "number"
    ? a + (b - a) * k
    : Array.isArray(a) && Array.isArray(b)
      ? a.map((v, i) => lerp(v, b[i], k))
      : (a ?? b);
const mix = (a, b, k) =>
  Object.fromEntries(
    Object.keys({ ...a, ...b }).map((key) => [
      key,
      lerp(a[key], b[key] ?? a[key], k),
    ]),
  );

// Свет сверху-слева: тень по нижнему правому краю каждой части (fgS) даёт объём.
const DEFS = `<defs>
  <radialGradient id="fgBg" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#26231f"/><stop offset=".6" stop-color="#151412"/><stop offset="1" stop-color="#0d0c0b"/></radialGradient>
  <linearGradient id="fgB" x1="0" y1="0" x2=".25" y2="1"><stop offset="0" stop-color="#f4f0e8"/><stop offset=".6" stop-color="#d4cec3"/><stop offset="1" stop-color="#a49d91"/></linearGradient>
  <linearGradient id="fgF" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#77716a"/><stop offset="1" stop-color="#4a463f"/></linearGradient>
  <linearGradient id="fgM" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4a463f"/><stop offset="1" stop-color="#26241f"/></linearGradient>
  <radialGradient id="fgP" cx="40%" cy="35%" r="75%"><stop offset="0" stop-color="#3a3733"/><stop offset="1" stop-color="#171614"/></radialGradient>
  <linearGradient id="fgPad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4a4640"/><stop offset="1" stop-color="#252320"/></linearGradient>
  <linearGradient id="fgPadA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4a4640" stop-opacity=".75"/><stop offset="1" stop-color="#252320" stop-opacity=".75"/></linearGradient>
  <pattern id="fgD" width="16" height="16" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r="1" fill="#fff" opacity=".05"/></pattern>
  <filter id="fgS" x="-20%" y="-20%" width="140%" height="140%">
    <feOffset in="SourceAlpha" dx="-2.5" dy="-3.5"/><feGaussianBlur stdDeviation="2.6" result="b"/>
    <feComposite in="SourceAlpha" in2="b" operator="out" result="edge"/>
    <feFlood flood-color="#4f4940" flood-opacity=".55"/><feComposite in2="edge" operator="in" result="shade"/>
    <feMerge><feMergeNode in="SourceGraphic"/><feMergeNode in="shade"/></feMerge>
  </filter>
  <filter id="fgG" x="-50%" y="-50%" width="200%" height="200%"><feDropShadow dx="0" dy="0" stdDeviation="3.5" style="flood-color: var(--ac)" flood-opacity=".7"/></filter>
</defs>`;

// Сцена без фона: инвентарь и фигура. k: 0 — поза a, 1 — поза b.
export function scene(id, k = 0) {
  const x = FIG[id];
  const p = mix(x.a, x.b, k);
  const J = p.view === "front" ? frontJoints(p) : sideJoints(p);
  const h = new Set(x.hi || HI[SLOT_OF[id]] || []);
  return `${x.back ? x.back(J) : ""}${J.front ? frontPerson(J, h) : sidePerson(J, h)}${x.front ? x.front(J) : ""}`;
}

// Кадр: габариты сцены в позах a и b, вписанные в область карточки (подпись снизу), всю площадь или миниатюру.
const BOX = {};
const AREA = {
  card: [0.05, 0.95, 0.07, 0.6],
  full: [0.05, 0.95, 0.06, 0.94],
  thumb: [0.04, 0.96, 0.04, 0.96],
};
function viewBox(id, area) {
  if (!BOX[id]) {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute(
      "style",
      "position:absolute;width:0;height:0;visibility:hidden",
    );
    document.body.append(svg);
    let r = null;
    for (const k of [0, 0.5, 1]) {
      svg.innerHTML = scene(id, k);
      const b = svg.getBBox();
      const c = [b.x, b.y, b.x + b.width, b.y + b.height];
      r = r
        ? [
            Math.min(r[0], c[0]),
            Math.min(r[1], c[1]),
            Math.max(r[2], c[2]),
            Math.max(r[3], c[3]),
          ]
        : c;
    }
    svg.remove();
    // shortcut: стойки тренажёров уходят за кадр — режем габарит по полу и разумному верху
    BOX[id] = [r[0], Math.max(r[1], -60), r[2], Math.min(r[3], FLOOR + 2)];
  }
  const [x0, y0, x1, y1] = BOX[id];
  const [ax0, ax1, ay0, ay1] = AREA[area];
  const vw = Math.max(
    (x1 - x0) / (ax1 - ax0),
    (((y1 - y0) / (ay1 - ay0)) * 16) / 11,
    240,
  );
  const vh = (vw * 11) / 16;
  const vx = (x0 + x1) / 2 - (vw * (ax0 + ax1)) / 2;
  const vy = (y0 + y1) / 2 - (vh * (ay0 + ay1)) / 2;
  return [vx, vy, vw, vh].map((v) => v.toFixed(1)).join(" ");
}

export function figure(id, k = 0) {
  const floor = FIG[id].a.noFloor
    ? ""
    : `<rect x="-2000" y="${FLOOR}" width="4400" height="600" fill="#0b0a09" opacity=".6"/><line x1="-2000" y1="${FLOOR}" x2="2400" y2="${FLOOR}" stroke="#2b2925" stroke-width="1.5"/>`;
  return `${DEFS}<rect x="-2000" y="-2000" width="4400" height="4400" fill="#0d0c0b"/><circle cx="215" cy="150" r="230" fill="url(#fgBg)"/><rect x="-2000" y="-2000" width="4400" height="4400" fill="url(#fgD)"/>${floor}${scene(id, k)}`;
}

// area: card — над подписью карточки, full — во всю площадь, thumb — миниатюра без анимации.
export const figSvg = (id, area = "card") =>
  FIG[id]
    ? `<svg class="fig" viewBox="${viewBox(id, area)}" preserveAspectRatio="xMidYMid meet" ${area === "thumb" ? "" : `data-fig="${id}"`} aria-hidden="true">${figure(id, area === "thumb" ? 1 : 0)}</svg>`
    : "";

// Один цикл rAF на все фигуры на экране (~30 к/с): пауза в крайних точках, плавный ход между ними.
const T = 2600;
const ease = (x) => 0.5 - 0.5 * Math.cos(Math.PI * x);
function phaseAt(now) {
  const c = (now % T) / T;
  return c < 0.15
    ? 0
    : c < 0.5
      ? ease((c - 0.15) / 0.35)
      : c < 0.65
        ? 1
        : 1 - ease((c - 0.65) / 0.35);
}
let started = false;
export function animateFigs() {
  if (started || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  started = true;
  let last = 0;
  const tick = (now) => {
    requestAnimationFrame(tick);
    if (now - last < 33) return;
    last = now;
    const k = phaseAt(now);
    for (const el of document.querySelectorAll("svg[data-fig]")) {
      const r = el.getBoundingClientRect();
      if (r.bottom > 0 && r.top < innerHeight && r.width)
        el.innerHTML = figure(el.dataset.fig, k);
    }
  };
  requestAnimationFrame(tick);
}
