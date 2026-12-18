# 2026-12-18 — Атриум — Avanti / AllerBath, лист «Мебель, унитазы»

**Источник:** `Avanti-AllerBath.xls` (копия: `Атриум/import/data/inbox/avanti_2026-12-18/`), только лист «Мебель, унитазы», 215 строк. Фильтры — `Avanti-Aller-фильтры.docx`.
**Сайт:** https://atriumceramic.ru · ИБ 61. Опт не трогали.
**Задача:** добавить новые товары (со строки 186), коллекцию и цену перезалить у всего листа.
**Код:** `Атриум/import/avanti/` (`recon.py` → `mapcheck.py` → `import_avanti.py` по этапам). Журнал отката — `Atrium-roznica/data-fixes/2026-12-18_avanti-mebel.json`.

## Решения (заказчик 18.12, «делай как верно»)

- Коллекция — как в файле, слово в слово: «Уно / Uno», «Трес / Tres». Двойной пробел «Пистоя  / Pistoia» сжат.
- Essen и Bonn — одна коллекция с душевыми AllerBath (27.10): записи справочника `essen`/`bonn` переименованы целиком.
- 13 зеркал «Avanti "Эссен Графт"…» (A18877–A18889) — бренд из столбца, AllerBath.
- А18945 (строка 179, кириллическая «А») добавлен как A18945; А19520, А19059 — тоже латиницей.
- A19167 «AllerBath (в работе)», без цены — пропущен. A4279 на сайте — «4279-AVANTI».
- A15368, A15369 — коллекции нет ни в файле, ни на сайте, оставлены пустыми.

## Результат

| | |
|---|---|
| Новых карточек | 32 (ID 84216–84247), включены, проверка 0 проблем |
| Разделы новых | зеркала 11, тумбы с раковиной 10, пеналы 3, зеркальные шкафы 2, напольные унитазы 5, подвесные 1 |
| Цена | изменена у 14 из 182 (ниже) |
| Коллекция | у 212 товаров (182 + 32 − 2 без коллекции) |
| Фото | с карточек опта, 2–11 на товар |
| Остаток / наличие | 500, «В наличии: Да», ед. шт |

Фото из файла почти все 404: 1С опта перезалил их 18.12 в 16:34–16:43. Фото взяты с тех же карточек опта (ИБ 80) по артикулу, в том же запуске, что и загрузка.

### Цены (BASE + MINIMUM/MAXIMUM_PRICE)

A7438 23 744 → 26 151,40 · A7437 35 072 → 35 072,40 · A1115, A1116 15 778,50 → 23 761 · A118 12 742 → 12 742,50 · A117, A116 12 398 → 13 639,50 · A115 15 950 → 15 046,50 · A1119 18 997,50 → 20 898 · A17906 19 871 → 22 078,98 · A1126 17 222 → 23 314,20 · A1128 17 222 → 23 038,40 · A1125 17 222 → 18 943,50 · A1127 17 578 → 23 795,80.

### Коллекции

- **Список PROP_1240 — переименованы на месте** (стоят только у товаров этого бренда; TRES и Quattro — ещё у 14 товаров Avanti вне листа, та же коллекция): TRES, Quattro, Ameli, Barselona, Burgos, Pistoia, Grosseto, Tresa, Trea, Nemi, Aller, Kares, Novo, Albano, Trevi, Tinto, Lagoa.
- **Общие с плиткой/другими брендами или привязаны к чужой странице ИБ 73 — свои новые значения** (старые не тронуты): Уно 11042, Ирида 11043, Лукка 11044, Феррара 11045, Тревизо 11046, Астерия 11047, Смарт 11048, Лайт 11049 (общее для Avanti и AllerBath), Арно 11050, Эсла 11051, Веста 11052, Рива 11053, Кора 11054, Лима 11055, Мира 11056.
- **Новые коллекции:** Эссен 11057, Бонн 11058, Одер 11059, Эльба 11060, Алиро 11061.
- **Справочник HL 11:** 36 записей переименованы в «Бренд: Рус / Lat» (включая `essen` 9098 и `bonn` 9099 — у них был «Essen»/«Bonn» без бренда, теперь «AllerBath: Эссен / Essen», это видно и у 10 душевых); созданы `oder_allerbath`, `elba_allerbath`, `aliro_allerbath`.
- **Страницы ИБ 73** «Мебель для ванных комнат Avanti Tres / Quattro» (39032, 39033) заведены вручную — названия не трогали, привязка к значениям сохранилась.

