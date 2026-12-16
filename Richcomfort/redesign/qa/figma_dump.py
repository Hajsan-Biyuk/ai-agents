"""Дерево узла Figma с размерами, отступами, шрифтами и заливками — для сверки вёрстки.
python3 -I figma_dump.py nodes.json NODE_ID [глубина]  (nodes.json — ответ /v1/files/<key>/nodes)
Координаты — от левого верхнего угла узла."""

import json
import sys

src, nid = sys.argv[1], sys.argv[2]
maxd = int(sys.argv[3]) if len(sys.argv) > 3 else 12
with open(src, encoding="utf-8") as fh:
    data = json.load(fh)


def find(n):
    if n["id"] == nid:
        return n
    for c in n.get("children", []):
        r = find(c)
        if r:
            return r


def col(c, op=1):
    a = c.get("a", 1) * op
    rgb = (
        f"#{round(c['r'] * 255):02x}{round(c['g'] * 255):02x}{round(c['b'] * 255):02x}"
    )
    return rgb if a >= 0.999 else f"{rgb}/{a:.2f}"


def paint(ps):
    out = []
    for p in ps or []:
        if not p.get("visible", True):
            continue
        if p["type"] == "SOLID":
            out.append(col(p["color"], p.get("opacity", 1)))
        elif p["type"].startswith("GRAD"):
            out.append(
                "grad("
                + ",".join(
                    f"{col(s['color'])}@{s['position']:.2f}" for s in p["gradientStops"]
                )
                + ")"
            )
        elif p["type"] == "IMAGE":
            out.append("img:" + p.get("imageRef", "")[:8])
    return out


root = None
for v in data["nodes"].values():
    root = root or find(v["document"])
b0 = root["absoluteBoundingBox"]


def show(n, d=0):
    b = n.get("absoluteBoundingBox") or {}
    s = (
        "  " * d
        + f"{n['type'][:4]} {n['id']} '{n.get('name', '')[:24]}' {round(b.get('x', 0) - b0['x'])},{round(b.get('y', 0) - b0['y'])} {round(b.get('width', 0))}x{round(b.get('height', 0))}"
    )
    f = paint(n.get("fills"))
    if f:
        s += " F" + ",".join(f)
    st = paint(n.get("strokes"))
    if st:
        s += f" S{','.join(st)}/{n.get('strokeWeight')}"
    if n.get("cornerRadius"):
        s += f" r{n['cornerRadius']}"
    if n.get("opacity", 1) != 1:
        s += f" op{round(n['opacity'], 2)}"
    if n.get("layoutMode"):
        s += f" {n['layoutMode'][0]} gap{n.get('itemSpacing', 0)} p{n.get('paddingTop', 0)},{n.get('paddingRight', 0)},{n.get('paddingBottom', 0)},{n.get('paddingLeft', 0)}"
    if n["type"] == "TEXT":
        t = n.get("style", {})
        s += f" «{n.get('characters', '')[:60]}» {t.get('fontFamily')} {t.get('fontWeight')} {t.get('fontSize')}/{round(t.get('lineHeightPx', 0))}"
        if t.get("textCase"):
            s += " " + t["textCase"]
        if t.get("letterSpacing"):
            s += f" ls{round(t['letterSpacing'], 2)}"
    print(s)
    if (
        d < maxd
        and n["type"] not in ("VECTOR", "BOOLEAN_OPERATION", "GROUP")
        and not (n["type"] == "INSTANCE" and "icon" in n.get("name", ""))
    ):
        for c in n.get("children", []):
            show(c, d + 1)


show(root)
