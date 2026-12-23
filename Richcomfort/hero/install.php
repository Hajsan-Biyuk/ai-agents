<?php
// Главный экран главной richcomfort.ru: инфоблок «Главный экран (главная страница)», свойства,
// раскладка формы по вкладкам и элемент с текстами из макета (Richcomfort/Главный_экран).
// Запуск: python3 -I Richcomfort/tools/admin_php.py Richcomfort/hero/install.php MODE=dry|run \
//   BG="$(base64 -i Richcomfort/hero/img/hero-bg.webp)" CARD="$(base64 -i Richcomfort/hero/img/hero-card.webp)"
// Повторный запуск безопасен: инфоблок и свойства не дублируются, тексты элемента не перезаписываются.
use Bitrix\Main\Loader;

Loader::includeModule("iblock");
$dry = "{{MODE}}" !== "run";
$HERO = "rc_main_hero";
$TYPE = "aspro_allcorp3_adv"; // «Реклама (aspro.allcorp3)» — там же, где были баннеры главной
$SALE = "/sales/skidka-do-70-na-vystavochnye-obraztsy-nemetskikh-kukhon/";
echo $dry ? "== DRY: только показываю, что будет сделано ==\n" : "== RUN ==\n";

// ---------- 1. инфоблок ----------
$ib = CIBlock::GetList([], ["CODE" => $HERO, "CHECK_PERMISSIONS" => "N"])->Fetch();
if (!$ib) {
    echo "+ инфоблок «Главный экран (главная страница)», права как у «Больших баннеров» (167): " .
        json_encode(CIBlock::GetGroupPermissions(167)) . "\n";
    if ($dry) {
        echo "дальше — свойства, форма и элемент (в dry без инфоблока не проверить)\n";
        return;
    }
    $o = new CIBlock();
    $id = $o->Add([
        "ACTIVE" => "Y",
        "NAME" => "Главный экран (главная страница)",
        "CODE" => $HERO,
        "IBLOCK_TYPE_ID" => $TYPE,
        "SITE_ID" => ["s1"],
        "SORT" => 10,
        "DESCRIPTION" => "Первый экран главной страницы. Показывается первый активный элемент (по сортировке).",
        "DESCRIPTION_TYPE" => "text",
        "GROUP_ID" => CIBlock::GetGroupPermissions(167),
        "INDEX_ELEMENT" => "N",
        "WORKFLOW" => "N",
        "LIST_PAGE_URL" => "",
        "SECTION_PAGE_URL" => "",
        "DETAIL_PAGE_URL" => "",
        "ELEMENTS_NAME" => "Главный экран",
        "ELEMENT_NAME" => "Главный экран",
        "ELEMENT_ADD" => "Добавить главный экран",
        "ELEMENT_EDIT" => "Изменить главный экран",
        "ELEMENT_DELETE" => "Удалить главный экран",
        "FIELDS" => [
            // анонс = простой текст, без визуального редактора
            "PREVIEW_TEXT_TYPE" => ["IS_REQUIRED" => "Y", "DEFAULT_VALUE" => "text"],
            "PREVIEW_TEXT_TYPE_ALLOW_CHANGE" => ["DEFAULT_VALUE" => "N"],
        ],
    ]);
    if (!$id) {
        die("ошибка инфоблока: " . $o->LAST_ERROR . "\n");
    }
    $ib = CIBlock::GetByID($id)->Fetch();
}
$IB = (int) $ib["ID"];
echo "инфоблок ID {$IB}\n";

