// Стилизованные фигуры упражнений: SVG, вид сбоку, мужская и женская версии.
// Поза — точки (таз, стопа, кисть) и углы корпуса и головы; локти и колени считаются через IK,
// поэтому одна поза подходит обоим телам. Анимация — плавный переход между позами a и b.

const BODY = {
  m: {
    torso: 62,
    neck: 9,
    head: 12.5,
    ua: 37,
    fa: 33,
    th: 51,
    sh: 49,
    foot: 19,
    w: {
      ua: [8.5, 6.5],
      fa: [6.5, 4.5],
      th: [12, 7.5],
      sh: [7.5, 4.5],
      foot: [4.5, 3],
      neck: 6,
    },
    // контур корпуса: [доля от таза к плечу, смещение вперёд(+)/назад(−)]
    front: [
      [-0.08, 11],
      [0.3, 12],
      [0.68, 18],
      [0.96, 11],
    ],
    back: [
      [1.04, -9],
      [0.8, -14.5],
      [0.45, -11],
      [0.15, -13],
      [-0.05, -13],
    ],
  },
  f: {
    torso: 57,
    neck: 9,
    head: 11.5,
    ua: 34,
    fa: 30,
    th: 50,
    sh: 47,
    foot: 17,
    w: {
      ua: [6.8, 5],
      fa: [5, 3.8],
      th: [12, 6.5],
      sh: [6.5, 4],
      foot: [4, 2.6],
      neck: 4.8,
    },
    front: [
      [-0.08, 9],
      [0.35, 8],
      [0.66, 13],
      [0.96, 8],
    ],
    back: [
      [1.04, -7],
      [0.8, -9.5],
      [0.45, -7],
      [0.12, -14.5],
      [-0.06, -14],
    ],
  },
};

const add = (a, b) => [a[0] + b[0], a[1] + b[1]];
const sub = (a, b) => [a[0] - b[0], a[1] - b[1]];
const mul = (a, k) => [a[0] * k, a[1] * k];
const len = (a) => Math.hypot(a[0], a[1]);
const unit = (a) => mul(a, 1 / (len(a) || 1));
const perp = (a) => [-a[1], a[0]]; // «вперёд» для направления «вверх по телу» при взгляде вправо
const dir = (deg) => [
  Math.cos((deg * Math.PI) / 180),
  Math.sin((deg * Math.PI) / 180),
];
const f = (p) => `${p[0].toFixed(1)} ${p[1].toFixed(1)}`;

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

// Капсула с разной толщиной концов.
function seg(p, q, ra, rb, fill) {
  const n = perp(unit(sub(q, p)));
  return `<path fill="${fill}" d="M${f(add(p, mul(n, ra)))}L${f(add(q, mul(n, rb)))}A${rb} ${rb} 0 0 0 ${f(
    sub(q, mul(n, rb)),
  )}L${f(sub(p, mul(n, ra)))}A${ra} ${ra} 0 0 0 ${f(add(p, mul(n, ra)))}Z"/>`;
}

// Замкнутая сглаженная кривая через точки (Catmull-Rom → Безье).
function smooth(P) {
  let s = `M${f(P[0])}`;
  for (let i = 0; i < P.length; i++) {
    const [p0, p1, p2, p3] = [-1, 0, 1, 2].map(
      (k) => P[(i + k + P.length) % P.length],
    );
    s += `C${f(add(p1, mul(sub(p2, p0), 1 / 6)))} ${f(sub(p2, mul(sub(p3, p1), 1 / 6)))} ${f(p2)}`;
  }
  return `${s}Z`;
}

function joints(p, B) {
  const leg = B.th + B.sh;
  const arm = B.ua + B.fa;
  const hip = p.hipA ? add(p.ankle, mul(p.hipA, leg)) : p.hip;
  const d = dir(p.torso);
  const n = perp(d);
  const at = (t, o) => add(add(hip, mul(d, t * B.torso)), mul(n, o));
  const neck = at(1, 0);
  const head = add(neck, mul(dir(p.neck), B.neck + B.head));
  const sh = at(0.9, -1);
  const target = add(sh, add(mul(d, p.hand[0] * arm), mul(n, p.hand[1] * arm)));
  const [elbow, wrist] = ik(sh, target, B.ua, B.fa, p.elbow);
  const [knee, ankle] = ik(hip, p.ankle, B.th, B.sh, p.knee);
  const toe = add(ankle, mul(dir(p.toe ?? 0), B.foot));
  return {
    hip,
    d,
    n,
    at,
    neck,
    head,
    sh,
    elbow,
    wrist,
    knee,
    ankle,
    toe,
    tail: p.tail,
  };
}

