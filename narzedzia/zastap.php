<?php
// zastap.php - przepisanie istniejacych wpisow (nowa tresc, tytul, Yoast, tagi) albo zmiana statusu.
// Uruchamiane: wp eval-file zastap.php PLIK.json KATALOG_KOPII
// PLIK.json: [{"id":399,"tresc":"stare/399/tresc.html","title":"...","yoast":{...},"tags":[...]},
//             {"id":258,"status":"draft"}]
// Sciezka "tresc" jest wzgledna do katalogu repozytorium (katalog nad plikiem JSON).
// Przed zmiana zapisuje kopie (tresc + tytul + Yoast). Linki w nowej tresci musza zwracac 200,
// a produkty sklepu nie moga byc niedostepne (OutOfStock = 0 szt. w zrodle "polski").
if (!defined('ABSPATH')) { exit(1); }
list($plik, $kopie) = $args;
$repo = dirname(dirname(realpath($plik)));
$lista = json_decode(file_get_contents($plik), true);
if (!$lista) { echo "BLAD: nie moge odczytac $plik\n"; return; }

// 1. sprawdzenie wszystkich nowych tresci, zanim cokolwiek zmienimy
$tresci = [];
foreach ($lista as $z) {
    if (empty($z['tresc'])) { continue; }
    $html = @file_get_contents("$repo/{$z['tresc']}");
    if (!$html) { echo "BLAD: brak pliku {$z['tresc']} - nic nie zmieniam\n"; return; }
    preg_match_all('/href="([^"]+)"/', $html, $m);
    $zle = [];
    foreach (array_unique($m[1]) as $u) {
        $r = wp_remote_get($u, ['redirection' => 0, 'timeout' => 25, 'user-agent' => 'Mozilla/5.0']);
        $k = is_wp_error($r) ? 0 : wp_remote_retrieve_response_code($r);
        if ($k != 200) { $zle[] = "$k $u"; continue; }
        if (strpos($u, 'https://www.patery.com.pl/') === 0 && strpos($u, '/blog/') === false
            && strpos(wp_remote_retrieve_body($r), 'schema.org/OutOfStock') !== false) { $zle[] = "NIEDOSTEPNY $u"; }
    }
    if ($zle) { echo "wpis {$z['id']}: PRZERWANE - popraw: " . implode(', ', $zle) . "\nNic nie zostalo zmienione.\n"; return; }
    $tresci[$z['id']] = $html;
}

// 2. zmiany
foreach ($lista as $z) {
    $id = (int)$z['id'];
    $p = get_post($id);
    if (!$p) { echo "wpis $id: NIE ISTNIEJE\n"; continue; }
    $kop = ['ID' => $id, 'title' => $p->post_title, 'status' => $p->post_status, 'content' => $p->post_content,
            'focuskw' => get_post_meta($id, '_yoast_wpseo_focuskw', true), 'ytitle' => get_post_meta($id, '_yoast_wpseo_title', true),
            'metadesc' => get_post_meta($id, '_yoast_wpseo_metadesc', true), 'tags' => wp_get_post_tags($id, ['fields' => 'names'])];
    file_put_contents("$kopie/kopia-wpis-$id-" . date('Ymd-His') . '.json', json_encode($kop, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $u = ['ID' => $id];
    if (isset($tresci[$id])) { $u['post_content'] = $tresci[$id]; }
    if (!empty($z['title'])) { $u['post_title'] = $z['title']; }
    if (!empty($z['excerpt'])) { $u['post_excerpt'] = $z['excerpt']; }
    if (!empty($z['status'])) { $u['post_status'] = $z['status']; }
    if (!empty($z['slug'])) { $u['post_name'] = sanitize_title($z['slug']); }
    $w = wp_update_post($u, true);
    if (is_wp_error($w)) { echo "wpis $id: BLAD " . $w->get_error_message() . "\n"; continue; }
    if (!empty($z['yoast'])) {
        foreach (['focuskw', 'title', 'metadesc'] as $k) {
            if (isset($z['yoast'][$k])) { update_post_meta($id, "_yoast_wpseo_$k", $z['yoast'][$k]); }
        }
    }
    if (!empty($z['tags'])) { wp_set_post_tags($id, $z['tags'], false); }
    if (!empty($z['thumbnail'])) { set_post_thumbnail($id, (int)$z['thumbnail']); }
    echo "wpis $id: OK" . (isset($tresci[$id]) ? ' (nowa tresc)' : '') . (!empty($z['status']) ? " (status: {$z['status']})" : '') . "\n";
}
