<?php
// popraw.php - jednorazowe podmiany fragmentow w istniejacych wpisach.
// Uruchamiane: wp eval-file popraw.php PLIK.json KATALOG_KOPII
// PLIK.json: [{"id":873,"old":"...","new":"..."}, ...]
// Przed zmiana zapisuje kopie tresci kazdego wpisu; nowe linki musza zwracac 200.
if (!defined('ABSPATH')) { exit(1); }
list($plik, $kopie) = $args;
$lista = json_decode(file_get_contents($plik), true);
if (!$lista) { echo "BLAD: nie moge odczytac $plik\n"; return; }
$wg = [];
foreach ($lista as $z) {
    if (empty($z['id']) && !empty($z['slug'])) {
        $f = get_posts(['name' => $z['slug'], 'post_type' => 'post', 'post_status' => ['publish', 'draft', 'pending', 'future', 'private'], 'numberposts' => 1, 'fields' => 'ids']);
        if (!$f) { echo "brak wpisu o adresie {$z['slug']}\n"; continue; }
        $z['id'] = $f[0];
    }
    $wg[(int)$z['id']][] = $z;
}
foreach ($wg as $id => $zmiany) {
    $post = get_post($id);
    if (!$post) { echo "wpis $id: NIE ISTNIEJE\n"; continue; }
    $c = $post->post_content;
    $zle = [];
    foreach ($zmiany as $z) {
        preg_match_all('/href="([^"]+)"/', (string)$z['new'], $m);
        foreach ($m[1] as $u) {
            $r = wp_remote_get($u, ['redirection' => 0, 'timeout' => 20, 'user-agent' => 'Mozilla/5.0']);
            $k = is_wp_error($r) ? 0 : wp_remote_retrieve_response_code($r);
            if ($k != 200) { $zle[] = "$k $u"; }
        }
    }
    if ($zle) { echo "wpis $id: PRZERWANE, zle nowe linki: " . implode(', ', array_unique($zle)) . "\n"; continue; }
    file_put_contents("$kopie/kopia-wpis-$id-" . date('Ymd-His') . '.html', $c);
    $ok = 0; $brak = 0;
    foreach ($zmiany as $z) {
        if (!empty($z['regex'])) {
            $n = preg_replace($z['regex'], $z['new'], $c, -1, $ile);
            if (!$ile) { $brak++; echo "wpis $id: nie znaleziono (wzorzec): " . substr($z['regex'], 0, 90) . "\n"; continue; }
            $c = $n; $ok++; continue;
        }
        if (strpos($c, $z['old']) !== false) { $c = str_replace($z['old'], $z['new'], $c); $ok++; continue; }
        // drugie podejscie: dowolne odstepy / znaki konca linii
        $tok = preg_split('/\s+/u', trim($z['old']));
        $wz = '#' . implode('\s*', array_map(function ($t) { return preg_quote($t, '#'); }, $tok)) . (preg_match('/\s$/', $z['old']) ? '\s*' : '') . '#u';
        $n = preg_replace($wz, $z['new'], $c, 1, $ile);
        if ($ile) { $c = $n; $ok++; continue; }
        $brak++;
        $kaw = mb_substr(trim(strip_tags($z['old'])), 0, 25);
        echo "wpis $id: nie znaleziono: $kaw\n";
        $poz = mb_strpos(strip_tags($c), mb_substr($kaw, 0, 12));
        $t = strip_tags($c);
        echo "   w bazie: " . ($poz === false ? '(brak)' : json_encode(mb_substr($t, $poz, 90), JSON_UNESCAPED_UNICODE)) . "\n";
    }
    if ($ok) { wp_update_post(['ID' => $id, 'post_content' => $c]); }
    echo "wpis $id: podmieniono $ok, nie znaleziono $brak\n";
}
