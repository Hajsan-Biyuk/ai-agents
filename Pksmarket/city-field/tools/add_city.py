# Вставляет блок «Город» после .item-form с полем-якорем (usr-tel, иначе usr-mail); перевод строк файла сохраняется.
import re, sys
BLOCK = ['<div class="item-form">',
         '\t<select name="usr-city" aria-label="Город" required>',
         '\t\t<option value="" disabled selected>Выберите город</option>',
         '\t\t<option>Краснодар</option>',
         '\t\t<option>Симферополь</option>',
         '\t\t<option>Мариуполь</option>',
         '\t</select>',
         '</div>']
for path in sys.argv[1:]:
    raw = open(path, encoding='utf-8', newline='').read()
    nl = '\r\n' if '\r\n' in raw else '\n'
    lines = raw.split(nl)
    assert 'usr-city' not in raw, path
    anchor = 'name="usr-tel"' if 'name="usr-tel"' in raw else 'name="usr-mail"'
    i = next(n for n, l in enumerate(lines) if anchor in l)
    assert '<div class="item-form">' in lines[i - 1] and lines[i + 1].strip() == '</div>', path
    ind = re.match(r'\s*', lines[i - 1]).group(0)
    lines[i + 2:i + 2] = [ind + b for b in BLOCK]
    open(path, 'w', encoding='utf-8', newline='').write(nl.join(lines))
    print(path, anchor, repr(nl))
