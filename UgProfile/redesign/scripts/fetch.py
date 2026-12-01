"""Скачать файлы через бридж: python3 fetch.py OUTDIR path1 path2 ... -> OUTDIR/<path>, хэши в OUTDIR/_hashes.json"""
import json, os, sys, urllib.request
here = os.path.dirname(os.path.abspath(__file__))
bridge = os.path.join(here, '../../../bitrix_bridge_cursor_compiled')
env = dict(l.strip().split('=', 1) for l in open(os.path.join(bridge, '.env.ug-profile')) if '=' in l and not l.startswith('#'))
base, key = env['BITRIX_BRIDGE_URL'].rstrip('/'), env['BITRIX_BRIDGE_KEY']
out = sys.argv[1]
hp = os.path.join(out, '_hashes.json')
hashes = json.load(open(hp)) if os.path.exists(hp) else {}
for p in sys.argv[2:]:
    req = urllib.request.Request(base + '/local/modules/cursor.bitrixbridge/tools/bridge.php?action=file.get',
        data=json.dumps({'path': p}).encode(), method='POST',
        headers={'X-Cursor-Bridge-Key': key, 'Content-Type': 'application/json'})
    try:
        r = json.loads(urllib.request.urlopen(req, timeout=60).read())
    except Exception as e:
        print('ERR', p, e); continue
    d = r.get('data') or {}
    if not r.get('ok') or 'content' not in d:
        print('ERR', p, str(r)[:200]); continue
    dst = os.path.join(out, p.lstrip('/'))
    os.makedirs(os.path.dirname(dst), exist_ok=True)
    open(dst, 'w', encoding='utf-8').write(d['content'])
    hashes[p] = d.get('hash')
    print('ok', p, len(d['content']))
json.dump(hashes, open(hp, 'w'), indent=1, ensure_ascii=False)
