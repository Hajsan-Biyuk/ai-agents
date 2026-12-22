# Только чтение: последние сделки с сайта в Б24 pksmarket (вебхук из pks-b24.php)
import json, re, sys, urllib.request
hook = re.search(r"return '(https://pksmarket\.bitrix24\.ru/rest/[^']+)'", open('code.txt', encoding='utf-8').read()).group(1)
def call(m, p):
    r = urllib.request.Request(hook + m + '.json', json.dumps(p).encode(), {'Content-Type': 'application/json'})
    return json.load(urllib.request.urlopen(r, timeout=30))
n = int(sys.argv[1]) if len(sys.argv) > 1 else 25
res = call('crm.deal.list', {'order': {'ID': 'DESC'}, 'filter': {'SOURCE_ID': 'WEB'},
    'select': ['ID', 'TITLE', 'DATE_CREATE', 'COMMENTS', 'UF_CRM_1752836019', 'ASSIGNED_BY_ID', 'CATEGORY_ID', 'STAGE_ID', 'SOURCE_DESCRIPTION', 'ORIGINATOR_ID']})
for d in res['result'][:n]:
    c = re.sub(r'<br\s*/?>', ' | ', d.get('COMMENTS') or '').replace('\n', ' | ')
    print(d['ID'], d['DATE_CREATE'][:16], 'город', d.get('UF_CRM_1752836019'), 'отв', d['ASSIGNED_BY_ID'], 'кат', d['CATEGORY_ID'], d['STAGE_ID'], d['TITLE'])
    print('   ', c[:400])
