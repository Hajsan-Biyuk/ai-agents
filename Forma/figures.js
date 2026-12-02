// Иллюстрации упражнений: SVG, вид сбоку, анатомический силуэт атлета.
// Поза — точки (таз, стопа, кисть) и углы корпуса и головы; локти и колени считаются через IK.
// Анимация — плавный переход между позами a и b.

// Длины звеньев, px.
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

// Профили конечностей: [доля длины, ширина сзади, ширина спереди].
// «Сзади» у конечности — +perp её направления (трицепс, бицепс бедра, икра) при взгляде фигуры вправо.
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
// Контур корпуса: [доля от таза к плечам, смещение вперёд(+)/назад(−)].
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
// Голова в своих осях: [вперёд, вверх] в радиусах; профиль лица смотрит вперёд.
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
const f = (p) => `${p[0].toFixed(1)} ${p[1].toFixed(1)}`;
const circle = (c, r, attrs) =>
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

// Сглаженная кривая через точки (Catmull-Rom → Безье); closed — замкнутый контур.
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

// Ширина профиля в точке t (линейно между узлами).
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

// Система координат звена p→q: точка по доле длины t и смещению o (+ назад).
function frame(p, q) {
  const u = unit(sub(q, p));
  const n = perp(u);
  const L = len(sub(q, p));
  return (t, o) => add(add(p, mul(u, t * L)), mul(n, o));
}

// Контур конечности по профилю, с округлыми концами.
function limb(p, q, prof) {
  const P = frame(p, q);
  const L = len(sub(q, p));
  const [, b0, f0] = prof[0];
  const [, b1, f1] = prof.at(-1);
  return smooth([
    P(-((b0 + f0) / 2) / L, 0),
    ...prof.map(([t, b]) => P(t, b)),
    P(1 + (b1 + f1) / 2 / L, 0),
    ...prof.map(([t, , fr]) => P(t, -fr)).reverse(),
  ]);
}

// Мышца на одной стороне конечности: side +1 — сзади, −1 — спереди.
function belly(p, q, prof, side, t0, t1) {
  const P = frame(p, q);
  const ts = Array.from({ length: 6 }, (_, i) => t0 + ((t1 - t0) * i) / 5);
  const w = (t) => width(prof, t)[side > 0 ? 0 : 1];
  return smooth([
    ...ts.map((t) => P(t, side * (w(t) - 1.2))),
    ...ts
      .slice(1, -1)
      .reverse()
      .map((t) => P(t, side * w(t) * 0.25)),
  ]);
}

function joints(p) {
  const hip = p.hipA ? add(p.ankle, mul(p.hipA, B.th + B.sh)) : p.hip;
  const d = dir(p.torso);
  const n = perp(d);
  const at = (t, o) => add(add(hip, mul(d, t * B.torso)), mul(n, o));
  const neck = at(1, 0);
  const head = add(neck, mul(dir(p.neck), B.neck + B.head));
  const sh = at(0.88, -2);
  const arm = B.ua + B.fa;
  const target = add(sh, add(mul(d, p.hand[0] * arm), mul(n, p.hand[1] * arm)));
  const [elbow, wrist] = ik(sh, target, B.ua, B.fa, p.elbow);
  const [knee, ankle] = ik(hip, p.ankle, B.th, B.sh, p.knee);
  const toe = add(ankle, mul(dir(p.toe ?? 0), B.foot));
  return { hip, d, n, at, neck, head, sh, elbow, wrist, knee, ankle, toe };
}

const ACCENT = "#f6f1e8";
const LINE =
  'fill="none" stroke="#2f2b26" stroke-opacity=".35" stroke-width="1" stroke-linecap="round"';

