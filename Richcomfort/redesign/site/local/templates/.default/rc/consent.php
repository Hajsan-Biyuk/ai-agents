<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Sheer: согласие на cookie (152-ФЗ ст. 6, 9). Счётчики до «Принять» не выполняются: их <script>
// на выходе страницы становится type="text/plain", включает rc/js/consent.js. Код счётчиков
// остаётся где был — модули «Яндекс.Метрика» и «VK Реклама: пиксель» (настройки в админке).
// Текст плашки — /include/rc_cookie_text.php. Подключается из /local/php_interface/s1/init.php — для всех
// ответов, в т.ч. AJAX Аспро (окна форм приходят со скриптами счётчиков). Откат — удалить тот файл.

if (!function_exists("rc_consent_buffer")) {
    // скрипт счётчика: грузит или вызывает сервисы аналитики; «Поделиться» Яндекса сам грузит Метрику
    function rc_consent_is_counter($html)
    {
        return (bool) preg_match(
            '~mc\.yandex\.ru/(metrika|watch)|top-fwz1\.mail\.ru|googletagmanager\.com|google-analytics\.com|\bgtag\(|yastatic\.net/share2~i',
            $html,
        );
    }

    function rc_consent_html()
    {
        $dir = "/local/templates/.default/rc";
        $v = function ($f) use ($dir) {
            return (int) @filemtime($_SERVER["DOCUMENT_ROOT"] . $dir . $f);
        };
        ob_start();
        @include $_SERVER["DOCUMENT_ROOT"] . "/include/rc_cookie_text.php";
        $text = trim(ob_get_clean());
        return '<link rel="stylesheet" href="' . $dir . "/css/consent.css?v=" . $v("/css/consent.css") . '">' .
            '<div class="rc-consent" id="rc-consent" role="dialog" aria-label="Файлы cookie" hidden>' .
            '<div class="rc-consent__text">' . $text . "</div>" .
            '<div class="rc-consent__btns">' .
            '<button type="button" class="rc-consent__btn rc-consent__btn--ok" data-rc-consent-set="all">Принять</button>' .
            '<button type="button" class="rc-consent__btn" data-rc-consent-set="none">Отклонить</button>' .
            "</div></div>" .
            '<script src="' . $dir . "/js/consent.js?v=" . $v("/js/consent.js") . '" defer data-skip-moving="true"></script>';
    }

    function rc_consent_buffer(&$content)
    {
        // и страницы, и HTML из AJAX (окна форм Аспро) — плашка только там, где есть </body>
        if (defined("ADMIN_SECTION") || (stripos($content, "<script") === false && stripos($content, "<noscript") === false)) {
            return;
        }
        $new = preg_replace_callback(
            "~<script\b([^>]*)>(.*?)</script>~is",
            function ($m) {
                if (preg_match('~\btype\s*=\s*["\']?text/plain~i', $m[1]) || !rc_consent_is_counter($m[0])) {
                    return $m[0];
                }
                $attrs = preg_replace('~\stype\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', "", $m[1]);
                return '<script type="text/plain" data-rc-consent' . $attrs . ">" . $m[2] . "</script>";
            },
            $content,
        );
        // пиксели в <noscript>: без JS согласие не спросить — убираем
        $new = $new === null ? null : preg_replace(
            "~<noscript>(?:(?!</noscript>).)*?(?:top-fwz1\.mail\.ru|mc\.yandex\.ru/watch)(?:(?!</noscript>).)*</noscript>~is",
            "",
            $new,
        );
        if ($new === null) {
            return; // ошибка PCRE — страницу не трогаем
        }
        $end = strripos($new, "</body>");
        $content = $end === false ? $new : substr_replace($new, rc_consent_html(), $end, 0);
    }

    AddEventHandler("main", "OnEndBufferContent", "rc_consent_buffer");
}
