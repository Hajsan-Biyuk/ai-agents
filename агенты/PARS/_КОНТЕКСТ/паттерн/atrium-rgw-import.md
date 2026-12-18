# Паттерн — Атриум / RGW (Bitrix Aspro Max)

**Сайт:** https://atriumceramic.ru · ИБ 61 · upsert `CML2_ARTICLE`  
**Код:** `Атриум/import/` · PHP: `Атриум/site/local/php_interface/atrium_import/`  
**Креды:** `Атриум/site.env.prod` (не коммитить). SSH `atriumcerami_usr@185.151.240.222`. `sshpass` нет — SFTP/SSH через **paramiko**.

Эталон логов: `2026-08-17_atrium_rgw_trays.md`, `2026-08-18_atrium_rgw_systems.md`, `2026-08-18_atrium_rgw_ceramic_trays_form.md`, `2026-08-18_atrium_rgw_side_panels.md`, `2026-08-19_atrium_rgw_doors.md`, `2026-08-19_atrium_rgw_partitions.md`, `2026-08-20_atrium_rgw_cabins.md`. Бой D&K/DQ: `import/reports/2026-08-05_161335_dk.json`.

Источники Excel: `Атриум/Новый импорт RGW/RGW-объединенный импорт/` (`_отчет.txt`) · `Атриум/Новый импорт/DK-ОСНОВНОЙ.xlsx`.

---

## Статус выгрузки на atriumceramic.ru

Актуально на **20.08.2026**. Считается выгруженным только боевой импорт (лог PASS / `status: imported`). Строки `_отчет.txt` — объём склейки прайсов, не факт выгрузки.

Один файл часто раскладывается в **несколько разделов** сайта (`suppliers/rgw/categories.yaml`, `suppliers/dk/categories.yaml`).

### Уже на сайте