const SKIN = "url(#fgB)";
const FAR = "#4b4960";
const HAIR = "#6d6888";
const LIME = "#d4ff3a";

function person(J, B, sex, hi) {
  const h = new Set(hi);
  const w = B.w;
  const depth = [5, -3]; // дальние рука и нога чуть смещены — объём
  const fs = (a, b, r, fill = FAR) =>
    seg(add(a, depth), add(b, depth), r[0], r[1], fill);
  const hd = unit(sub(J.head, J.neck));
  const face = perp(hd);
  const torso = smooth([...B.front, ...B.back].map(([t, o]) => J.at(t, o)));
  const glow = (s) => `<g filter="url(#fgG)">${s}</g>`;
  const ell = (t, o, rx, ry, rot) => {
    const c = J.at(t, o);
    const a = (Math.atan2(J.d[1], J.d[0]) * 180) / Math.PI + rot;
    return `<ellipse cx="${c[0].toFixed(1)}" cy="${c[1].toFixed(1)}" rx="${rx}" ry="${ry}" transform="rotate(${a.toFixed(1)} ${f(c)})" fill="${LIME}"/>`;
  };
  const hairBack = add(J.head, add(mul(face, -2.2), mul(hd, 1.6)));
  return [
    // дальняя сторона
    fs(J.hip, J.knee, w.th),
    fs(J.knee, J.ankle, w.sh),
    fs(J.ankle, J.toe, w.foot),
    fs(J.sh, J.elbow, w.ua),
    fs(J.elbow, J.wrist, w.fa),
    // корпус и голова
    seg(add(J.neck, mul(J.d, -6)), J.head, w.neck, w.neck, SKIN),
    sex === "f"
      ? seg(
          add(J.head, add(mul(face, -B.head * 0.8), mul(hd, 0.25 * B.head))),
          add(J.head, add(mul(dir(J.tail), 27), mul(face, -B.head * 0.6))),
          6.5,
          3,
          HAIR,
        )
      : "",
    `<circle cx="${hairBack[0].toFixed(1)}" cy="${hairBack[1].toFixed(1)}" r="${B.head + 1.6}" fill="${HAIR}"/>`,
    `<circle cx="${J.head[0].toFixed(1)}" cy="${J.head[1].toFixed(1)}" r="${B.head}" fill="${SKIN}"/>`,
    `<path d="${torso}" fill="${SKIN}"/>`,
    h.has("chest") ? glow(ell(0.68, 7, 12, 6.5, 0)) : "",
    h.has("glutes") ? glow(ell(0.06, -6.5, 9, 7.5, 0)) : "",
    h.has("back") ? glow(ell(0.6, -6.5, 15, 5, 0)) : "",
    h.has("abs") ? glow(ell(0.35, 6, 13, 4.5, 0)) : "",
    // ближняя сторона
    seg(J.hip, J.knee, w.th[0], w.th[1], h.has("quads") ? LIME : SKIN),
    seg(J.knee, J.ankle, w.sh[0], w.sh[1], SKIN),
    seg(J.ankle, J.toe, w.foot[0], w.foot[1], SKIN),
    h.has("quads") ? glow(seg(J.hip, J.knee, w.th[0], w.th[1], LIME)) : "",
    h.has("delts")
      ? glow(
          `<circle cx="${J.sh[0].toFixed(1)}" cy="${J.sh[1].toFixed(1)}" r="${w.ua[0] + 1}" fill="${LIME}"/>`,
        )
      : "",
    (h.has("triceps") || h.has("biceps") ? glow : (s) => s)(
      seg(
        J.sh,
        J.elbow,
        w.ua[0],
        w.ua[1],
        h.has("triceps") || h.has("biceps") ? LIME : SKIN,
      ),
    ),
    seg(J.elbow, J.wrist, w.fa[0], w.fa[1], SKIN),
  ].join("");
}

