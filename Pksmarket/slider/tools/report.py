import json
import sys

d = json.load(sys.stdin)
for r in d["report"]:
    b = r["btn"]
    print(
        sys.argv[1],
        d["width"],
        r["slide"][2:],
        r["bgImg"][:26],
        r["bgSize"],
        "|",
        b["text"],
        b["href"],
        "x",
        b["x"],
        "bot",
        b["fromBottom"],
        b["w"],
        "x",
        b["h"],
        b["bg"],
    )
print("  errors:", d["errors"])
