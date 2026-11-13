"""Compare new before/after observations without changing approved visual contracts."""
import json
import math
from pathlib import Path
import sys
from PIL import Image, ImageChops, ImageDraw

root = Path(sys.argv[1])
results = []
for page in ['home', 'about']:
    for width in [375, 768, 1440]:
        state = json.loads((root / f'before-{page}-{width}.json').read_text())
        for region in ['main', 'header']:
            before = Image.open(root / f'before-{page}-{width}-{region}.png').convert('RGB')
            after = Image.open(root / f'after-{page}-{width}-{region}.png').convert('RGB')
            if before.size != after.size:
                raise SystemExit('Screenshot geometry changed')
            diff = ImageChops.difference(before, after)
            changed = sum(p != (0, 0, 0) for p in diff.getdata())
            # Only measured inline text rectangles, never whole sections or arbitrary masks.
            mask = Image.new('1', before.size)
            draw = ImageDraw.Draw(mask)
            if page == 'home' and region == 'main':
                for node in state['allowedText']:
                    for r in node['rects']:
                        draw.rectangle((math.floor(r['x'])-1, math.floor(r['y'])-1,
                                        math.ceil(r['x']+r['width'])+1, math.ceil(r['y']+r['height'])+1), fill=1)
            outside = sum(p != (0, 0, 0) and not allowed for p, allowed in zip(diff.getdata(), mask.getdata()))
            results.append(dict(page=page, width=width, region=region, changed_pixels=changed, outside_text_pixels=outside))
            if outside:
                raise SystemExit(f'Unapproved pixel change: {page}/{width}/{region}: {outside}')
(root / 'pixel-results.json').write_text(json.dumps(results, indent=2)+'\n')
print(json.dumps(dict(passed=True, comparisons=len(results), results=results)))
