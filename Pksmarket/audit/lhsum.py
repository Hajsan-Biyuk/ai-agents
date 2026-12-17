"""Среднее по 2 прогонам Lighthouse: python3 lhsum.py <папка>."""

import glob
import json
import os
import sys
from pathlib import Path


def m(f):
    d = json.loads(Path(f).read_text())
    a = d["audits"]
    return {
        "score": d["categories"]["performance"]["score"] * 100,
        "fcp": a["first-contentful-paint"]["numericValue"] / 1000,
        "lcp": a["largest-contentful-paint"]["numericValue"] / 1000,
        "tbt": a["total-blocking-time"]["numericValue"],
        "cls": a["cumulative-layout-shift"]["numericValue"],
        "si": a["speed-index"]["numericValue"] / 1000,
        "mb": a["total-byte-weight"]["numericValue"] / 1024 / 1024,
    }


d = sys.argv[1]
names = sorted(
    {os.path.basename(f).rsplit("_", 1)[0] for f in glob.glob(d + "/*_[12].json")}
)
for p in names:
    ms = [m(f) for f in sorted(glob.glob(f"{d}/{p}_[12].json"))]
    av = {k: sum(x[k] for x in ms) / len(ms) for k in ms[0]}
    print(
        f"{p:9}",
        " ".join(f"{k}={v:.2f}" for k, v in av.items()),
        "| cls",
        [round(x["cls"], 3) for x in ms],
    )
