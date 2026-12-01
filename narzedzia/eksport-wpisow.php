<?php
// eksport-wpisow.php - eksport opublikowanych wpisow do pliku JSON (do tlumaczenia na angielski).
// Uruchamiane w public_html bloga: wp eval-file ../private_html/patery-blog/narzedzia/eksport-wpisow.php PLIK.json
// Zapisuje: id, slug, data, tytul, zajawka, tresc (surowa), kategorie, tagi, zdjecie glowne, Yoast (tytul, opis, fraza).
if (!defined('ABSPATH')) { exit(1); }
$plik = $args[0] ?? 'wpisy-eksport.json';
$q = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC']);
$out = [];
foreach ($q as $p) {
    $out[] = [
        'id' => $p->ID, 'slug' => $p->post_name, 'data' => $p->post_date, 'tytul' => $p->post_title,
        'zajawka' => $p->post_excerpt, 'tresc' => $p->post_content,
        'kategorie' => wp_get_post_terms($p->ID, 'category', ['fields' => 'names']),
        'tagi' => wp_get_post_terms($p->ID, 'post_tag', ['fields' => 'names']),
        'zdjecie' => get_the_post_thumbnail_url($p->ID, 'full') ?: '',
        'zdjecie_alt' => get_post_meta((int)get_post_thumbnail_id($p->ID), '_wp_attachment_image_alt', true),
        'yoast_tytul' => get_post_meta($p->ID, '_yoast_wpseo_title', true),
        'yoast_opis' => get_post_meta($p->ID, '_yoast_wpseo_metadesc', true),
        'yoast_fraza' => get_post_meta($p->ID, '_yoast_wpseo_focuskw', true),
        'url' => get_permalink($p->ID),
    ];
}
file_put_contents($plik, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
echo 'Wyeksportowano ' . count($out) . ' wpisow do ' . $plik . ' (' . round(filesize($plik) / 1024) . " KB), sha1 " . substr(sha1_file($plik), 0, 8) . "\n";