// ---------- 2. свойства ----------
// [код, название, тип, доп. поля, подсказка]
$P = [
    ["TITLE_ACCENT", "Заголовок: вторая строка (бежевая)", "S", ["COL_COUNT" => 60],
        "Продолжение заголовка бежевым цветом. На компьютере встаёт второй строкой, на телефоне идёт сразу за первой частью. Пусто — заголовок одним цветом."],
    ["BADGE", "Плашка над заголовком", "S", ["COL_COUNT" => 60],
        "Короткая строка в овальной плашке над заголовком. Пусто — плашки нет."],
    ["TICKS", "Пункты с галочками", "S", ["MULTIPLE" => "Y", "MULTIPLE_CNT" => 2, "COL_COUNT" => 60],
        "Каждый пункт — отдельное поле. На компьютере выводятся в две колонки. Лишнее поле оставьте пустым."],
    ["BTN1_TEXT", "Зелёная кнопка: текст", "S", ["COL_COUNT" => 40], "Пусто — кнопки нет."],
    ["BTN1_LINK", "Зелёная кнопка: ссылка", "S", ["COL_COUNT" => 60],
        "#zayavka — прокрутка к форме «Оставьте заявку» внизу главной. Можно ссылку на любую страницу."],
    ["BTN2_TEXT", "Кнопка с рамкой: текст", "S", ["COL_COUNT" => 40], "Пусто — кнопки нет."],
    ["BTN2_LINK", "Кнопка с рамкой: ссылка", "S", ["COL_COUNT" => 60], ""],
    ["CARD_IMAGE", "Фото", "F", ["FILE_TYPE" => "jpg, jpeg, png, webp"],
        "Горизонтальное фото, обрезается до пропорции 16:10."],
    ["CARD_BIG", "Крупная надпись", "S", ["COL_COUNT" => 30], "Например: до −70%"],
    ["CARD_TITLE", "Заголовок", "S", ["COL_COUNT" => 60], ""],
    ["CARD_TEXT", "Мелкий текст под заголовком", "S", ["COL_COUNT" => 60], ""],
    ["CARD_MORE", "Текст ссылки внизу", "S", ["COL_COUNT" => 40], "Стрелка → добавляется сама."],
    ["CARD_LINK", "Куда ведёт карточка", "S", ["COL_COUNT" => 60],
        "Ссылка для всей карточки. Пусто — карточка не показывается."],
    ["KPI", "Цифры", "S", ["MULTIPLE" => "Y", "MULTIPLE_CNT" => 1, "WITH_DESCRIPTION" => "Y", "COL_COUNT" => 30],
        "Левое поле — крупная цифра (например «от 400 000 ₽»), правое (описание) — подпись под ней. Лучше 4 штуки: на телефоне они встают сеткой 2×2."],
    ["KPI_NOTE", "Сноска под цифрами", "S", ["COL_COUNT" => 80], "Мелкий серый текст. Пусто — сноски нет."],
    ["MBAR_ON", "Показывать панель на телефоне", "L", ["LIST_TYPE" => "C", "VALUES" => [["VALUE" => "Да", "XML_ID" => "Y", "DEF" => "N", "SORT" => 10]]],
        "Закреплённая панель из двух кнопок внизу экрана на телефоне (над меню «Главная / Каталог»). Только на главной."],
    ["MBAR_CALL", "Кнопка звонка: текст", "S", ["COL_COUNT" => 30],
        "Номер берётся из настроек сайта — тот же, что в шапке."],
    ["MBAR_TEXT", "Зелёная кнопка: текст", "S", ["COL_COUNT" => 30], ""],
    ["MBAR_LINK", "Зелёная кнопка: ссылка", "S", ["COL_COUNT" => 60], ""],
];
$pid = [];
$sort = 100;
foreach ($P as [$code, $name, $type, $extra, $hint]) {
    $sort += 10;
    $have = CIBlockProperty::GetList([], ["IBLOCK_ID" => $IB, "CODE" => $code, "CHECK_PERMISSIONS" => "N"])->Fetch();
    if ($have) {
        $pid[$code] = (int) $have["ID"];
        if ($have["NAME"] !== $name || (string) $have["HINT"] !== $hint) {
            echo "~ свойство {$code}: название/подсказка\n";
            if (!$dry) {
                (new CIBlockProperty())->Update($have["ID"], ["NAME" => $name, "HINT" => $hint]);
            }
        }
        continue;
    }
    echo "+ свойство {$code} «{$name}»\n";
    if ($dry) {
        $pid[$code] = 0;
        continue;
    }
    $o = new CIBlockProperty();
    $id = $o->Add(array_merge([
        "IBLOCK_ID" => $IB,
        "ACTIVE" => "Y",
        "CODE" => $code,
        "NAME" => $name,
        "PROPERTY_TYPE" => $type,
        "SORT" => $sort,
        "HINT" => $hint,
        "MULTIPLE" => "N",
    ], $extra));
    if (!$id) {
        die("ошибка свойства {$code}: " . $o->LAST_ERROR . "\n");
    }
    $pid[$code] = (int) $id;
}