| Бренд | Excel | Строк | Бой | Раздел(ы) на сайте | Оси / вариативность |
|---|---|---|---|---|---|
| **RGW** | Поддоны, комплекующие для поддонов.xlsx | 418 (`_отчет`: 238 + 180) | 17.08 `prices_only` + фото: create=85, затем точечный `force_full` осей; 18.08 форма 9 керамических (update=9); догрузка фото 157 карточек | [Поддоны](https://atriumceramic.ru/catalog/santekhnika/dushevye-poddony-i-komplektuyushchie/dushevye-poddoni/) · [Комплектующие](https://atriumceramic.ru/catalog/santekhnika/dushevye-poddony-i-komplektuyushchie/komplektuyushchie-dlya-dushevykh-poddonov/) | цвет (`COLOR_REF2`) + размер поддона/экрана; **без** исполнения стекла. Семьи ST, TSS. 9 керамических CR — simples (форма `PROP_206`) |
| **RGW** | Душевые системы.xlsx | 124 (`_отчет`: 69 + 55) | 18.08 `force_full`, photos=true: create=55, update=69 | [Системы](https://atriumceramic.ru/catalog/santekhnika/dushevaya-programma-i-komplektuyushchie/dushevye-sistemy-d/) · [Верхние лейки](https://atriumceramic.ru/catalog/santekhnika/dushevaya-programma-i-komplektuyushchie/verkhnyaya-dushevaya-leyka-d/) · [Смесители скрытого монтажа](https://atriumceramic.ru/catalog/santekhnika/dushevaya-programma-i-komplektuyushchie/smesiteli-skrytogo-montazha/) (и смежные: гарнитуры, штанги, держатели). Код панелей сайта — `dushevye-paneli-r` | цвет покрытия + размер лейки (SP-81/82) + форма дивертора (`PROP_206`). Класс mixer ≠ set |
| **RGW** | Боковые панели.xlsx | 151 (файл с нуля) | 18.08 контент `force_full` photos=false: create=44, update=107; затем фото 151 | [Перегородки](https://atriumceramic.ru/catalog/santekhnika/dushevye-dveri-ograzhdeniya-boksy/dushevye-peregorodki-r/) | цвет профиля `PROP_1278` + стекло `PROP_1393` + ширина `PROP_1403`. Диапазон в карточку, не ось. `Z-050-1` ≠ `Z-050-2` ≠ `Z-050-3` ≠ `Z-050-5` |
| **RGW** | Душевые двери.xlsx | 864 в боевом конверте (`_отчет`: 867) | 19.08 контент `force_full` photos=false: create=471, update=393; фото 863 + повтор deadlock `350801716-11` | [Душевые двери](https://atriumceramic.ru/catalog/santekhnika/dushevye-dveri-ograzhdeniya-boksy/dushevye-dveri-k/) | как у панелей + диапазон `RAZMERY_S_DIAPAZONOM` только если не 1:1 с шириной. 42 linked + 7 simple. `CL-14S` = Сатин в семье `CL-14`. PA-114 купе — одна VARIKS (34) |
| **RGW** | Душевая перегородка (правки).xlsx | 562 (`_отчет`: 232 + 330) | 19.08 контент `force_full` photos=false: create=210, update=352; фото 562 | [Перегородки](https://atriumceramic.ru/catalog/santekhnika/dushevye-dveri-ograzhdeniya-boksy/dushevye-peregorodki-r/) (тот же раздел, что панели) | как у дверей. 31 linked + 3 simple. `WA-010` ≠ `WA-020`; `WA-55Nb` ≠ `WA-55`. Высота 195/200 в Excel → 1950/2000 |
| **RGW** | Душевые кабины.xlsx | 45 (`_отчет`: 24 + 21) | 20.08 контент `force_full` photos=false: create=10, update=35; фото 45 | [Кабины](https://atriumceramic.ru/catalog/santekhnika/dushevye-dveri-ograzhdeniya-boksy/dushevye-kabini/) | цвет профиля + стекло + форма `PROP_206` + условный размер `USLOVNIY_RAZMER` (не ширина). 2 linked: AN-207=27, AN-208=18. `AN-207SBr` в AN-207 |
| **D&K** | `Атриум/Новый импорт/DK-ОСНОВНОЙ.xlsx` (7 листов; колонка «Бренд») | 361 из 491 | 05.08 один бой на весь файл (`--supplier dk --confirm`): create=94, update=169, офферы +321. Цифры боя **на D&K+DQ вместе** | [Смесители](https://atriumceramic.ru/catalog/santekhnika/smesitely/) · душевая программа · унитазы · раковины. Пример: [DA1022081](https://atriumceramic.ru/catalog/santekhnika/smesitely/dlya-rakoviny-chashi/smesitel-vysokiy-dlya-rakoviny-d-k-venice-gondola-da1022081/). На сайте ~211 карточек `/d-k-` | офферы ИБ 64, ось `COLOR_REF` (отделка), группа `article[:7]`. `supplier dk` |
| **DQ** | тот же `DK-ОСНОВНОЙ.xlsx` | 130 из 491 (126 смесители/системы + 4 мойки) | тот же бой 05.08, не отдельный поставщик | смесители, мойки. Пример: [DA1702101](https://atriumceramic.ru/catalog/santekhnika/smesitely/dlya-rakoviny/smesitel-dlya-rakoviny-dq-bonn-da1702101-khrom/). На сайте ~120 карточек `/dq-` | те же офферы / `COLOR_REF` / `article[:7]` |

RGW из объединённой папки: **6 файлов**. D&K и DQ: **1 файл**, два бренда. Следующую категорию RGW не начинать, пока предыдущая не PASS (карточки + фильтр раздела).

### Ещё не выгружали (только RGW, папка `RGW-объединенный импорт`)

| Excel | Строк (`_отчет.txt`) | Куда на сайте (ожидание) | Заметки |
|---|---|---|---|
| **Душевые уголки.xlsx** | 1871 (619 + 1252) | `dushevye-ugolki` | Самый большой файл пачки. Бой не запускали |
| **Шторки в ванную.xlsx** | 159 (137 + 22) | `shtorki-steklyannye` | |
| **Душевые трапы.xlsx** | 145 (112 + trap.csv 24 + сифоны из поддонов 9) | `dushevye-trapy`, решётки `reshetki-dlya-dushevykh-trapov`; сифоны могут уйти в `sifony-dlya-dushevykh-poddonov` | Часть сифонов уже могла попасть вместе с файлом поддонов — перед боем сверка артикулов |
| **Коврики .xlsx** | 41 (39 + 2) | `kovriki-dlya-vannoy-i-tualeta` | В имени файла пробел перед `.xlsx` |
| **Унитазы и биде.xlsx** | 27 (с нуля) | `ynitazy` / `bide` | |
| **Полки.xlsx** | 9 (без добавлений) | `polki` | |

Файлы в папке, которые **не категории**: `_отчет.txt`, `Душевые двери.xlsx.bak`.

---

## 1. Режимы импорта

| Ситуация | `update_mode` | `with_photos` |
|---|---|---|
| Плановое обновление цен/остатков | `prices_only` | `true` только для **новых** |
| Ремонт осей, характеристик, формы | `force_full` | **`false` у существующих** — фото не перезаписывать |
| Первый импорт категории | `prices_only` (новые создаются с контентом) | `true` |

`prices_only` **не чинит** `COLOR_REF2` / размеры / форму у уже существующих карточек.

Точечный ремонт: конверт всего файла → POST **только нужных артикулов**. Полный Excel категории в `inbox/rgw/` не класть.

Excel с URL фото править **openpyxl**, не `pandas.to_excel`.

---

## 2. Деплой перед force_full

Синхронно на прод (web root `/var/www/atriumcerami_usr/data/www/atriumceramic.ru`):

- `local/php_interface/atrium_import/AttributeMapper.php`
- `local/php_interface/atrium_import/attributes.yaml` (= `Атриум/import/attributes.yaml` + site-копия)
- `local/php_interface/atrium/LinkedVariantBuilder.php`

Иначе «Форма» может уйти не в фильтр.

---

## 3. Маппинг колонок RGW → свойства

Фильтр каталога ищет свойство **по NAME «Форма»** = `PROP_206` (ID 939, type S).

| Колонка Excel | Код | Заметки |
|---|---|---|
| Цвет / Цвет поддона | `COLOR_REF2` | HL; **графит → xml `grafit`**, не `graphite` |
| Форма | **`PROP_206`** | не `ATR_FORMA` |
| Условный размер, мм | `USLOVNIY_RAZMER` | |
| Размер поддона, мм | `ATR_RAZMER_PODDONA_MM` | не `RAZMER_PODDONA` |
| Размер экрана, мм | `ATR_RAZMER_EKRANA_MM` | |
| Размер верхней лейки, мм | `ATR_RAZMER_LEYKI_MM` | |
| Гарантия | `PROP_2120` | |
| Материал | `PROP_2083` | никогда не писать в Форму |
| Коллекция / Серия | `PROP_1240` | размер сюда не писать |

Overrides — `attributes.yaml`. Оси виджета — `LinkedVariantBuilder`:

- поддоны/экраны: цвет + размер поддона/экрана (**без** исполнения стекла);
- системы: цвет + размер лейки + форма (`PROP_206` первым в FORM);
- **боковые панели:** цвет профиля (`PROP_1278`) + стекло (`PROP_1393`) + ширина (`PROP_1403`). Диапазон регулировок в карточку писать, второй осью не дублировать.
- **душевые двери:** те же оси, что у панелей, плюс диапазон (`RAZMERY_S_DIAPAZONOM`) **только если он не 1:1 с шириной**. Перед сравнением нормализовать скобки и тире: `(980-1020)` ≡ `980-1020`. Имена «дверь-купе» / «душевая … дверь» — семья двери, не `::other`. `CL-14S` в семье `CL-14`, цвет профиля **Сатин** (не склеивать с Gr/серый).
- **неподвижные перегородки:** те же оси, что у дверей (имя с «перегород» — класс `door`, не панель). `WA-010B` → семья `WA-010`; комплект `WA-020` ≠ `WA-010`. `WA-55Nb` ≠ `WA-55`. Высота `195`/`200` в Excel — это `1950`/`2000`.
- **душевые кабины:** цвет профиля (`PROP_1278`) + стекло (`PROP_1393`) + форма (`PROP_206`) + условный размер (`USLOVNIY_RAZMER`). Не ось «Ширина»: `900x1000` и `900x1200` делят ширину 900. `AN-207B` / `AN-207SBr` → семья `AN-207`; `AN-208` отдельно (раздвижной четверть круга). Алиасы `AN-209`…`AN-213` и белый `411320*` с моделью AN-208 — это AN-207.

Раздел панелей: `dushevye-paneli-r` (`suppliers/rgw/categories.yaml`).
Раздел дверей: `dushevye-dveri-k`.

---

## 4. VARIKS / семьи

Семья = **модель без цветового суффикса** + **класс изделия**.

Поддоны: `ST-W` / `ST-G` → семья `ST`; `TSS-W` / `TSS-B` → `TSS`.  
Системы: `SP-55B` → `SP-55`, но `SP-41::mixer` ≠ `SP-41Gr::set`.  
Двери и боковые панели: `Z-050-2B` / `Z-050-2Gr` → `Z-050-2` **без** класса mixer/set. `Z-050-1` ≠ `Z-050-2`.

Код: `variable_group.py` (`rgw_product_class`, суффиксы W/G/B/Gr/Gb/CP/S).

Не склеивать в VARIKS карточки с одним общим именем без модели RGW (пример: 9 «Душевой поддон керамический» разных размеров — это simples).

Виджет скрывается, если `currentValue === ''` — оси должны быть заполнены на **каждом** оффере семьи.

---

## 5. Нормализация Excel (convert.py)

Сдвиг колонок у керамических поддонов: Материал↔Форма↔Цвет↔Размер. Guard: `_repair_shifted_tray_row`.  
Сдвиг боковых панелей: стекло=цифра, цвет профиля=диапазон. Guard: `_repair_shifted_panel_row`. Excel чинить **openpyxl**, модель из slug URL (`Z-050-1` / `Z-050-3` / `Z-050-5`, не склеивать с `Z-050-2`).

Материал (`керам` / акрил / стеклопласт) в «Форму» не писать.  
Алиасы формы поддона: Квадрат→Квадратная, Прямоугольник→Прямоугольная, Полукруг→**Четверть круга**.  
Системы: округлая/круглая→Округлая.

Цвет суффикса экрана/поддона: W белый, G графит, B чёрный.  
Цвет систем: B чёрный, G золото, S/CP хром, Gr серый, Gb золото браш.

---

## 6. После смены значений фильтра

`PROP_206` type S: умный фильтр берёт facet. После замены «Керамические»→формы:

1. Значения на элементах (CIBlockElement) — сразу.
2. Фасет / кеш компонента — **устаревает**. Пересобрать индекс ИБ 61 + `BXClearCache` / `CIBlock::clearIblockTagCache(61)` / composite. Иначе в фильтре остаётся старый пункт с прежним count.

Проверять HTML раздела (`bx_filter_param_text`), не только свойства карточки.

Не обрывать пересборку индекса (ИБ 61, `PROPERTY_INDEX=Y`): фильтр бренда в разделе идёт через `b_iblock_61_index`. Карточка открывается, а в листинге с «RGW» товара нет.

Если процесс оборвался — **предупредить** и **продолжить с места сбоя**: `Manager::updateElementIndex(61, $id)` только по ID, которых нет в индексе. Без повторного `deleteIndex`. Не считать задачу сданной, пока хвост не добит.

---

## 7. Проверка

Цены сверки с Excel. Карточка: форма/материал/цвет/размер. Фильтр раздела без мусорных значений. VARIKS: цвет+размер переключаются. Лог → `агенты/PARS/_ЛОГИ/`.

---

## 8. Плитка (Арткера и др.): фильтры, которые импортёр не заполняет

Лог: `2026-12-01_atrium_artkera_new.md`. После создания новой плитки — отдельным шагом через бридж:

- **«Коллекции»** = `COLLECTION_HL` (HL 11, `b_hl_collections`), не `PROP_1240`. Запись `UF_NAME` = `Бренд: Коллекция`, `UF_XML_ID` = `translit(коллекция, '-')` + `_` + бренд в нижнем регистре с `_` (`loft_global_tile`, `apricot_artkera_group`), `UF_SORT` 500.
- **«В наличии»** = список `IN_STOCK` (enum XML `Y` = «Да»). Колонка «В наличии» импортёром уходит только в остаток.
- Единица `MEASURE=7` (м²) — импортёр не ставит.
- Затем `Manager::updateElementIndex(61, $id)` по новым ID и сброс кеша.

Импорт одного файла, не трогая старые в `inbox/artkera`: `convert_supplier("artkera", files_dir=<папка только с файлом>)` + `post_batch`/`send_all` из `run_import.py`.

## 9. Сантехника из Excel поставщика (Rush 16.12): ловушки

Образец — `rush/import_rush.py` (этапы dry → content → fix → photos → pages → check → activate), лог `_ЛОГИ/2026-12-16_atrium_rush_new.md`.

- **IN_STOCK слетает в «Нет».** Аспро `CMaxEvents::DoIBlockAfterSave` на каждый `CIBlockElement::Update` при остатке > 0 ставит первое значение списка IN_STOCK (DEF DESC, SORT ASC) — это «Нет». «Да» (440) писать `SetPropertyValuesEx` после последнего Update (включение, фото).
- **convert.py дописывает лишнее** у душевых систем и смесителей: «Цвет» из названия, «Ширина/Длина» из размера лейки (нормализатор RGW). Атрибуты брать только из непустых ячеек файла.
- **Маппер создаёт свойство на любую незнакомую колонку** (`auto_create_unknown`). Перед боем — сухой прогон `AtriumAttributeMapper(61, true, …)` по парам колонка/значение (`rush/mapcheck.py`), незнакомые колонки переименовать в имя существующего свойства. «Цвет (есть множественный выбор)» → «Цвет».
- **Гомоглифы**: латинская C в «Cовременный», кириллица в артикулах — дубли в фильтре и артикул не ищется.
- **Фото myrush.ru по 5–13 МБ PNG** — пережимать на сервере (GD, memory 1024M): больше 1 МБ или 2000 px → JPEG 2000 px на белом. Своим этапом вместо `with_photos`; `ATRIUM_PHOTO_URLS` писать JSON-список URL.
- **Создавать выключенными**: импортёр ставит ACTIVE=Y — в том же запуске после `run()` выключить, включать после проверки.
- **Коллекция = три места**: `PROP_1240` (импортёр), фильтр `COLLECTION_HL` (HL 11 `Бренд: X`, XML `x_бренд`, — руками), страница ИБ 73 (`collection_connect` + `FABRIC` + **`COLLECTIONS_HL`** — по нему страница выбирает товары). Страница показывает только группы `PROP_2033` из списка шаблона — у смесителей «Тип» пуст, страницы пустые, пока не правлен шаблон `main_collection/page_blocks/element_1.php`.
- **Название коллекции — как в файле поставщика, слово в слово** («Симпл (Simple)», «PALM»): латиницу из скобок не вытаскивать, регистр не подгонять под старые значения (решение заказчика 18.12, Rush). Карточка показывает `COLLECTION_HL` без префикса «Бренд: », крошки и «Товары из этой коллекции» — `PROP_1240`.
- **`PROP_1240` общий для всех брендов**: «Borneo», «Simple», «Capri», «VICTORIA» уже стоят у плитки и Roca. Перед новой страницей ИБ 73 или переименованием значения посчитать, у кого ещё оно стоит (`b_iblock_element_property.VALUE_ENUM`): общее не переименовывать — своё значение (XML `x_бренд`) и страницу привязать к нему. После переименования страницы — `ElementValues(73, id)->clearValues()`, иначе title/description остаются со старым именем. Пример: `Атриум/import/rush/fix_collections.py` (recon → dry → apply).

## 10. Перезаливка коллекции у целого листа + новые товары (Avanti/AllerBath 18.12)

Образец — `avanti/import_avanti.py` (dry → content → collections → prices → fix → photos → check → activate), лог `_ЛОГИ/2026-12-18_atrium_avanti_mebel.md`.

- **Коллекцию импортёру не передавать**, если в том же запуске переименовываются старые значения: маппер заведёт «Треа / Trea» раньше, чем 8017 «Trea» станет «Треа / Trea», — дубли. Отдельный этап ставит `PROP_1240` + `COLLECTION_HL` всем товарам листа.
- **Решение по значению списка — автоматически:** переименовать на месте, если им пользуются только товары этого бренда (вне листа — тоже свой бренд) и нет чужих страниц ИБ 73 (`FABRIC` ≠ бренд); иначе найти/создать значение с новым названием. Записи HL переименовывать, если у записи нет чужих брендов.
- **Страницы ИБ 73, заведённые вручную** («Мебель для ванных комнат Avanti Tres»), не переименовывать.
- **Фото из файла со ссылками на opt.atriumceramic.ru устаревают:** 1С опта перезаливает фото, старые пути 404 (и `.webp`, и оригинал). Брать текущие с карточки опта (ИБ 80) по артикулу прямо перед загрузкой — `opt_photos()`.
- **Справочник категорий:** «…///Пеналы, шкафы, стеллажи» = раздел 477 `penaly-i-shkafy` (исправлено в `_categories_santekhnika.yaml`).
- **Поле в фильтр раздела** (`CIBlockSectionPropertyLink::Set`) делает фасетный индекс ИБ 61 невалидным → в конце `Atrium-roznica/tools/facet_reindex.py`. Перед работой проверить `PROPERTY_INDEX` — 18.12 он уже был `I` до нас.
