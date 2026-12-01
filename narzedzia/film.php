<?php
// film.php - osadza filmy z YouTube we wpisach (youtube-nocookie, ladowanie leniwe, responsywnie).
// Uruchamiane: wp eval-file film.php PLIK.json KATALOG_KOPII
// PLIK.json: [{"id":399,"video":"XXZOvJ0wkbE","tytul":"...","przed":"<h2>Gdzie szukać...</h2>"}]
//   "przed" - fragment tresci, PRZED ktorym wstawic film (brak = po pierwszym akapicie).
// Zapis bezposrednio w bazie (filtr WordPressa w trybie konsoli usuwa <iframe>).
// Nie wstawia drugi raz filmu, ktory juz jest we wpisie. Przed zmiana zapisuje kopie.
if (!defined('ABSPATH')) { exit(1); }
list($plik, $kopie) = $args;
$lista = json_decode(file_get_contents($plik), true);
if (!$lista) { echo "BLAD: nie moge odczytac $plik\n"; return; }
global $wpdb;
foreach ($lista as $z) {
    $id = (int)$z['id']; $v = preg_replace('/[^A-Za-z0-9_-]/', '', $z['video']);
    $p = get_post($id);
    if (!$p) { echo "wpis $id: NIE ISTNIEJE\n"; continue; }
    $c = $p->post_content;
    if (strpos($c, "embed/$v") !== false) { echo "wpis $id: film $v juz jest - pomijam\n"; continue; }
    $t = esc_attr($z['tytul']);
    $f = "\n<figure class=\"wp-block-embed is-type-video is-provider-youtube\"><div style=\"position:relative;padding-bottom:56.25%;height:0;overflow:hidden;\">"
       . "<iframe style=\"position:absolute;top:0;left:0;width:100%;height:100%;border:0;\" src=\"https://www.youtube-nocookie.com/embed/$v\" title=\"$t\" loading=\"lazy\" "
       . "allow=\"accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe></div>"
       . "<figcaption class=\"wp-caption-text\">Film: " . esc_html($z['tytul']) . "</figcaption></figure>\n\n";
    if (!empty($z['przed'])) {
        $poz = strpos($c, $z['przed']);
        if ($poz === false) { echo "wpis $id: nie znaleziono miejsca \"" . mb_substr(strip_tags($z['przed']), 0, 50) . "\" - pomijam\n"; continue; }
    } else {
        $poz = stripos($c, '</p>');
        if ($poz === false) { $poz = strpos($c, "\n\n"); }
        $poz = ($poz === false) ? 0 : $poz + (stripos($c, '</p>') !== false ? 4 : 2);
    }
    file_put_contents("$kopie/kopia-film-$id-" . date('Ymd-His') . '.html', $c);
    $c = substr($c, 0, $poz) . $f . substr($c, $poz);
    $wpdb->update($wpdb->posts, ['post_content' => $c], ['ID' => $id]);
    clean_post_cache($id);
    echo "wpis $id: OK - film $v wstawiony\n";
}
