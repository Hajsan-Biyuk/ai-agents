<?php
/**
 * Запись статей блога (/blog/, инфоблок 55) для goroddverei34.ru. Эталон — krasnikovwine kw-news-rest.php.
 * POST JSON, методы add / update / get. Ключ — X-Gd-News-Token, Bearer или поле token.
 * Работает от тех. пользователя gd_news_api (группа gd_news_api: W только на инфоблок 55).
 */
define("NO_KEEP_STATISTIC", true);
define("STOP_STATISTICS", true);
define("DisableEventsCheck", true);

require $_SERVER["DOCUMENT_ROOT"] .
    "/bitrix/modules/main/include/prolog_before.php";

header("Content-Type: application/json; charset=utf-8");
header("X-Robots-Tag: noindex");

final class GdNewsRest
{
    private const IBLOCK_ID = 55;
    private const USER_ID = 190; // gd_news_api
    // sha256 ключа: сам ключ в коде не хранится
    private const TOKEN_SHA256 = "6210446178eaafac086fdfe42eb72b415a0bc2ccf4806444712b1070237f5437";
    private const SITE = "https://goroddverei34.ru";

    public static function handle(): void
    {
        if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
            self::fail("Нужен POST", "METHOD_NOT_ALLOWED", 405);
        }
        $params = self::params();
        self::authorize($params);
        $action = strtolower(trim((string) ($params["action"] ?? "")));

        if (CIBlock::GetPermission(self::IBLOCK_ID) !== "W") {
            self::fail("Нет права на статьи", "FORBIDDEN", 403);
        }
        $res = CIBlock::GetList([], ["CHECK_PERMISSIONS" => "N"]);
        while ($iblock = $res->Fetch()) {
            if (
                (int) $iblock["ID"] !== self::IBLOCK_ID &&
                CIBlock::GetPermission((int) $iblock["ID"]) >= "U"
            ) {
                self::fail(
                    "Учётная запись не ограничена статьями",
                    "FORBIDDEN",
                    403,
                );
            }
        }

