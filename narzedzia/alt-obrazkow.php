<?php
// alt-obrazkow.php - uzupelnia brakujace opisy ALT obrazkow we wpisach i w bibliotece mediow.
// Uruchamiane: wp eval-file alt-obrazkow.php KATALOG_KOPII [tak]
// Bez "tak" tylko pokazuje, co by zmienil. Z "tak" zapisuje kopie i zmienia.
// Skad bierze ALT (w tej kolejnosci):
//   1. ALT zapisany w bibliotece mediow dla tego zdjecia (klasa wp-image-ID),
//   2. czytelny tytul zdjecia z biblioteki (nie nazwa pliku typu "wpbot-6010-psv"),
//   3. tytul wpisu (dla kolejnych zdjec we wpisie z dopiskiem "– zdjecie 2", "– zdjecie 3"...).
if (!defined('ABSPATH')) { exit(1); }
if (!function_exists('odswiez_render')) {
    // sklep (FishPig) wyswietla gotowa tresc z pola _post_content_rendered - odswiezamy ja po zmianie w bazie
    function odswiez_render($id) { $p = get_post($id); $GLOBALS['post'] = $p; setup_postdata($p);
        update_post_meta($id, '_post_content_rendered', apply_filters('the_content', $p->post_content)); clean_post_cache($id); }
}

$kopie = $args[0];
$zmien = isset($args[1]) && $args[1] === 'tak';
global $wpdb;

function czytelny($t) { $t = trim($t); return $t !== '' && strpos($t, ' ') !== false && stripos($t, 'wpbot') === false; }
function alt_zalacznika($aid, $zapas) {
    $a = trim((string)get_post_meta($aid, '_wp_attachment_image_alt', true));
    if ($a !== '') { return $a; }
    $t = get_the_title($aid);
    return czytelny($t) ? $t : $zapas;
}

$kop = ['wpisy' => [], 'media' => []];
$plik = "$kopie/kopia-alt-" . date('Ymd-His') . '.json';
$nw = 0; $nm = 0;

// A. obrazki w tresci wpisow
$ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type='post' AND post_status IN ('publish','draft','future','pending','private') AND post_content LIKE '%<img%' ORDER BY ID");
foreach ($ids as $id) {
    $p = get_post($id);
    $tyt = wp_strip_all_tags($p->post_title);
    $nr = 0; $zm = 0;
    $c = preg_replace_callback('/<img\b[^>]*>/i', function ($m) use ($tyt, &$nr, &$zm) {
        $tag = $m[0]; $nr++;
        if (preg_match('/\salt\s*=\s*"([^"]*)"/i', $tag, $a) && trim($a[1]) !== '') { return $tag; }
        $zapas = $nr > 1 ? "$tyt – zdjęcie $nr" : $tyt;
        $alt = preg_match('/wp-image-(\d+)/', $tag, $w) ? alt_zalacznika((int)$w[1], $zapas) : $zapas;
        $alt = esc_attr($alt); $zm++;
        if (preg_match('/\salt\s*=\s*"[^"]*"/i', $tag)) { return preg_replace('/\salt\s*=\s*"[^"]*"/i', ' alt="' . $alt . '"', $tag, 1); }
        return preg_replace('/^<img\b/i', '<img alt="' . $alt . '"', $tag, 1);
    }, $p->post_content);
    if (!$zm) { continue; }
    $nw++;
    echo "wpis $id: brak ALT w $zm z $nr obrazkow - " . mb_substr($tyt, 0, 55) . "\n";
    if ($zmien) {
        $kop['wpisy'][$id] = $p->post_content;
        file_put_contents($plik, json_encode($kop, JSON_UNESCAPED_UNICODE));
        $wpdb->update($wpdb->posts, ['post_content' => $c], ['ID' => $id]);
        clean_post_cache($id); odswiez_render($id);
    }
}

// B. zdjecia w bibliotece mediow bez ALT (uzywane np. jako zdjecie glowne wpisu)
$media = $wpdb->get_col("SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_wp_attachment_image_alt' WHERE p.post_type='attachment' AND p.post_mime_type LIKE 'image/%' AND (m.meta_value IS NULL OR TRIM(m.meta_value)='')");
foreach ($media as $aid) {
    $rodzic = (int)wp_get_post_parent_id($aid);
    $uzyty = $wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_thumbnail_id' AND meta_value=%s LIMIT 1", $aid));
    $wpis = $uzyty ? (int)$uzyty : $rodzic;
    $t = get_the_title($aid);
    $alt = czytelny($t) ? $t : ($wpis ? wp_strip_all_tags(get_the_title($wpis)) : '');
    if ($alt === '') { continue; }
    $nm++;
    if ($zmien) {
        $kop['media'][$aid] = '';
        file_put_contents($plik, json_encode($kop, JSON_UNESCAPED_UNICODE));
        update_post_meta($aid, '_wp_attachment_image_alt', $alt);
    }
}
echo "Wpisy z obrazkami bez ALT: $nw. Zdjecia w bibliotece bez ALT: $nm.\n";
echo $zmien ? "ZMIENIONO (kopia: $plik)\n" : "Nic nie zmieniono - dopisz 'tak', aby uzupelnic.\n";