function foot(A, T) {
  const u = unit(sub(T, A));
  const dn = perp(u); // к подошве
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

function head(J) {
  const up = unit(sub(J.head, J.neck));
  const fw = [-up[1], up[0]]; // лицо смотрит «вперёд» корпуса
  const P = ([x, y], r = B.head) =>
    add(J.head, add(mul(fw, x * r), mul(up, y * r)));
  return (
    `<path d="${smooth(HEAD.map((p) => P(p)))}" fill="url(#fgB)"/>` +
    `<path d="${smooth(HAIR.map((p) => P(p)))}" fill="#2a2723"/>` +
    `<ellipse cx="${P([-0.15, 0.02])[0].toFixed(1)}" cy="${P([-0.15, 0.02])[1].toFixed(1)}" rx="2.6" ry="3.6" fill="#8a8378"/>` +
    `<path d="${smooth([P([0.62, 0.34]), P([0.78, 0.36])], false)}" ${LINE} stroke-width="1.4"/>`
  );
}

function person(J, hi) {
  const h = new Set(hi);
  const depth = [6, -3]; // дальние рука и нога чуть смещены — объём
  const far = (p) => add(p, depth);
  const glow = (d) =>
    `<path d="${d}" fill="${ACCENT}" fill-opacity=".92" filter="url(#fgG)"/>`;
  const torsoShape = (pts) => smooth(pts.map(([t, o]) => J.at(t, o)));
  const fist = (w, e) =>
    circle(add(w, mul(unit(sub(w, e)), 2.5)), 4.6, 'fill="url(#fgB)"');
  const ap = PROF.ua;
  const lp = PROF.th;
  const legFar = [far(J.hip), far(J.knee), far(J.ankle), far(J.toe)];
  return [
    // дальняя сторона
    `<g fill="url(#fgF)" filter="url(#fgS)">`,
    `<path d="${limb(legFar[0], legFar[1], lp)}"/><path d="${limb(legFar[1], legFar[2], PROF.sh)}"/><path d="${foot(legFar[2], legFar[3])}"/>`,
    `<path d="${limb(far(J.sh), far(J.elbow), ap)}"/><path d="${limb(far(J.elbow), far(J.wrist), PROF.fa)}"/>`,
    circle(add(far(J.wrist), mul(unit(sub(J.wrist, J.elbow)), 2.5)), 4.6, ""),
    `</g>`,
    // корпус, шея, голова
    `<g filter="url(#fgS)">`,
    `<path d="${limb(add(J.neck, mul(J.d, -7)), J.head, [
      [0, 6.5, 6],
      [1, 5.5, 5],
    ])}" fill="url(#fgB)"/>`,
    `<path d="${smooth(TORSO.map(([t, o]) => J.at(t, o)))}" fill="url(#fgB)"/>`,
    head(J),
    `</g>`,
    // рельеф корпуса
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
    // ближняя нога
    `<g filter="url(#fgS)">`,
    `<path d="${limb(J.hip, J.knee, lp)}" fill="url(#fgB)"/>`,
    `<path d="${limb(J.knee, J.ankle, PROF.sh)}" fill="url(#fgB)"/>`,
    `<path d="${foot(J.ankle, J.toe)}" fill="url(#fgB)"/>`,
    `</g>`,
    `<path d="${smooth([frame(J.hip, J.knee)(0.2, -6), frame(J.hip, J.knee)(0.55, -5), frame(J.hip, J.knee)(0.85, -3)], false)}" ${LINE}/>`,
    `<path d="${smooth([frame(J.knee, J.ankle)(0.15, 4), frame(J.knee, J.ankle)(0.35, 5), frame(J.knee, J.ankle)(0.6, 2.5)], false)}" ${LINE}/>`,
    h.has("quads") ? glow(belly(J.hip, J.knee, lp, -1, 0.1, 0.92)) : "",
    h.has("hams") ? glow(belly(J.hip, J.knee, lp, 1, 0.12, 0.9)) : "",
    h.has("calves") ? glow(belly(J.knee, J.ankle, PROF.sh, 1, 0.08, 0.7)) : "",
    // ближняя рука
    `<g filter="url(#fgS)">`,
    `<path d="${limb(J.sh, J.elbow, ap)}" fill="url(#fgB)"/>`,
    `<path d="${limb(J.elbow, J.wrist, PROF.fa)}" fill="url(#fgB)"/>`,
    fist(J.wrist, J.elbow),
    `</g>`,
    `<path d="${smooth([frame(J.sh, J.elbow)(0.05, -8), frame(J.sh, J.elbow)(0.3, -3), frame(J.sh, J.elbow)(0.38, 3), frame(J.sh, J.elbow)(0.2, 8)], false)}" ${LINE}/>`,
    h.has("delts") ? glow(belly(J.sh, J.elbow, ap, -1, -0.12, 0.36)) : "",
    h.has("triceps") ? glow(belly(J.sh, J.elbow, ap, 1, 0.2, 0.92)) : "",
    h.has("biceps") ? glow(belly(J.sh, J.elbow, ap, -1, 0.3, 0.92)) : "",
  ].join("");
}

// Инвентарь
const plate = (c, r) =>
  circle(c, r, 'fill="url(#fgP)" stroke="#121218" stroke-width="1.5"') +
  circle(
    c,
    r - 2.6,
    'fill="none" stroke="#f1ece3" stroke-opacity=".25" stroke-width="1.6"',
  ) +
  circle(
    c,
    r * 0.62,
    'fill="none" stroke="#fff" stroke-opacity=".07" stroke-width="3"',
  ) +
  circle(c, r * 0.24, 'fill="#1c1b18" stroke="#8a8378" stroke-width="1.5"') +
  circle(c, 2.6, 'fill="#e8e2d8"');
const bench = (x1, x2, y) =>
  `<g fill="#24221f"><rect x="${x1 + 14}" y="${y + 9}" width="7" height="${FLOOR - y - 9}"/><rect x="${x2 - 22}" y="${y + 9}" width="7" height="${FLOOR - y - 9}"/>` +
  `<rect x="${x1 + 6}" y="${FLOOR - 3}" width="23" height="3" rx="1.5"/><rect x="${x2 - 30}" y="${FLOOR - 3}" width="23" height="3" rx="1.5"/></g>` +
  `<rect x="${x1}" y="${y}" width="${x2 - x1}" height="11" rx="5.5" fill="url(#fgPad)"/>` +
  `<rect x="${x1 + 5}" y="${y + 1}" width="${x2 - x1 - 10}" height="1.6" rx=".8" fill="#fff" fill-opacity=".1"/>`;

const FLOOR = 244;
const LYING = {
  hip: [200, 180],
  torso: 180,
  neck: 182,
  ankle: [248, 237],
  knee: -1,
};

export const FIG = {
  Barbell_Squat: {
    hi: ["quads", "glutes"],
    view: [62, 18, 330],
    a: {
      ankle: [226, 238],
      hipA: [-0.02, -0.985],
      torso: -88,
      neck: -86,
      hand: [-0.03, -0.17],
      elbow: -1,
      knee: -1,
    },
    b: {
      ankle: [226, 238],
      hipA: [-0.4, -0.56],
      torso: -52,
      neck: -64,
      hand: [-0.03, -0.17],
      elbow: -1,
      knee: -1,
    },
    front: (J) => plate(J.wrist, 19),
  },
  "Barbell_Bench_Press_-_Medium_Grip": {
    hi: ["chest", "triceps", "delts"],
    view: [44, 66, 262],
    a: { ...LYING, hand: [-0.04, 0.98], elbow: 1 },
    b: { ...LYING, hand: [-0.24, 0.32], elbow: 1 },
    back: () => bench(92, 228, 192),
    front: (J) => plate(J.wrist, 21),
  },
  "EZ-Bar_Skullcrusher": {
    hi: ["triceps"],
    view: [44, 66, 262],
    a: { ...LYING, hand: [0.12, 0.97], elbow: 1 },
    b: { ...LYING, hand: [0.52, 0.36], elbow: 1 },
    back: () => bench(92, 228, 192),
    front: (J) => plate(J.wrist, 15),
  },
};

const lerp = (a, b, k) =>
  typeof a === "number"
    ? a + (b - a) * k
    : Array.isArray(a)
      ? a.map((v, i) => lerp(v, b[i], k))
      : a;
const mix = (a, b, k) =>
  Object.fromEntries(
    Object.keys(a).map((key) => [key, lerp(a[key], b[key], k)]),
  );

// Свет сверху-слева: тень по нижнему правому краю каждой части (fgS) даёт объём.
const DEFS = `<defs>
  <radialGradient id="fgBg" cx="58%" cy="42%" r="70%"><stop offset="0" stop-color="#26231f"/><stop offset=".55" stop-color="#151412"/><stop offset="1" stop-color="#0d0c0b"/></radialGradient>
  <linearGradient id="fgB" x1="0" y1="30" x2="60" y2="250" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#c9c2b6"/><stop offset=".6" stop-color="#9f988c"/><stop offset="1" stop-color="#6f695f"/></linearGradient>
  <linearGradient id="fgF" x1="0" y1="30" x2="0" y2="250" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#55504a"/><stop offset="1" stop-color="#38352f"/></linearGradient>
  <radialGradient id="fgP" cx="40%" cy="35%" r="75%"><stop offset="0" stop-color="#3a3733"/><stop offset="1" stop-color="#171614"/></radialGradient>
  <linearGradient id="fgPad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4a4640"/><stop offset="1" stop-color="#252320"/></linearGradient>
  <pattern id="fgD" width="16" height="16" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r="1" fill="#fff" opacity=".06"/></pattern>
  <filter id="fgS" x="-20%" y="-20%" width="140%" height="140%">
    <feOffset in="SourceAlpha" dx="-2.5" dy="-3.5"/><feGaussianBlur stdDeviation="2.6" result="b"/>
    <feComposite in="SourceAlpha" in2="b" operator="out" result="edge"/>
    <feFlood flood-color="#2b2823" flood-opacity=".55"/><feComposite in2="edge" operator="in" result="shade"/>
    <feMerge><feMergeNode in="SourceGraphic"/><feMergeNode in="shade"/></feMerge>
  </filter>
  <filter id="fgG" x="-50%" y="-50%" width="200%" height="200%"><feDropShadow dx="0" dy="0" stdDeviation="3.5" flood-color="#fff8ea" flood-opacity=".7"/></filter>
</defs>`;

// k: 0 — поза a, 1 — поза b.
export function figure(id, k = 0) {
  const x = FIG[id];
  const J = joints(mix(x.a, x.b, k));
  const [vx, vy, vw] = x.view;
  const bg = `x="${vx}" y="${vy}" width="${vw}" height="${(vw * 11) / 16}"`;
  return `${DEFS}<rect ${bg} fill="url(#fgBg)"/><rect ${bg} fill="url(#fgD)"/>
  <ellipse cx="215" cy="${FLOOR + 2}" rx="110" ry="7" fill="#000" opacity=".45"/>
  <line x1="-100" y1="${FLOOR}" x2="500" y2="${FLOOR}" stroke="#2b2925" stroke-width="1.5"/>
  ${x.back ? x.back(J) : ""}${person(J, x.hi)}${x.front ? x.front(J) : ""}`;
}

export const figSvg = (id) =>
  `<svg class="fig" viewBox="${FIG[id].view.join(" ")} ${(FIG[id].view[2] * 11) / 16}" preserveAspectRatio="xMidYMid slice" data-fig="${id}" aria-hidden="true">${figure(id, 0)}</svg>`;

// Один цикл rAF на все фигуры на экране: пауза в крайних точках, плавный ход между ними.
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
export function animateFigs() {
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const tick = (now) => {
    const k = phaseAt(now);
    for (const el of document.querySelectorAll("svg[data-fig]")) {
      const r = el.getBoundingClientRect();
      if (r.bottom > 0 && r.top < innerHeight)
        el.innerHTML = figure(el.dataset.fig, k);
    }
    requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
}