// Инвентарь
const plate = (c, r) =>
  `<circle cx="${c[0].toFixed(1)}" cy="${c[1].toFixed(1)}" r="${r}" fill="rgb(124 92 255 / 22%)" stroke="#7c5cff" stroke-width="3"/>` +
  `<circle cx="${c[0].toFixed(1)}" cy="${c[1].toFixed(1)}" r="${r * 0.45}" fill="none" stroke="rgb(155 134 255 / 50%)" stroke-width="1.5"/>` +
  `<circle cx="${c[0].toFixed(1)}" cy="${c[1].toFixed(1)}" r="3.5" fill="#0e0e12" stroke="#b9a9ff" stroke-width="1.5"/>`;
const bench = (x1, x2, y) =>
  `<rect x="${x1 + 14}" y="${y + 8}" width="6" height="${FLOOR - y - 8}" fill="#2a2934"/>` +
  `<rect x="${x2 - 20}" y="${y + 8}" width="6" height="${FLOOR - y - 8}" fill="#2a2934"/>` +
  `<rect x="${x1}" y="${y}" width="${x2 - x1}" height="10" rx="5" fill="#34333f"/>` +
  `<rect x="${x1 + 4}" y="${y}" width="${x2 - x1 - 8}" height="2" rx="1" fill="#55536a"/>`;

const FLOOR = 244;
const LYING = {
  hip: [200, 180],
  torso: 180,
  neck: 182,
  ankle: [248, 237],
  knee: -1,
  tail: 182,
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
      tail: 115,
    },
    b: {
      ankle: [226, 238],
      hipA: [-0.4, -0.56],
      torso: -52,
      neck: -64,
      hand: [-0.03, -0.17],
      elbow: -1,
      knee: -1,
      tail: 150,
    },
    front: (J) => plate(J.wrist, 18),
  },
  "Barbell_Bench_Press_-_Medium_Grip": {
    hi: ["chest", "triceps", "delts"],
    view: [44, 66, 262],
    a: { ...LYING, hand: [-0.04, 0.98], elbow: 1 },
    b: { ...LYING, hand: [-0.24, 0.3], elbow: 1 },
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

const DEFS = `<defs>
  <radialGradient id="fgBg" cx="58%" cy="42%" r="70%"><stop offset="0" stop-color="#2a2350"/><stop offset=".55" stop-color="#14131c"/><stop offset="1" stop-color="#0d0d12"/></radialGradient>
  <linearGradient id="fgB" x1="0" y1="40" x2="0" y2="250" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#f6f5fb"/><stop offset="1" stop-color="#aeacc2"/></linearGradient>
  <pattern id="fgD" width="16" height="16" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r="1" fill="#ffffff" opacity=".06"/></pattern>
  <filter id="fgG" x="-50%" y="-50%" width="200%" height="200%"><feDropShadow dx="0" dy="0" stdDeviation="4" flood-color="#d4ff3a" flood-opacity=".75"/></filter>
</defs>`;

// k: 0 — поза a, 1 — поза b.
export function figure(id, sex, k = 0) {
  const x = FIG[id];
  const B = BODY[sex === "f" ? "f" : "m"];
  const J = joints(mix(x.a, x.b, k), B);
  const [vx, vy, vw] = x.view;
  const bg = `x="${vx}" y="${vy}" width="${vw}" height="${(vw * 11) / 16}"`;
  return `${DEFS}<rect ${bg} fill="url(#fgBg)"/><rect ${bg} fill="url(#fgD)"/>
  <ellipse cx="215" cy="${FLOOR + 2}" rx="110" ry="7" fill="#000" opacity=".45"/>
  <line x1="-100" y1="${FLOOR}" x2="500" y2="${FLOOR}" stroke="#2c2b36" stroke-width="1.5"/>
  ${x.back ? x.back(J) : ""}${person(J, B, sex, x.hi)}${x.front ? x.front(J) : ""}`;
}

export const figSvg = (id, sex) =>
  `<svg class="fig" viewBox="${FIG[id].view.join(" ")} ${(FIG[id].view[2] * 11) / 16}" preserveAspectRatio="xMidYMid slice" data-fig="${id}" data-sex="${sex}" role="img" aria-hidden="true">${figure(id, sex, 0)}</svg>`;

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
        el.innerHTML = figure(el.dataset.fig, el.dataset.sex, k);
    }
    requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
}
