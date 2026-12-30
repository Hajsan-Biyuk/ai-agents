"""before/ + правки -> theme/. Запуск из grafik-yanvar/: python3 tools/build.py"""

from pathlib import Path

root = Path(__file__).resolve().parents[1]
page = (root / "before/front-page.php").read_text()

LOOP = "<?php foreach (get_field('баннер') as $v_banner) { ?>"
LOOP_NEW = """<?php foreach (get_field('баннер') as $v_banner) {
                    // Слайд с датой «Показывать по» пропадает на следующий день.
                    if(!empty($v_banner['показывать_по']) && $v_banner['показывать_по'] < wp_date('Y-m-d')){ continue; } ?>"""
ITEM = '<div class="item-banner">'
ITEM_NEW = """<div class="item-banner<?php if(empty($v_banner['изображение'])){ ?> item-banner_photo<?php } ?>">"""

for old, new in ((LOOP, LOOP_NEW), (ITEM, ITEM_NEW)):
    assert page.count(old) == 1, old
    page = page.replace(old, new)

(root / "theme/front-page.php").write_text(page)
css = (root / "before/main.css").read_text()
assert "item-banner_photo" not in css
(root / "theme/css/main.css").write_text(
    css.rstrip("\n") + "\n" + (root / "tools/item-banner_photo.css").read_text()
)
print("ok")