// ---------- 3. форма редактирования: вкладки по частям экрана ----------
$f = fn($code, $label) => ["PROPERTY_" . $pid[$code], $label];
$tabs = [
    [
        ["edit1", "Заголовок и текст"],
        ["ACTIVE", "Показывать на сайте"],
        ["NAME", "*Заголовок: первая строка (белая)"],
        $f("TITLE_ACCENT", "Заголовок: вторая строка (бежевая)"),
        $f("BADGE", "Плашка над заголовком"),
        ["PREVIEW_TEXT", "Текст под заголовком"],
        $f("TICKS", "Пункты с галочками"),
        ["cedit1_csection1", "Кнопки"],
        $f("BTN1_TEXT", "Зелёная кнопка: текст"),
        $f("BTN1_LINK", "Зелёная кнопка: ссылка"),
        $f("BTN2_TEXT", "Кнопка с рамкой: текст"),
        $f("BTN2_LINK", "Кнопка с рамкой: ссылка"),
        ["cedit1_csection2", "Фон"],
        ["DETAIL_PICTURE", "Фото фона (затемняется автоматически)"],
    ],
    [
        ["cedit2", "Карточка справа"],
        $f("CARD_IMAGE", "Фото"),
        $f("CARD_BIG", "Крупная надпись"),
        $f("CARD_TITLE", "Заголовок"),
        $f("CARD_TEXT", "Мелкий текст под заголовком"),
        $f("CARD_MORE", "Текст ссылки внизу"),
        $f("CARD_LINK", "Куда ведёт карточка"),
    ],
    [
        ["cedit3", "Цифры внизу"],
        $f("KPI", "Цифры (слева — цифра, справа — подпись)"),
        $f("KPI_NOTE", "Сноска под цифрами"),
    ],
    [
        ["cedit4", "Панель на телефоне"],
        $f("MBAR_ON", "Показывать панель на телефоне"),
        $f("MBAR_CALL", "Кнопка звонка: текст"),
        $f("MBAR_TEXT", "Зелёная кнопка: текст"),
        $f("MBAR_LINK", "Зелёная кнопка: ссылка"),
    ],
    [
        ["cedit5", "Служебное"],
        ["SORT", "Сортировка (показывается активный элемент с меньшим числом)"],
        ["ACTIVE_FROM", "Показывать с"],
        ["ACTIVE_TO", "Показывать по"],
    ],
];
// формат CAdminForm: поле «id--#--подпись», поля через «--,--», вкладки через «--;--»
$form = implode("--;--", array_map(
    fn($t) => implode("--,--", array_map(fn($x) => $x[0] . "--#--" . $x[1], $t)),
    $tabs,
)) . "--;--";
$cur = CUserOptions::GetOption("form", "form_element_{$IB}", false, 0);
if (($cur["tabs"] ?? "") !== $form) {
    echo "+ раскладка формы для всех пользователей (5 вкладок)\n";
    if (!$dry) {
        CUserOptions::SetOption("form", "form_element_{$IB}", ["tabs" => $form], true);
    }
}

