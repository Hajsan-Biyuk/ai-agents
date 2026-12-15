# Bitrix: редизайн живого сайта под флагом предпросмотра (эталон — Laminarium, 18.11.2026)

- Всё новое — `/local/templates/.default/<prefix>/` + `components/<ns>/<comp>/<prefix>_*` (не затрёт обновление решения).
- Бридж не создаёт папки и не пишет бинарники → папки/шрифты/картинки заранее архивом через админку.
- Флаг: `flag.php` с `function_exists`, `?x_preview=1` → cookie 30 дней, `=0` удаляет; подключать через `is_file()`.
- Развилки в боевых файлах ставить с колонки 0: `<?if($flag):?>…<?else:?>\n` и `<?endif;?>` — PHP съедает перевод строки, вывод без флага байт-в-байт. Проверка: убрать `<\?.*?\?>\n?` из старого и нового файла — статический HTML должен совпасть.
- После каждой правки: curl без cookie 6 страниц, diff с эталоном с нормализацией (sessid, randString, captcha_code, sale_gift_product_N, recaptcha-XXXX).
- Шапка/подвал вне `#footer` Аспро → убрать `.wrapper{padding-bottom}` в CSS, грузящемся только под флагом.
- Кеш компонентов через бридж не сбросить → служебный параметр версии (`LAM_V`) в вызове компонента.
- Корзина в шапке: свой `sale.basket.basket.line` шаблон + перерисовка по `OnBasketChange` и `ajaxComplete` на `/ajax/item.php` (Аспро событие не шлёт).
- Избранное/сравнение в своих карточках: классы Аспро `wish_item text` / `compare_item text` + `data-item`, `data-iblock`.
- Если Browser pane блокирует подресурсы (ERR_BLOCKED_BY_CLIENT) — headless Chrome через CDP (node, свой профиль в /tmp).

## Дополнения — richcomfort.ru (Аспро allcorp3), 15.12.2026

- Композит: при предпросмотре ≠ значению по умолчанию — `Composite\Page::getInstance()->markNonCacheable()` + cookie `BITRIX_SM_NCC=Y`, иначе личный вид попадёт в общий кеш.
- Выкладка разовым PHP из админки: `opcache_reset()` откладывается до конца этого же запроса — проверки страниц видят старый header.php. Сбрасывать точечно `opcache_invalidate($file, true)` + `sleep(3)` (revalidate_freq = 2).
- mod_pagespeed переписывает адреса CSS/JS (`A.rc.css,qv=….pagespeed.cf….css`) не сразу, а когда прогреет кеш → проверки ищут каталог (`/rc/css/`), не имя файла.
- Свой CSS поверх Аспро: все селекторы с префиксом `.rc-on` (postcss walkRules, классы на `<body>` — слитно `.rc-on.rc-overlay`), иначе `.rc-on .x` против Аспро перебивает собственные медиазапросы.
- `@prettier/plugin-php` 0.26 ломает шаблоны с `<?= … ?><?php if …` (теряет echo, склеивает выражения) — шаблоны только `php -l`, prettier только для чистого PHP.
- Летающая корзина Аспро (`.basket.fly`): свою кнопку открывать `setTimeout(() => opener.click(), 0)` — иначе Аспро закрывает её как «клик снаружи»; вкладки `.right-sidebar-wrapper` можно скрыть, корзина работает.
- `ShowPageType('header')` подключает ещё `include/header/under_header.php`, `'footer'` — `above_footer.php` и `under_footer.php` (окно cookie, счётчики, корзина, поиск): при замене шапки/подвала подключать их самому.
