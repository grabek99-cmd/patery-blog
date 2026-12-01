<?php
// odswiez.php - odswieza gotowa tresc wpisu (_post_content_rendered), z ktorej korzysta sklep (FishPig).
// Potrzebne po zmianach zapisanych bezposrednio w bazie (film.php, h1-na-h2.php, alt-obrazkow.php).
// Uruchamiane:
//   wp eval-file odswiez.php 559,873        - odswiez podane wpisy
//   wp eval-file odswiez.php sprawdz        - pokaz wpisy, w ktorych gotowa tresc jest nieaktualna (film/H1/ALT)
//   wp eval-file odswiez.php sprawdz tak    - odswiez tylko te nieaktualne
if (!defined('ABSPATH')) { exit(1); }
function odswiez_jeden($id) {
    $p = get_post($id); $GLOBALS['post'] = $p; setup_postdata($p);
    update_post_meta($id, '_post_content_rendered', apply_filters('the_content', $p->post_content));
    clean_post_cache($id);
}
$a0 = $args[0] ?? '';
if ($a0 === 'sprawdz') {
    global $wpdb;
    $ids = $wpdb->get_col("SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_post_content_rendered' WHERE p.post_type='post' AND p.post_status='publish'");
    $n = 0;
    foreach ($ids as $id) {
        $c = get_post_field('post_content', $id); $r = (string)get_post_meta($id, '_post_content_rendered', true);
        $pow = [];
        preg_match_all('#watch\?v=([A-Za-z0-9_-]+)#', $c, $f);
        foreach (array_unique($f[1]) as $v) { if (strpos($r, $v) === false) { $pow[] = "brak filmu $v"; } }
        if (preg_match('/<h1[\s>]/i', $r) && !preg_match('/<h1[\s>]/i', $c)) { $pow[] = 'stary H1'; }
        if (preg_match_all('/<img\b[^>]*\balt=""/i', $r) > preg_match_all('/<img\b[^>]*\balt=""/i', $c)) { $pow[] = 'stare puste ALT'; }
        if (!$pow) { continue; }
        $n++;
        echo "wpis $id: " . implode(', ', $pow) . "\n";
        if (($args[1] ?? '') === 'tak') { odswiez_jeden($id); echo "   odswiezony\n"; }
    }
    echo "Nieaktualnych: $n" . (($args[1] ?? '') === 'tak' ? ' (odswiezone)' : " - dopisz 'tak', aby odswiezyc") . "\n";
    wp_reset_postdata(); return;
}
$ids = array_filter(array_map('intval', explode(',', $a0)));
if (!$ids) { echo "Podaj numery wpisow (np. 559,873) albo 'sprawdz'\n"; return; }
foreach ($ids as $id) { if (!get_post($id)) { echo "wpis $id: NIE ISTNIEJE\n"; continue; } odswiez_jeden($id); echo "wpis $id: odswiezony\n"; }
wp_reset_postdata();
