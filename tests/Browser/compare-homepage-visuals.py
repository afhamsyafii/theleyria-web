"""Inspect existing references, never regenerate them. Requires Pillow outside the app."""
import json
import sys
from pathlib import Path
from urllib.parse import urlsplit

from PIL import Image, ImageChops, ImageStat

folder = Path(sys.argv[1])
legacy = Path(sys.argv[2]) if len(sys.argv) > 2 else None
results = []
failures = []
for width in [375, 768, 1440]:
    before = json.loads((folder / f"before-{width}.json").read_text())
    after = json.loads((folder / f"after-{width}.json").read_text())
    a, b = before["geometry"], after["geometry"]
    if len(a) != len(b) or [n["tag"] for n in a] != [n["tag"] for n in b]:
        raise RuntimeError(f"Structure differs at {width}")
    main = next(i for i, node in enumerate(a) if node["tag"] == "MAIN")
    # The initial before capture retained its smooth-scroll offset. The original
    # main starts at document y=0; the corrected after audit uses instant scroll.
    if abs(b[main]["y"]) > 0.1:
        failures.append(f"After main is displaced from document origin at {width}")
    deltas = []
    for index, (left, right) in enumerate(zip(a, b)):
        values = [abs(left[key] - right[key]) for key in ["x", "w", "h"]]
        if (left["w"] or left["h"]) and (right["w"] or right["h"]):
            ly = left["y"] - (a[main]["y"] if index >= main else 0)
            ry = right["y"] - (b[main]["y"] if index >= main else 0)
            values.append(abs(ly - ry))
        deltas.append(max(values))
    maximum = max(deltas)
    if maximum > 0.1:
        failures.append(f"Visible geometry changed by {maximum}px at {width}")
    if len(before["images"]) != 13 or len(after["images"]) != 13:
        failures.append(f"Photograph count changed at {width}")
    for left, right in zip(before["images"], after["images"]):
        if not left["loaded"] or not right["loaded"]:
            failures.append(f"Undecoded photograph at {width}")
        if urlsplit(left["src"]).path != urlsplit(right["src"]).path:
            failures.append(f"Photograph replaced at {width}")
    row = {"width": width, "nodeCount": len(a), "maximumVisibleDocumentGeometryDeltaPx": maximum,
           "geometryPassAt0_1Px": maximum <= 0.1, "photographic": [], "originalOffline": []}
    for region in ["main", "header"]:
        left = Image.open(folder / f"before-{region}-{width}.png").convert("RGB")
        right = Image.open(folder / f"after-{region}-{width}.png").convert("RGB")
        item = {"region": region, "beforeSize": left.size, "afterSize": right.size}
        if left.size != right.size:
            failures.append(f"Photographic screenshot dimensions differ at {width}/{region}")
        else:
            difference = ImageChops.difference(left, right)
            stats = ImageStat.Stat(difference)
            item.update(pixelIdentical=difference.getbbox() is None,
                        meanAbsoluteRgbDifference=sum(stats.mean) / 3,
                        rmsRgbDifference=sum(stats.rms) / 3)
        row["photographic"].append(item)
        if legacy:
            left = Image.open(legacy / f"capture-{region}-{width}.png").convert("RGB")
            right = Image.open(legacy / f"compare-{region}-{width}.png").convert("RGB")
            row["originalOffline"].append({"region": region, "beforeSize": left.size, "afterSize": right.size,
                                           "pixelIdentical": left.size == right.size and ImageChops.difference(left, right).getbbox() is None})
    results.append(row)
report = {"method": "All visible geometry within 0.1px, same photo paths and decoded images; pixel errors reported for owner review, not hidden by a replacement reference. Original offline differences remain explicit.",
          "results": results, "failures": failures}
(folder / "comparison.json").write_text(json.dumps(report, indent=2) + "\n")
print(json.dumps(report, indent=2))
sys.exit(1 if failures else 0)
