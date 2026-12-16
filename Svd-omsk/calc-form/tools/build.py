"""Собирает site/index.php и site/local/plates/forms/feedback-file-form.php из оригиналов backup-2026-12-16:
новая разметка под флагом, старая — дословно в ветке else (откат = опция svd_calc_v2=N)."""
from pathlib import Path

here = Path(__file__).resolve().parent.parent
bak, site = here / 'backup-2026-12-16', here / 'site'
FLAG = "\\Bitrix\\Main\\Config\\Option::get('main', 'svd_calc_v2', 'N') === 'Y'"

# --- index.php: блок «Закажите расчёт стоимости»
idx = (bak / 'index.php').read_text(encoding='utf-8')
start = idx.index('\t<div class="calc">\n')
end_marker = "\t\t\t]) ?><br>\n\t\t</div>\n\t</div>\n"
end = idx.index(end_marker, start) + len(end_marker)
assert idx.count('\t<div class="calc">\n') == 1 and idx.count(end_marker) == 1
old_block = idx[start:end]
new_block = (
    "<?php if (" + FLAG + " || ($_GET['svd_preview'] ?? '') === '1'):\n"
    "\t$APPLICATION->SetAdditionalCSS(SITE_TEMPLATE_PATH . '/css/svd-calc.css'); ?>\n"
    "\t<section class=\"svd-calc\">\n"
    "\t\t<div class=\"svd-calc__head\">\n"
    "\t\t\t<span class=\"svd-calc__label\">Заявка на расчет</span>\n"
    "\t\t\t<h2 class=\"svd-calc__title\">Закажите расчёт стоимости</h2>\n"
    "\t\t\t<p class=\"svd-calc__desc\">Оставьте заявку, и наши специалисты помогут подобрать подходящие конструкции и рассчитать стоимость. При наличии проекта или технической документации вы можете прикрепить их к заявке.</p>\n"
    "\t\t</div>\n"
    "\t\t<?= tpl('forms/feedback-file-form', [\n"
    "\t\t\t'status' => 'init',\n"
    "\t\t\t'name' => '',\n"
    "\t\t\t'phone' => ''\n"
    "\t\t]) ?>\n"
    "\t</section>\n"
    "<?php else: ?>\n" + old_block + "<?php endif ?>\n"
)
(site / 'index.php').write_text(idx[:start] + new_block + idx[end:], encoding='utf-8')

# --- шаблон формы: его же рендерит FeedbackApi в ответ на htmx, флаг доходит скрытым полем svd_preview
old_form = (bak / 'feedback-file-form.php').read_text(encoding='utf-8')
new_form = (site.parent / 'tools' / 'form-v2.php').read_text(encoding='utf-8')
plate = ("<?php if (" + FLAG + " || ($_GET['svd_preview'] ?? $_POST['svd_preview'] ?? '') === '1'): ?>\n"
         + new_form + "<?php else: ?>\n" + old_form.rstrip('\n') + "\n<?php endif ?>\n")
(site / 'local/plates/forms/feedback-file-form.php').write_text(plate, encoding='utf-8')
print('ok', len(old_block), 'bytes old block')
