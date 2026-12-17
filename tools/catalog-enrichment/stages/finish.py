#!/usr/bin/env python3
"""finish <run dir> : mark the products read in this run as done (state/content-hashes.json for
properties, state/seo-hashes.json for SEO).

Run it once the run's files are imported on prod. The next `props` run then reads only products
whose name or description changed since, plus new ones.
"""
import json
import os
import sys

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'lib'))
from catalog import Catalog, content_hash, load_seo_hashes, load_state, save_state  # noqa: E402

run = sys.argv[1]
c = Catalog(run)


def read_in(stage):
    path = os.path.join(run, stage, 'all.json')
    return json.load(open(path, encoding='utf-8')) if os.path.exists(path) else []


seo_hashes = load_seo_hashes()          # before content-hashes.json changes: it is the fallback
hashes = load_state('content-hashes.json', {})
read, seo = read_in('props'), read_in('seo')
for items, target in ((read, hashes), (seo, seo_hashes)):
    for item in items:
        target[item['number']] = content_hash(c.by_id[item['id']])
save_state('content-hashes.json', hashes)
save_state('seo-hashes.json', seo_hashes)
open(os.path.join(run, 'FINISHED'), 'w').write('imported on prod\n')
print(f'{len(read)} products marked as read ({len(seo)} for SEO), {len(hashes)} in total')
