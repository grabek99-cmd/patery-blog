<?php
// blog-sync.php - uruchamiane przez: wp eval-file blog-sync.php REPO LOG STATE
// Dla kazdego katalogu wpisy/<slug>/ (post.json + tresc.html) tworzy SZKIC w WordPressie.
// Nigdy nie publikuje, nie zmienia ani nie usuwa istniejacych wpisow.
if (!defined('ABSPATH')) { exit(1); }
// eval-file wykonuje kod wewnatrz metody, wiec zmienne trzymamy jawnie w $GLOBALS
list($repo, $logf, $statef) = $args;
$GLOBALS['bs_log'] = $logf; $GLOBALS['bs_statef'] = $statef;
function lg($t) { file_put_contents($GLOBALS['bs_log'], date('Y-m-d H:i:s') . " $t\n", FILE_APPEND); echo "$t\n"; }
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$M = 'https://www.patery.com.pl/media/catalog/product';
$GLOBALS['bs_state'] = [];
if (is_file($statef)) {
    foreach (file($statef, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $p = explode(' ', $l); $GLOBALS['bs_state'][$p[0]] = $p; }
}
function zapisz_stan($slug, $hash, $status) {
    $GLOBALS['bs_state'][$slug] = [$slug, $hash, $status];
    file_put_contents($GLOBALS['bs_statef'], implode("\n", array_map(function ($p) { return implode(' ', $p); }, $GLOBALS['bs_state'])) . "\n");
}
// Zdjecie: albo "src" (sciezka z katalogu produktow), albo "produkt" (link do produktu - bierzemy og:image ze strony)
function zdjecie($M, $img, $pid) {
    if (!empty($img['produkt'])) {
        $og = $GLOBALS['bs_og'][$img['produkt']] ?? '';
        if (!$og) { return new WP_Error('og', 'brak og:image na ' . $img['produkt']); }
        $url = preg_replace('#/media/catalog/product/cache/[0-9a-f]+/#', '/media/catalog/product/', $og);
    } else {
        $url = $M . $img['src'];
    }
    $tmp = download_url($url, 60);
    if (is_wp_error($tmp)) { return $tmp; }
    $aid = media_handle_sideload(['name' => $img['file'], 'tmp_name' => $tmp], $pid, $img['title']);
    if (is_wp_error($aid)) { @unlink($tmp); return $aid; }
    update_post_meta($aid, '_wp_attachment_image_alt', $img['alt']);
    wp_update_post(['ID' => $aid, 'post_excerpt' => $img['caption']]);
    return $aid;
}

foreach (glob("$repo/wpisy/*/post.json") as $jf) {
    $dir = dirname($jf);
    $j = json_decode(file_get_contents($jf), true);
    $html = @file_get_contents("$dir/tresc.html");
    if (!$j || empty($j['slug']) || !$html) { lg('BLAD: zly post.json lub brak tresc.html w ' . basename($dir)); continue; }
    $slug = sanitize_title($j['slug']);
    $hash = md5_file($jf) . md5($html);
    $st = $GLOBALS['bs_state'][$slug] ?? null;
    if ($st && ($st[2] === 'ok' || $st[1] === $hash)) { continue; }
    $ist = get_posts(['name' => $slug, 'post_type' => 'post', 'post_status' => ['publish', 'draft', 'pending', 'future', 'private'], 'numberposts' => 1, 'fields' => 'ids']);
    if ($ist) { zapisz_stan($slug, $hash, 'ok'); lg("$slug: juz istnieje (ID {$ist[0]}) - pomijam"); continue; }

    // 1. linki
    preg_match_all('/href="([^"]+)"/', $html, $m);
    $zle = []; $uwagi = []; $GLOBALS['bs_og'] = [];
    foreach (array_unique($m[1]) as $u) {
        $r = wp_remote_get($u, ['redirection' => 0, 'timeout' => 20, 'user-agent' => 'Mozilla/5.0']);
        $c = is_wp_error($r) ? 0 : wp_remote_retrieve_response_code($r);
        if ($c != 200) { $zle[] = "$c $u"; continue; }
        if (strpos($u, 'https://www.patery.com.pl/') === 0 && strpos($u, '/blog/') === false) {
            $b = wp_remote_retrieve_body($r);
            if (preg_match('/property="og:image" content="([^"]+)"/', $b, $o) || preg_match('/og:image" content="([^"]+)"/', $b, $o)) { $GLOBALS['bs_og'][$u] = $o[1]; }
            if (strpos($b, 'schema.org/OutOfStock') !== false) { $zle[] = "NIEDOSTEPNY (0 szt. w sklepie polskim) $u"; }
        }
    }
    if ($zle) { zapisz_stan($slug, $hash, 'zle-linki'); lg("$slug: PRZERWANE, popraw: " . implode(', ', $zle)); continue; }

    // 2. szkic
    $pid = wp_insert_post([
        'post_type' => 'post', 'post_status' => 'draft', 'post_name' => $slug,
        'post_title' => $j['title'], 'post_excerpt' => $j['excerpt'], 'post_content' => $html,
        'post_category' => [(int)$j['category']], 'tags_input' => $j['tags'],
    ], true);
    if (is_wp_error($pid)) { zapisz_stan($slug, $hash, 'blad'); lg("$slug: BLAD tworzenia: " . $pid->get_error_message()); continue; }
    zapisz_stan($slug, $hash, 'ok');

    // 3. zdjecia
    $f = zdjecie($M, $j['featured'], $pid);
    if (is_wp_error($f)) { lg("$slug: BLAD zdjecia glownego: " . $f->get_error_message()); } else { set_post_thumbnail($pid, $f); }
    $c = get_post($pid)->post_content;
    foreach ($j['images'] as $k => $img) {
        $a = zdjecie($M, $img, $pid);
        if (is_wp_error($a)) { lg("$slug: BLAD zdjecia $k: " . $a->get_error_message()); $c = str_replace('{{' . $k . '}}', '', $c); continue; }
        $fig = '<figure class="wp-caption aligncenter">' . wp_get_attachment_image($a, 'large', false, ['loading' => 'lazy'])
             . '<figcaption class="wp-caption-text">' . esc_html($img['caption']) . '</figcaption></figure>';
        $c = str_replace('{{' . $k . '}}', $fig, $c);
    }
    wp_update_post(['ID' => $pid, 'post_content' => $c]);

    // 4. Yoast
    update_post_meta($pid, '_yoast_wpseo_focuskw', $j['yoast']['focuskw']);
    update_post_meta($pid, '_yoast_wpseo_title', $j['yoast']['title']);
    update_post_meta($pid, '_yoast_wpseo_metadesc', $j['yoast']['metadesc']);

    lg("$slug: GOTOWY SZKIC ID $pid - https://wp.patery.com.pl/wp-admin/post.php?post=$pid&action=edit");
}
