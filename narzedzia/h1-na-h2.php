<?php
// h1-na-h2.php - zamienia naglowki <h1> w tresci wpisow na <h2>
// (tytul wpisu jest juz naglowkiem H1 strony, drugi H1 w tresci to blad wg Bing/SEO).
// Uruchamiane: wp eval-file h1-na-h2.php KATALOG_KOPII [tak]
// Bez "tak" tylko pokazuje, ktorych wpisow to dotyczy (nic nie zmienia).
// Z "tak": zapisuje kopie tresci kazdego zmienianego wpisu, potem zamienia h1 -> h2.
if (!defined('ABSPATH')) { exit(1); }
if (!function_exists('odswiez_render')) {
    // sklep (FishPig) wyswietla gotowa tresc z pola _post_content_rendered - odswiezamy ja po zmianie w bazie
    function odswiez_render($id) { $p = get_post($id); $GLOBALS['post'] = $p; setup_postdata($p);
        update_post_meta($id, '_post_content_rendered', apply_filters('the_content', $p->post_content)); clean_post_cache($id); }
}

$kopie = $args[0];
$zmien = isset($args[1]) && $args[1] === 'tak';
global $wpdb;
$ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type='post' AND post_status IN ('publish','draft','future','pending','private') AND post_content REGEXP '<[hH]1[ >]' ORDER BY ID");
if (!$ids) { echo "Brak wpisow z <h1> w tresci.\n"; return; }
$plik = "$kopie/kopia-h1-" . date('Ymd-His') . '.json';
$kop = [];
foreach ($ids as $id) {
    $p = get_post($id);
    $ile = preg_match_all('/<h1[\s>]/i', $p->post_content);
    echo "wpis $id ($p->post_status): $ile x H1 - " . mb_substr($p->post_title, 0, 60) . "\n";
    if (!$zmien) { continue; }
    $kop[$id] = $p->post_content;
    file_put_contents($plik, json_encode($kop, JSON_UNESCAPED_UNICODE));
    $c = preg_replace(['/<h1(\s[^>]*)?>/i', '/<\/h1>/i'], ['<h2$1>', '</h2>'], $p->post_content);
    $GLOBALS['wpdb']->update($wpdb->posts, ['post_content' => $c], ['ID' => $id]);
    clean_post_cache($id); odswiez_render($id);
}
echo count($ids) . " wpisow" . ($zmien ? " ZMIENIONYCH (kopia: $plik)" : " do zmiany - nic nie zmieniono; dopisz 'tak', aby zamienic") . "\n";
