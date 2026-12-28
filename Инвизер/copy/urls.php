<?php // wp eval-file: публичные адреса сайта "тип\tадрес"
foreach (get_posts(["post_type" => array_diff(array_values(get_post_types(["public" => true])), ["attachment"]), "numberposts" => -1, "post_status" => "publish"]) as $p) {
    echo $p->post_type, "\t", get_permalink($p), "\n";
}
foreach (get_terms(["taxonomy" => array_values(get_taxonomies(["public" => true])), "hide_empty" => true]) as $t) {
    if (!is_wp_error($l = get_term_link($t))) {
        echo "term\t", $l, "\n";
    }
}
