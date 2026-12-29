<?php
/**
 * Plugin Name: Sabona — убрать наличные (разовый)
 * Description: Временный REST sabona-cash/v1 с ключом SEO Agent Bridge: scan (только чтение), dry (что изменится + копия), apply, restore (из копии), selfdelete. После 31.12.2026 маршруты не регистрируются.
 */

if (!defined("ABSPATH")) {
    exit();
}

final class Sabona_Cash
{
    const UNTIL = "2026-12-31 23:59:59";
    // Наличный расчёт, но не «в наличии» и не «наличник» (дверная фурнитура).
    const RE = '/наличн(?!ик)|наличк|cash|(?:скидк|−|-)[^<\n]{0,12}5\s?%/iu';

    public static function init()
    {
        add_action("rest_api_init", [__CLASS__, "routes"]);
    }

    public static function routes()
    {
        if (
            current_time("mysql") > self::UNTIL ||
            !class_exists("SEO_Agent_Bridge_Auth")
        ) {
            return;
        }
        foreach (["scan", "dry", "apply", "restore", "selfdelete"] as $action) {
            register_rest_route("sabona-cash/v1", "/" . $action, [
                "methods" => "POST",
                "callback" => [__CLASS__, $action],
                "permission_callback" => [
                    "SEO_Agent_Bridge_Auth",
                    "check_permission",
                ],
            ]);
        }
    }

    private static function rows($sql)
    {
        global $wpdb;
        $out = [];
        foreach ((array) $wpdb->get_results($sql, ARRAY_A) as $r) {
            if (preg_match(self::RE, (string) $r["v"])) {
                $r["md5"] = md5($r["v"]);
                $r["v"] = mb_substr($r["v"], 0, 6000);
                $out[] = $r;
            }
        }
        return $wpdb->last_error ? ["error" => $wpdb->last_error] : $out;
    }

    public static function scan(WP_REST_Request $r)
    {
        global $wpdb;
        if ($r["part"] === "files") {
            return self::files();
        }
        $like = function ($col) {
            return "($col LIKE '%наличн%' OR $col LIKE '%наличк%' OR $col LIKE '%5\\%%' OR $col LIKE '%5 \\%%')";
        };
        $skip = "p.post_type <> 'revision'";
        $out = [
            "postmeta" => self::rows(
                "SELECT m.meta_id, m.post_id, p.post_type, p.post_status, m.meta_key, m.meta_value v FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE $skip AND " .
                    $like("m.meta_value"),
            ),
            "options" => self::rows(
                "SELECT option_id, option_name, option_value v FROM {$wpdb->options} WHERE option_name NOT LIKE '%transient%' AND " .
                    $like("option_value"),
            ),
            "termmeta" => self::rows(
                "SELECT meta_id, term_id, meta_key, meta_value v FROM {$wpdb->termmeta} WHERE " .
                    $like("meta_value"),
            ),
            "terms" => self::rows(
                "SELECT term_id, taxonomy, description v FROM {$wpdb->term_taxonomy} WHERE " .
                    $like("description"),
            ),
        ];
        foreach (["post_content", "post_excerpt", "post_title"] as $col) {
            $out[$col] = self::rows(
                "SELECT p.ID, p.post_type, p.post_status, p.post_title, p.$col v FROM {$wpdb->posts} p WHERE $skip AND " .
                    $like("p.$col"),
            );
        }
        $yoast = $wpdb->prefix . "yoast_indexable";
        if ($wpdb->get_var("SHOW TABLES LIKE '$yoast'") === $yoast) {
            $out["yoast"] = self::rows(
                "SELECT id, object_id, object_type, description v FROM $yoast WHERE " .
                    $like("description"),
            );
        }
        return $out;
    }

