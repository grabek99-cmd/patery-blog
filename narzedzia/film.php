<?php
// film.php - wstawia filmy z YouTube do wpisow jako miniature z linkiem (FishPig usuwa <iframe>).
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
    $c = $p->post_content; $oryg = $c;
    // sklep (FishPig) usuwa <iframe> z tresci, dlatego wstawiamy miniature filmu z linkiem do YouTube
    $c = preg_replace('#\n?<figure class="wp-block-embed[^"]*"><div[^>]*><iframe[^>]*embed/' . $v . '.*?</figure>\n*#s', "\n", $c, -1, $usun);
    if (strpos($c, "watch?v=$v") !== false) { echo "wpis $id: film $v juz jest - pomijam\n"; continue; }
    $t = esc_attr($z['tytul']);
    $f = "\n<figure class=\"wp-caption aligncenter film-youtube\" style=\"max-width:640px;margin:1.5em auto;\">"
       . "<a href=\"https://www.youtube.com/watch?v=$v\" target=\"_blank\" rel=\"noopener\" title=\"Obejrzyj film na YouTube: $t\">"
       . "<img src=\"https://i.ytimg.com/vi/$v/hqdefault.jpg\" alt=\"Film: $t\" width=\"480\" height=\"360\" loading=\"lazy\" style=\"width:100%;height:auto;aspect-ratio:16/9;object-fit:cover;display:block;\" /></a>"
       . "<figcaption class=\"wp-caption-text\">▶ <a href=\"https://www.youtube.com/watch?v=$v\" target=\"_blank\" rel=\"noopener\">Obejrzyj film: " . esc_html($z['tytul']) . "</a></figcaption></figure>\n\n";
    if (!empty($z['przed'])) {
        $poz = strpos($c, $z['przed']);
        if ($poz === false) { echo "wpis $id: nie znaleziono miejsca \"" . mb_substr(strip_tags($z['przed']), 0, 50) . "\" - pomijam\n"; continue; }
    } else {
        $poz = stripos($c, '</p>');
        if ($poz === false) { $poz = strpos($c, "\n\n"); }
        $poz = ($poz === false) ? 0 : $poz + (stripos($c, '</p>') !== false ? 4 : 2);
    }
    file_put_contents("$kopie/kopia-film-$id-" . date('Ymd-His') . '.html', $oryg);
    $c = substr($c, 0, $poz) . $f . substr($c, $poz);
    $wpdb->update($wpdb->posts, ['post_content' => $c], ['ID' => $id]);
    clean_post_cache($id);
    echo "wpis $id: OK - film $v wstawiony\n";
}