        if ($action === "add") {
            self::ok(self::add($params));
        }
        if ($action === "update") {
            self::ok(self::update($params));
        }
        if ($action === "get") {
            self::ok(self::present(self::resolveId($params)));
        }
        self::fail("Метод не найден", "METHOD_NOT_FOUND", 404);
    }

    private static function add(array $params): array
    {
        $name = trim((string) self::first($params, ["name", "NAME"]));
        if ($name === "" || mb_strlen($name) > 255) {
            self::fail("Нужно название до 255 символов", "BAD_FIELD");
        }
        $code = self::codeFrom($params, $name);
        if (self::codeExists($code, 0)) {
            self::fail("Такой символьный код уже есть", "CODE_EXISTS");
        }
        $active = self::has($params, ["active", "ACTIVE"])
            ? self::yn(self::first($params, ["active", "ACTIVE"]))
            : "N";
        $fields = [
            "IBLOCK_ID" => self::IBLOCK_ID,
            "NAME" => $name,
            "CODE" => $code,
            "ACTIVE" => $active,
            // дата для сортировки и отложенной публикации (CHECK_DATES в /blog/)
            "ACTIVE_FROM" => ConvertTimeStamp(time(), "FULL"),
            "PREVIEW_TEXT_TYPE" => "html",
            "DETAIL_TEXT_TYPE" => "html",
        ];
        self::applyTexts($fields, $params);
        $date = self::dateFrom($params);
        if ($date !== null && $date !== "") {
            $fields["ACTIVE_FROM"] = $date;
        }
        $sections = self::sectionsFrom($params);
        if ($sections === null) {
            // адрес статьи /blog/<рубрика>/<код>/: без рубрики страница не откроется
            self::fail("Нужна рубрика (section)", "BAD_SECTION");
        }
        self::applySections($fields, $sections);
        $tags = self::tagsFrom($params);
        if ($tags !== null) {
            $fields["TAGS"] = $tags;
        }

        $tmp = [];
        try {
            self::applyPictures($fields, $params, $tmp);
            $element = new CIBlockElement();
            // true = как в админке: анонс из детальной и ужатие по настройкам ИБ 55
            $id = (int) $element->Add($fields, false, true, true);
            if ($id <= 0) {
                self::fail(
                    "Статья не создана: " .
                        trim(strip_tags((string) $element->LAST_ERROR)),
                    "SAVE_FAILED",
                );
            }
            $meta = self::metaFrom($params);
            if ($meta) {
                self::saveMeta($id, $meta);
            }
            self::clearCache();
            return self::present($id, $meta);
        } finally {
            self::cleanup($tmp);
        }
    }

    private static function update(array $params): array
    {
        $id = self::resolveId($params);
        $fields = [];
        if (self::has($params, ["name", "NAME"])) {
            $name = trim((string) self::first($params, ["name", "NAME"]));
            if ($name === "" || mb_strlen($name) > 255) {
                self::fail("Нужно название до 255 символов", "BAD_FIELD");
            }
            $fields["NAME"] = $name;
        }
        if (self::has($params, ["code", "CODE"])) {
            $code = self::codeFrom($params, "");
            if (self::codeExists($code, $id)) {
                self::fail("Такой символьный код уже есть", "CODE_EXISTS");
            }
            $fields["CODE"] = $code;
        }
        if (self::has($params, ["active", "ACTIVE"])) {
            $fields["ACTIVE"] = self::yn(
                self::first($params, ["active", "ACTIVE"]),
            );
        }
        $date = self::dateFrom($params);
        if ($date !== null) {
            $fields["ACTIVE_FROM"] = $date;
        }
        $sections = self::sectionsFrom($params);
        if ($sections !== null) {
            self::applySections($fields, $sections);
        }
        $tags = self::tagsFrom($params);
        if ($tags !== null) {
            $fields["TAGS"] = $tags;
        }
        self::applyTexts($fields, $params);

        $tmp = [];
        try {
            self::applyPictures($fields, $params, $tmp);
            if ($fields) {
                $element = new CIBlockElement();
                if (!$element->Update($id, $fields, false, true, true)) {
                    self::fail(
                        "Статья не обновлена: " .
                            trim(strip_tags((string) $element->LAST_ERROR)),
                        "SAVE_FAILED",
                    );
                }
            }
            $meta = self::metaFrom($params);
            if ($meta) {
                self::saveMeta($id, $meta);
            }
            self::clearCache();
            return self::present($id, $meta);
        } finally {
            self::cleanup($tmp);
        }
    }

    private static function applyTexts(array &$fields, array $params): void
    {
        if (self::has($params, ["preview_text", "PREVIEW_TEXT"])) {
            $fields["PREVIEW_TEXT"] = (string) self::first($params, [
                "preview_text",
                "PREVIEW_TEXT",
            ]);
            $fields["PREVIEW_TEXT_TYPE"] = "html";
        }
        if (self::has($params, ["detail_text", "DETAIL_TEXT", "text"])) {
            $fields["DETAIL_TEXT"] = (string) self::first($params, [
                "detail_text",
                "DETAIL_TEXT",
                "text",
            ]);
            $fields["DETAIL_TEXT_TYPE"] = "html";
        }
    }

    private static function applyPictures(
        array &$fields,
        array $params,
        array &$tmp,
    ): void {
        foreach (
            [
                "PREVIEW_PICTURE" => [
                    "preview_picture",
                    "preview_picture_url",
                    "PREVIEW_PICTURE",
                ],
                "DETAIL_PICTURE" => [
                    "detail_picture",
                    "detail_picture_url",
                    "DETAIL_PICTURE",
                ],
            ]
            as $field => $keys
        ) {
            if (!self::has($params, $keys)) {
                continue;
            }
            $url = self::fileUrl(self::first($params, $keys));
            if ($url === "") {
                continue;
            }
            $fields[$field] = self::fetchImage($url, $tmp);
        }
    }

    private static function applySections(array &$fields, array $sections): void
    {
        // блог читает рубрики по привязке к разделам, а Update меняет её только через IBLOCK_SECTION
        $fields["IBLOCK_SECTION"] = $sections;
        $fields["IBLOCK_SECTION_ID"] = $sections[0];
    }

    /** null — поле не передано, иначе ID разделов инфоблока 55; первый — основной, по нему адрес статьи */
    private static function sectionsFrom(array $params): ?array
    {
        $keys = [
            "sections",
            "section",
            "section_code",
            "section_id",
            "IBLOCK_SECTION_ID",
        ];
        if (!self::has($params, $keys)) {
            return null;
        }
        $value = self::first($params, $keys);
        $ids = [];
        foreach (is_array($value) ? $value : [$value] as $item) {
            if (!is_scalar($item) || trim((string) $item) === "") {
                self::fail("Рубрика: код или ID", "BAD_SECTION");
            }
            $item = trim((string) $item);
            // выключенные рубрики не принимаем: статья в них даст 404
            $filter = ["IBLOCK_ID" => self::IBLOCK_ID, "ACTIVE" => "Y"];
            if (ctype_digit($item)) {
                $filter["ID"] = (int) $item;
            } else {
                $filter["=CODE"] = $item;
            }
            $row = CIBlockSection::GetList([], $filter, false, ["ID"])->Fetch();
            if (!$row) {
                self::fail("Рубрика не найдена: " . $item, "BAD_SECTION");
            }
            $ids[] = (int) $row["ID"];
        }
        $ids = array_values(array_unique($ids));
        if (!$ids) {
            self::fail("Нужна хотя бы одна рубрика", "BAD_SECTION");
        }
        return $ids;
    }

    /** null — поле не передано; строка «тег1, тег2» или массив */
    private static function tagsFrom(array $params): ?string
    {
        if (!self::has($params, ["tags", "TAGS"])) {
            return null;
        }
        $value = self::first($params, ["tags", "TAGS"]);
        if (is_array($value)) {
            foreach ($value as $tag) {
                if (!is_scalar($tag)) {
                    self::fail("Теги: строка или список строк", "BAD_FIELD");
                }
            }
            $value = implode(",", $value);
        } elseif ($value !== null && !is_scalar($value)) {
            self::fail("Теги: строка или список строк", "BAD_FIELD");
        }
        $tags = array_filter(
            array_map("trim", explode(",", (string) $value)),
            "strlen",
        );
        $tags = implode(", ", array_unique($tags));
        if (mb_strlen($tags) > 255) {
            self::fail("Теги до 255 символов", "BAD_FIELD");
        }
        return $tags;
    }

    private static function fileUrl($value): string
    {
        if ($value === null || $value === "") {
            return "";
        }
        if (is_array($value)) {
            $value =
                $value["url"] ??
                ($value["src"] ?? ($value["SRC"] ?? ($value["href"] ?? "")));
        }
        if (!is_string($value)) {
            self::fail("Ссылка на файл должна быть строкой", "BAD_FIELD");
        }
        return trim($value);
    }

    private static function metaFrom(array $params): array
    {
        $meta = [];
        $map = [
            "ELEMENT_META_TITLE" => ["meta_title", "ELEMENT_META_TITLE"],
            "ELEMENT_META_DESCRIPTION" => [
                "meta_description",
                "ELEMENT_META_DESCRIPTION",
            ],
            "ELEMENT_PAGE_TITLE" => ["page_title", "ELEMENT_PAGE_TITLE"],
        ];
        foreach ($map as $key => $names) {
            if (!self::has($params, $names)) {
                continue;
            }
            $value = trim((string) self::first($params, $names));
            $limit = $key === "ELEMENT_META_DESCRIPTION" ? 1000 : 255;
            if (mb_strlen($value) > $limit) {
                self::fail("Слишком длинное SEO-поле", "BAD_FIELD");
            }
            $meta[$key] = $value;
        }
        return $meta;
    }

    private static function saveMeta(int $id, array $meta): void
    {
        $templates = new \Bitrix\Iblock\InheritedProperty\ElementTemplates(
            self::IBLOCK_ID,
            $id,
        );
        $own = [];
        foreach ($templates->findTemplates() as $code => $row) {
            if (($row["INHERITED"] ?? "Y") === "N") {
                $own[$code] = (string) ($row["TEMPLATE"] ?? "");
            }
        }
        $templates->set(array_merge($own, $meta));
    }

    private static function present(int $id, array $metaOverlay = []): array
    {
        $row = CIBlockElement::GetList(
            [],
            ["ID" => $id, "IBLOCK_ID" => self::IBLOCK_ID],
            false,
            false,
            [
                "ID",
                "NAME",
                "CODE",
                "ACTIVE",
                "ACTIVE_FROM",
                "IBLOCK_SECTION_ID",
                "TAGS",
                "PREVIEW_TEXT",
                "DETAIL_TEXT",
                "PREVIEW_PICTURE",
                "DETAIL_PICTURE",
            ],
        )->Fetch();
        if (!$row) {
            self::fail("Статья не найдена", "NOT_FOUND", 404);
        }
        $templates = new \Bitrix\Iblock\InheritedProperty\ElementTemplates(
            self::IBLOCK_ID,
            $id,
        );
        $meta = [
            "ELEMENT_META_TITLE" => "",
            "ELEMENT_META_DESCRIPTION" => "",
            "ELEMENT_PAGE_TITLE" => "",
        ];
        foreach ($templates->findTemplates() as $code => $templateRow) {
            if (
                ($templateRow["INHERITED"] ?? "Y") === "N" &&
                array_key_exists($code, $meta)
            ) {
                $meta[$code] = (string) ($templateRow["TEMPLATE"] ?? "");
            }
        }
        foreach ($metaOverlay as $code => $value) {
            if (array_key_exists($code, $meta)) {
                $meta[$code] = (string) $value;
            }
        }
        // основная рубрика первой: по ней адрес статьи
        $mainId = (int) $row["IBLOCK_SECTION_ID"];
        $sections = [];
        $groups = CIBlockElement::GetElementGroups($id, true, ["ID", "CODE"]);
        while ($group = $groups->Fetch()) {
            if ((int) $group["ID"] === $mainId) {
                array_unshift($sections, (string) $group["CODE"]);
            } else {
                $sections[] = (string) $group["CODE"];
            }
        }
        $path = [];
        if ($mainId > 0) {
            $chain = CIBlockSection::GetNavChain(self::IBLOCK_ID, $mainId, [
                "CODE",
            ]);
            while ($link = $chain->Fetch()) {
                $path[] = rawurlencode((string) $link["CODE"]);
            }
        }

        $code = (string) $row["CODE"];
        return [
            "id" => (int) $row["ID"],
            "name" => (string) $row["NAME"],
            "code" => $code,
            "active" => (string) $row["ACTIVE"],
            "date_active_from" => (string) $row["ACTIVE_FROM"],
            "sections" => $sections,
            "tags" => (string) $row["TAGS"],
            "preview_text" => (string) $row["PREVIEW_TEXT"],
            "detail_text" => (string) $row["DETAIL_TEXT"],
            "preview_picture" => self::fileLink((int) $row["PREVIEW_PICTURE"]),
            "detail_picture" => self::fileLink((int) $row["DETAIL_PICTURE"]),
            "meta_title" => $meta["ELEMENT_META_TITLE"],
            "meta_description" => $meta["ELEMENT_META_DESCRIPTION"],
            "page_title" => $meta["ELEMENT_PAGE_TITLE"],
            "url" =>
                $code !== "" && $path
                    ? self::SITE .
                        "/blog/" .
                        implode("/", $path) .
                        "/" .
                        rawurlencode($code) .
                        "/"
                    : "",
        ];
    }

    private static function fileLink(int $fileId): string
    {
        $path = $fileId > 0 ? (string) CFile::GetPath($fileId) : "";
        if ($path === "" || preg_match("#^https?://#i", $path)) {
            return $path;
        }
        return self::SITE . (strpos($path, "/") === 0 ? $path : "/" . $path);
    }

    private static function resolveId(array $params): int
    {
        $id = (int) self::first($params, ["id", "ID"]);
        $code = trim((string) self::first($params, ["code", "CODE"]));
        $filter = ["IBLOCK_ID" => self::IBLOCK_ID];
        if ($id > 0) {
            $filter["ID"] = $id;
        } elseif ($code !== "") {
            $filter["=CODE"] = $code;
        } else {
            self::fail("Нужен id или символьный код", "BAD_FIELD");
        }
        $row = CIBlockElement::GetList([], $filter, false, false, [
            "ID",
        ])->Fetch();
        if (!$row) {
            self::fail("Статья не найдена", "NOT_FOUND", 404);
        }
        return (int) $row["ID"];
    }

    private static function codeFrom(array $params, string $name): string
    {
        $code = trim((string) self::first($params, ["code", "CODE"]));
        if ($code === "") {
            // как в настройках инфоблока 55: нижний регистр, «-» вместо пробелов
            $code = (string) CUtil::translit($name, "ru", [
                "max_len" => 100,
                "change_case" => "L",
                "replace_space" => "-",
                "replace_other" => "-",
                "delete_repeat_replace" => true,
            ]);
        }
        $code = trim($code, "-_");
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,119}$/', $code)) {
            self::fail(
                "Символьный код: латиница в нижнем регистре, цифры, «-» и «_»",
                "BAD_FIELD",
            );
        }
        return $code;
    }

    private static function codeExists(string $code, int $exceptId): bool
    {
        $row = CIBlockElement::GetList(
            [],
            ["IBLOCK_ID" => self::IBLOCK_ID, "=CODE" => $code],
            false,
            false,
            ["ID"],
        )->Fetch();
        return $row && (int) $row["ID"] !== $exceptId;
    }

    private static function dateFrom(array $params): ?string
    {
        if (
            !self::has($params, [
                "date_active_from",
                "active_from",
                "DATE_ACTIVE_FROM",
                "ACTIVE_FROM",
            ])
        ) {
            return null;
        }
        $value = trim(
            (string) self::first($params, [
                "date_active_from",
                "active_from",
                "DATE_ACTIVE_FROM",
                "ACTIVE_FROM",
            ]),
        );
        if ($value === "") {
            return "";
        }
        foreach (
            [
                "d.m.Y H:i:s",
                "d.m.Y H:i",
                "d.m.Y",
                "Y-m-d H:i:s",
                "Y-m-d H:i",
                "Y-m-d\TH:i:s",
                "Y-m-d",
            ]
            as $format
        ) {
            $date = DateTime::createFromFormat("!" . $format, $value);
            $errors = DateTime::getLastErrors();
            if (
                $date instanceof DateTime &&
                ($errors["warning_count"] ?? 0) === 0 &&
                ($errors["error_count"] ?? 0) === 0
            ) {
                return $date->format("d.m.Y H:i:s");
            }
        }
        self::fail("Дата начала активности не разобрана", "BAD_FIELD");
    }

    private static function yn($value): string
    {
        if (
            $value === true ||
            $value === 1 ||
            $value === "1" ||
            strtoupper((string) $value) === "Y"
        ) {
            return "Y";
        }
        if (
            $value === false ||
            $value === 0 ||
            $value === "0" ||
            strtoupper((string) $value) === "N"
        ) {
            return "N";
        }
        self::fail("Активность: Y или N", "BAD_FIELD");
    }

    private static function fetchImage(string $url, array &$tmp): array
    {
        $binary = "";
        $current = $url;
        for ($hop = 0; $hop < 4; $hop++) {
            $resolve = self::assertPublicUrl($current);
            $ch = curl_init($current);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_USERAGENT => "GdNewsRest/1.0",
                // подключаемся к уже проверенному IP: защита от подмены DNS между проверкой и запросом
                CURLOPT_RESOLVE => [$resolve],
                CURLOPT_MAXFILESIZE => 8 * 1024 * 1024,
            ]);
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            curl_close($ch);
            $raw = is_string($raw) ? $raw : "";
            $headers = substr($raw, 0, $headerSize);
            $body = substr($raw, $headerSize);
            if (in_array($code, [301, 302, 303, 307, 308], true)) {
                if (!preg_match("/^Location:\s*(\S+)/mi", $headers, $match)) {
                    self::fail("Картинка не скачалась", "BAD_IMAGE");
                }
                $location = trim($match[1]);
                if (stripos($location, "http") !== 0) {
                    $parts = parse_url($current);
                    $location =
                        "https://" .
                        ($parts["host"] ?? "") .
                        (strpos($location, "/") === 0
                            ? $location
                            : "/" . $location);
                }
                $current = $location;
                continue;
            }
            if ($code !== 200) {
                self::fail("Картинка не скачалась", "BAD_IMAGE");
            }
            $binary = $body;
            break;
        }
        if (
            $binary === "" ||
            strlen($binary) < 8 ||
            strlen($binary) > 8 * 1024 * 1024
        ) {
            self::fail("Размер картинки должен быть до 8 МБ", "BAD_IMAGE");
        }
        $ext = self::imageExt($binary);
        if ($ext === "") {
            self::fail("Нужен файл jpeg, png, gif или webp", "BAD_IMAGE");
        }
        $path = tempnam(sys_get_temp_dir(), "gdnews");
        if ($path === false) {
            self::fail("Не удалось сохранить картинку", "BAD_IMAGE");
        }
        $tmp[] = $path;
        $named = $path . "." . $ext;
        if (
            !rename($path, $named) ||
            file_put_contents($named, $binary) === false
        ) {
            self::fail("Не удалось сохранить картинку", "BAD_IMAGE");
        }
        $tmp[] = $named;
        $file = CFile::MakeFileArray($named);
        if (!is_array($file)) {
            self::fail("Не удалось прочитать картинку", "BAD_IMAGE");
        }
        $file["name"] = "blog-" . bin2hex(random_bytes(8)) . "." . $ext;
        return $file;
    }

    private static function imageExt(string $binary): string
    {
        if (strncmp($binary, "\xFF\xD8\xFF", 3) === 0) {
            return "jpg";
        }
        if (strncmp($binary, "\x89PNG\r\n\x1a\n", 8) === 0) {
            return "png";
        }
        if (
            strncmp($binary, "GIF87a", 6) === 0 ||
            strncmp($binary, "GIF89a", 6) === 0
        ) {
            return "gif";
        }
        if (
            strlen($binary) > 12 &&
            substr($binary, 0, 4) === "RIFF" &&
            substr($binary, 8, 4) === "WEBP"
        ) {
            return "webp";
        }
        return "";
    }

    /** Возвращает строку для CURLOPT_RESOLVE: host:port:ip */
    private static function assertPublicUrl(string $url): string
    {
        if (!preg_match("#^https://#i", $url) || strlen($url) > 2000) {
            self::fail("Картинка принимается только по https", "BAD_IMAGE_URL");
        }
        $host = (string) parse_url($url, PHP_URL_HOST);
        $port = (int) (parse_url($url, PHP_URL_PORT) ?: 443);
        if ($host === "") {
            self::fail("У картинки нет адреса", "BAD_IMAGE_URL");
        }
        $ip = gethostbyname($host);
        if (
            !filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_IPV4 |
                    FILTER_FLAG_NO_PRIV_RANGE |
                    FILTER_FLAG_NO_RES_RANGE,
            )
        ) {
            self::fail("Адрес картинки недоступен", "BAD_IMAGE_URL");
        }
        return $host . ":" . $port . ":" . $ip;
    }

    private static function authorize(array $params): void
    {
        $header =
            (string) ($_SERVER["HTTP_AUTHORIZATION"] ??
                ($_SERVER["REDIRECT_HTTP_AUTHORIZATION"] ?? ""));
        $token = "";
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $match)) {
            $token = $match[1];
        }
        if ($token === "") {
            $token = (string) ($_SERVER["HTTP_X_GD_NEWS_TOKEN"] ?? "");
        }
        if (
            $token === "" &&
            isset($params["token"]) &&
            is_string($params["token"])
        ) {
            $token = $params["token"];
        }
        if (
            $token === "" ||
            !hash_equals(self::TOKEN_SHA256, hash("sha256", $token))
        ) {
            self::fail("Нет доступа", "UNAUTHORIZED", 401);
        }
        global $USER;
        if (!is_object($USER) || !$USER->Authorize(self::USER_ID)) {
            self::fail("Нет доступа", "UNAUTHORIZED", 401);
        }
    }

    private static function params(): array
    {
        $raw = (string) file_get_contents("php://input");
        if (trim($raw) === "") {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            self::fail("Тело запроса должно быть JSON", "BAD_JSON");
        }
        return $decoded;
    }

    private static function has(array $params, array $names): bool
    {
        foreach ($params as $key => $value) {
            foreach ($names as $name) {
                if (strcasecmp((string) $key, $name) === 0) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function first(array $params, array $names)
    {
        foreach ($params as $key => $value) {
            foreach ($names as $name) {
                if (strcasecmp((string) $key, $name) === 0) {
                    return $value;
                }
            }
        }
        return null;
    }

    private static function clearCache(): void
    {
        // кеш компонентов на сайте сейчас выключен (component_cache_on=N); на случай, если включат
        CIBlock::clearIblockTagCache(self::IBLOCK_ID);
    }

    private static function cleanup(array $tmp): void
    {
        foreach ($tmp as $path) {
            if (is_string($path) && $path !== "" && is_file($path)) {
                @unlink($path);
            }
        }
    }

    private static function ok(array $data): void
    {
        echo json_encode(
            ["ok" => true, "article" => $data],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
        exit();
    }

    private static function fail(
        string $message,
        string $code,
        int $status = 400,
    ): void {
        http_response_code($status);
        echo json_encode(
            ["ok" => false, "error" => $code, "message" => $message],
            JSON_UNESCAPED_UNICODE,
        );
        exit();
    }
}

if (!\Bitrix\Main\Loader::includeModule("iblock")) {
    http_response_code(500);
    echo json_encode(
        ["ok" => false, "error" => "NO_IBLOCK"],
        JSON_UNESCAPED_UNICODE,
    );
    return;
}

GdNewsRest::handle();
