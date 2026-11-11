"""Compare retained original photographs/sections without replacing any approved reference."""
import json
import sys
from pathlib import Path
from PIL import Image, ImageChops, ImageStat

root = Path(sys.argv[1])
browser = Path(sys.argv[2])
contract = json.loads(Path('tests/Fixtures/homepage-cms-changes.json').read_text())
removed = {i for g in contract['removedGroups'] for i in range(g['start'], g['endExclusive'])}
kept = [i for i in range(307) if i not in removed]
# Original fixture node boundaries; no subtree is blanket-ignored in the exact PHP/JS DOM contract.
sections = [('hero',46,65),('at-a-glance',65,76),('philosophy',76,103),('selected-work-empty',126,135),('enquiry',135,144),('coverage',217,253),('closing',292,307)]
results = []
failures = []
for width in [375,768,1440]:
    before = json.loads((root/'visual'/f'before-{width}.json').read_text())['geometry']
    after = json.loads((browser/f'empty-geometry-{width}.json').read_text())
    if len(before) != 307 or len(after) != len(kept):
        raise RuntimeError('Unexpected original/empty-state geometry length')
    mapping = dict(zip(kept,after))
    left = Image.open(root/'visual'/f'before-main-{width}.png').convert('RGB')
    right = Image.open(browser/f'empty-main-{width}.png').convert('RGB')
    row = {'width':width,'intentionalMainHeightBefore':left.height,'intentionalEmptyMainHeightAfter':right.height,'sections':[]}
    for name,start,end in sections:
        a,b=before[start],mapping[start]
        maximum = 0
        for index in range(start,end):
            one,two=before[index],mapping[index]
            values=[abs(one[k]-two[k]) for k in ['x','w','h']]
            if one['w'] and two['w']:
                values.append(abs((one['y']-a['y'])-(two['y']-b['y'])))
            maximum=max(maximum,*values)
        aa=left.crop((0,round(a['y']),width,round(a['y']+a['h'])))
        bb=right.crop((0,round(b['y']),width,round(b['y']+b['h'])))
        pixel={'beforeSize':aa.size,'afterSize':bb.size,'pixelIdentical':False}
        if aa.size==bb.size:
            diff=ImageChops.difference(aa,bb);pixel.update(pixelIdentical=diff.getbbox() is None,meanAbsoluteRgbDifference=sum(ImageStat.Stat(diff).mean)/3)
        row['sections'].append({'section':name,'maximumLocalGeometryDeltaPx':maximum,**pixel})
        if maximum>0.1:failures.append(f'{name} geometry differs at {width}: {maximum}')
    a=Image.open(root/'visual'/f'before-header-{width}.png').convert('RGB');b=Image.open(browser/f'empty-header-{width}.png').convert('RGB')
    row['headerPixelIdentical']=a.size==b.size and ImageChops.difference(a,b).getbbox() is None
    if not row['headerPixelIdentical']:failures.append(f'Header photographic difference at {width}')
    results.append(row)
report={'method':'Compare retained fixed sections against pre-change loaded-photo references, geometry relative to section origin (0.1px). Actual whole-main height changes and unmasked pixel differences are reported; no baseline regenerated. Seven exact empty-state DOM comparisons and original populated component classes are checked separately.','results':results,'failures':failures}
(root/'visual-review.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report,indent=2))
sys.exit(bool(failures))