    private static function files()
    {
        $out = [];
        foreach (
            [
                get_stylesheet_directory(),
                WPMU_PLUGIN_DIR,
                WP_PLUGIN_DIR . "/custom",
            ]
            as $dir
        ) {
            if (!is_dir($dir)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $dir,
                    FilesystemIterator::SKIP_DOTS,
                ),
            );
            foreach ($it as $f) {
                if (
                    $f->getPathname() === __FILE__ ||
                    $f->getSize() > 1500000 ||
                    !preg_match(
                        '/\.(php|html?|js|json|txt)$/i',
                        $f->getFilename(),
                    )
                ) {
                    continue;
                }
                foreach (file($f->getPathname()) as $n => $line) {
                    if (
                        preg_match(
                            "/наличн(?!ик)|наличк|−5%|5% скидк/iu",
                            $line,
                        )
                    ) {
                        $out[] = [
                            str_replace(ABSPATH, "", $f->getPathname()),
                            $n + 1,
                            mb_substr(trim($line), 0, 300),
                        ];
                    }
                }
            }
        }
        return $out;
    }

    /** Ключ → [md5 значения на 29.12, [[что, на что], …]]. Каждая фраза должна встретиться ровно один раз. */
    public static function plan()
    {
        $point = [
            "Оплата по счёту с НДС или наличными, за наличные — скидка 5%",
            "Оплата по счёту с НДС",
        ];
        $faq = [
            "дополнительные скидки, за наличный расчёт — скидка 5%.",
            "дополнительные скидки.",
        ];
        return [
            "meta|2|партнеры_описание" => [
                "e721bbadd5c7f12dc42e359fcd426373",
                [
                    ["\t<li>Скидка 5% за наличный расчет</li>", ""],
                    [
                        "Все виды оплат: р/с и\u{00A0}наличными",
                        "Оплата по безналичному расчёту",
                    ],
                ],
            ],
            "meta|31403|sb_biz" => [
                "d27cd97cabeabd98cb75ed7487b08ba1",
                [$point, $faq],
            ],
            "meta|31404|sb_biz" => [
                "13377b44afd791fe092948612e5ee0a4",
                [$point],
            ],
            "meta|31405|sb_biz" => [
                "f2f1fd0d335f9b28c1a43113318ec01c",
                [$point, $faq],
            ],
            "meta|31406|sb_biz" => [
                "3ad5ced4c44bd0683969a03ab2ba9223",
                [["Можно и наличными — со скидкой 5%. ", ""]],
            ],
            "term|415|description" => [
                "8d72dd7919057deab73c4e37f37de0c4",
                [
                    [
                        "По расчётному счёту или наличными. За наличный расчёт — скидка 5%, для постоянных",
                        "По расчётному счёту. Для постоянных",
                    ],
                ],
            ],
        ];
    }

    const PAY_TEXT = "Менеджер свяжется с вами, подтвердит заказ и выставит счёт.";

    /** Новый текст или WP_Error: менялся с момента копии либо фраза не найдена ровно один раз. */
    public static function replace($old, $md5, $pairs)
    {
        if (md5($old) !== $md5) {
            return new WP_Error("changed", "текст изменился: " . md5($old));
        }
        foreach ($pairs as [$from, $to]) {
            if (substr_count($old, $from) !== 1) {
                return new WP_Error("not_once", "не один раз: " . $from);
            }
            $old = str_replace($from, $to, $old);
        }
        return preg_replace('/\n[ \t]*\r?\n(?=[ \t]*<li>)/', "\n", $old);
    }

    /** Строки «Способы оплаты» без наличных; «перевод по реквизитам» — в левую колонку, чтобы стало 3 + 3. */
    public static function pays($rows)
    {
        $out = [];
        foreach ((array) $rows as $row) {
            $text = implode(" ", array_filter($row, "is_string"));
            if (preg_match("/(?<!без)наличный/iu", $text)) {
                continue;
            }
            if (strpos($text, "перевод по реквизитам") !== false) {
                $row = array_map(function ($v) {
                    return $v === "full" ? "left" : $v;
                }, $row);
            }
            $out[] = $row;
        }
        return $out;
    }

    private static function read($key)
    {
        [$type, $id, $name] = explode("|", $key);
        if ($type === "meta") {
            return (string) get_post_meta((int) $id, $name, true);
        }
        global $wpdb;
        return (string) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT description FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = 'product_cat'",
                $id,
            ),
        );
    }

    private static function write($key, $value)
    {
        [$type, $id, $name] = explode("|", $key);
        if ($type === "meta") {
            update_post_meta((int) $id, $name, wp_slash($value));
        } else {
            global $wpdb;
            // Не wp_update_term: его kses вырезал бы <section> и классы из описания.
            $wpdb->update(
                $wpdb->term_taxonomy,
                ["description" => $value],
                ["term_id" => (int) $id, "taxonomy" => "product_cat"],
            );
            clean_term_cache((int) $id, "product_cat");
        }
        return self::read($key) === $value;
    }

    public static function dry()
    {
        $texts = [];
        $bad = [];
        foreach (self::plan() as $key => [$md5, $pairs]) {
            $old = self::read($key);
            $new = self::replace($old, $md5, $pairs);
            if (is_wp_error($new)) {
                $bad[$key] = $new->get_error_message();
            } elseif (
                strpos($key, "|sb_biz") &&
                !is_array(json_decode($new, true))
            ) {
                $bad[$key] = "новый JSON не читается";
            }
            $texts[$key] = ["old" => $old, "new" => $new];
        }
        $pays = get_field("del_pays", 63, false);
        $new_pays = self::pays($pays);
        if (count((array) $pays) !== 7 || count($new_pays) !== 6) {
            $bad["pays"] = "ожидалось 7 → 6 строк";
        }
        $cod = get_option("woocommerce_cod_settings");
        if (
            !is_array($cod) ||
            $cod["description"] !== "Оплата наличными при доставке заказа."
        ) {
            $bad["cod"] = "настройки оплаты изменились";
        }
        return [
            "bad" => $bad,
            "texts" => $texts,
            "pays" => ["old" => $pays, "new" => $new_pays],
            "cod" => [
                "old" => $cod,
                "new" => array_merge((array) $cod, [
                    "title" => "Безналичный расчёт по счёту",
                    "description" => self::PAY_TEXT,
                    "instructions" => self::PAY_TEXT,
                ]),
            ],
        ];
    }

    private static function save($data, $side)
    {
        $ok = [];
        foreach ($data["texts"] as $key => $t) {
            $ok[$key] = self::write($key, $t[$side]);
        }
        update_field("del_pays", $data["pays"][$side], 63);
        $ok["pays"] = get_field("del_pays", 63, false) == $data["pays"][$side];
        update_option("woocommerce_cod_settings", $data["cod"][$side]);
        $ok["cod"] =
            get_option("woocommerce_cod_settings") == $data["cod"][$side];
        return $ok;
    }

    /** Пишет всё или ничего: при любом расхождении с планом — отказ. */
    public static function apply()
    {
        $data = self::dry();
        return $data["bad"]
            ? new WP_Error("bad", wp_json_encode($data["bad"]), [
                "status" => 409,
            ])
            : self::save($data, "new");
    }

    /** Тело — сохранённый ответ dry. */
    public static function restore(WP_REST_Request $r)
    {
        $data = $r->get_json_params();
        return isset($data["texts"], $data["pays"]["old"], $data["cod"]["old"])
            ? self::save($data, "old")
            : new WP_Error("bad", "нужна копия из dry", ["status" => 400]);
    }

    public static function selfdelete()
    {
        return ["deleted" => @unlink(__FILE__)];
    }
}

Sabona_Cash::init();