### Фильтры (по docx)

Пять разделов уже совпадали. Добавлено: «Особенности» в «Пеналы, шкафы, стеллажи» (477), «Безободковый» в «Подвесные унитазы» (334). Фасетный индекс ИБ 61 был невалидным ещё до работ (`PROPERTY_INDEX=I`) — пересобран `tools/facet_reindex.py`.

### Попутно

`suppliers/_categories_santekhnika.yaml`: путь «…///Пеналы, шкафы, стеллажи» вёл в несуществующий `penaly-shkafy-stellazhi`, на сайте это раздел 477 `penaly-i-shkafy`.

## Проверка

- [Зеркало Эссен Графт A18877](https://atriumceramic.ru/catalog/santekhnika/mebel-vannyh-komnat/zerkala-vann/zerkalo-avanti-essen-graft-600kh800-s-beskontaktnym-sensorom-i-kholodnoy-podsvet/) — 14 098 ₽, «Коллекция: Эссен / Essen», 7 фото.
- [Унитаз Алиро A1131](https://atriumceramic.ru/catalog/santekhnika/unitazy-bide-pissuary/ynitazy/napolnye/unitaz-napolnyy-allerbath-aliro-tornado-aliro-tornado-sidene-mikrolift-art-a1131/) — 24 967 ₽, «Алиро / Aliro».
- [Тумба Uno 50](https://atriumceramic.ru/catalog/santekhnika/mebel-vannyh-komnat/tumby-s-rakovinoy/tumba-napolnaya-avanti-uno-50-c-rakovinoy-moduo-50/) — «Уно / Uno».
- [Унитаз Tresa A1115](https://atriumceramic.ru/catalog/santekhnika/unitazy-bide-pissuary/ynitazy/napolnye/unitaz-napolnyy-avanti-tresa-tornado-sidene-mikrolift-art-a1115/) — 23 761 ₽, «Треза / Tresa».
- [Перегородка Essen](https://atriumceramic.ru/catalog/santekhnika/dushevye-dveri-ograzhdeniya-boksy/dushevye-peregorodki-r/dushevaya-peregorodka-allerbath-essen-essen-1200-2000-prozrachnoe-steklo-8mm-pro/) — «Эссен / Essen».
- Фильтр «Коллекции»: в зеркалах «AllerBath: Эссен / Essen», «AllerBath: Одер / Oder», «Avanti: Кватро / Quattro»; в пеналах «AllerBath: Мира / Mira», «Avanti: Уно / Uno». «Особенности» в пеналах и «Безободковый» в подвесных — на месте, счётчики есть.
- Индекс ИБ 61: `PROPERTY_INDEX=Y` (пересборка прервалась на 51% при закрытии сессии, дособрана `--resume`). После сброса кеша (`after_edit.py`) smoke «Раздел плитки» снова OK — его FAIL с 18.12 был из-за невалидного индекса, а не новых плиток. FAIL только «Карточка со скидкой» (с 11.12, скидка у товара кончилась). Журналы: 0 ошибок.

VERDICT: PASS

Не трогали: IN_STOCK «Нет» у 182 старых товаров листа (общий вопрос к заказчику), описания и характеристики старых товаров, названия товаров («Унитаз … Avanti Tresa» при бренде AllerBath).