// ---------- 4. элемент с текстами из макета (только если его ещё нет) ----------
$el = CIBlockElement::GetList([], ["IBLOCK_ID" => $IB, "CODE" => "main"], false, ["nTopCount" => 1], ["ID"])->Fetch();
if ($el) {
    echo "элемент уже есть (ID {$el["ID"]}) — тексты не трогаю\n";
} else {
    echo "+ элемент «Главный экран» с текстами и фото из макета\n";
    if (!$dry) {
        $tmp = [];
        $file = function ($name, $b64) use (&$tmp) {
            $data = base64_decode($b64, true);
            if ($data === false || strlen($data) < 1000) {
                die("нет картинки {$name}\n");
            }
            $path = CTempFile::GetFileName($name);
            CheckDirPath($path);
            file_put_contents($path, $data);
            $tmp[] = $path;
            return CFile::MakeFileArray($path);
        };
        $yes = CIBlockPropertyEnum::GetList([], ["PROPERTY_ID" => $pid["MBAR_ON"], "XML_ID" => "Y"])->Fetch();
        $o = new CIBlockElement();
        $id = $o->Add([
            "IBLOCK_ID" => $IB,
            "ACTIVE" => "Y",
            "SORT" => 100,
            "NAME" => "Кухни в Краснодаре —",
            "CODE" => "main",
            "PREVIEW_TEXT" => "Немецкие кухни Häcker и белорусские «ГеосИдеал» по вашим размерам. Выставочные образцы — со скидкой до 70% и отгрузкой со следующего дня.",
            "PREVIEW_TEXT_TYPE" => "text",
            "DETAIL_PICTURE" => $file("hero-bg.webp", "{{BG}}"),
            "PROPERTY_VALUES" => [
                "TITLE_ACCENT" => "на заказ и в наличии",
                "BADGE" => "Официальный дилер Häcker и «ГеосИдеал» в Краснодаре",
                "TICKS" => [
                    "Кухни на заказ по индивидуальным размерам",
                    "Дизайн-проект кухни в подарок",
                    "Готовые кухни в наличии — забираете со следующего дня",
                    "Все образцы стоят собранными — смотрите вживую в салоне",
                ],
                "BTN1_TEXT" => "Рассчитать кухню по размерам",
                "BTN1_LINK" => "#zayavka",
                "BTN2_TEXT" => "Образцы со скидкой",
                "BTN2_LINK" => $SALE,
                "CARD_IMAGE" => $file("hero-card.webp", "{{CARD}}"),
                "CARD_BIG" => "до −70%",
                "CARD_TITLE" => "Распродажа выставочных кухонь Häcker",
                // в макете «9 образцов от 678 000 ₽» — это с проданной №1; по ТЗ посадки в продаже 7, самая дешёвая №4
                "CARD_TEXT" => "7 образцов от 780 990 ₽ · каждый в одном экземпляре",
                "CARD_MORE" => "Смотреть образцы",
                "CARD_LINK" => $SALE,
                "KPI" => [
                    ["VALUE" => "от 400 000 ₽", "DESCRIPTION" => "кухня на заказ"],
                    ["VALUE" => "0 ₽", "DESCRIPTION" => "дизайн-проект"],
                    ["VALUE" => "до −30%*", "DESCRIPTION" => "на технику к кухне"],
                    ["VALUE" => "с 1898", "DESCRIPTION" => "фабрика Häcker"],
                ],
                "KPI_NOTE" => "* Размер скидки рассчитывается индивидуально и зависит от выбранных позиций.",
                "MBAR_ON" => $yes ? $yes["ID"] : false,
                "MBAR_CALL" => "Позвонить",
                "MBAR_TEXT" => "Образцы −70%",
                "MBAR_LINK" => $SALE,
            ],
        ]);
        foreach ($tmp as $t) {
            @unlink($t);
        }
        if (!$id) {
            die("ошибка элемента: " . $o->LAST_ERROR . "\n");
        }
        $el = ["ID" => $id];
    }
}
if (!$dry) {
    \Bitrix\Main\Composite\Page::getInstance()->deleteAll();
}
echo "админка: /bitrix/admin/iblock_element_edit.php?IBLOCK_ID={$IB}&type={$TYPE}&ID=" . ($el["ID"] ?? 0) . "&lang=ru\n";
echo "готово\n";
