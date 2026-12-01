<?php
// film.php - wstawia filmy z YouTube do wpisow jako miniature z linkiem (FishPig usuwa <iframe>).
// Uruchamiane: wp eval-file film.php PLIK.json KATALOG_KOPII
// PLIK.json: [{"id":399,"video":"XXZOvJ0wkbE","tytul":"...","przed":"<h2>Gdzie szukać...</h2>"}]
//   "przed" - fragment tresci, PRZED ktorym wstawic film (brak = po pierwszym akapicie).
// Zapis bezposrednio w bazie (filtr WordPressa w trybie konsoli usuwa <iframe>).
// Nie wstawia drugi raz filmu, ktory juz jest we wpisie. Przed zmiana zapisuje kopie.
if (!defined('ABSPATH')) { exit(1); }
if (!function_exists('odswiez_render')) {
    // sklep (FishPig) wyswietla gotowa tresc z pola _post_content_rendered - odswiezamy ja po zmianie w bazie
    function odswiez_render($id) { $p = get_post($id); $GLOBALS['post'] = $p; setup_postdata($p);
        update_post_meta($id, '_post_content_rendered', apply_filters('the_content', $p->post_content)); clean_post_cache($id); }
}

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
    if (!empty($z['przesun'])) {
        $c = preg_replace('#\n?<figure class="wp-caption aligncenter film-youtube"[^>]*>.*?watch\?v=' . preg_quote($v, '#') . '.*?</figure>\n*#s', "\n", $c);
        $c = preg_replace('#\n?<!-- film-youtube -->.*?<!-- /film-youtube -->\n*#s', "\n", $c);
    }
    if (strpos($c, "watch?v=$v") !== false) { echo "wpis $id: film $v juz jest - pomijam\n"; continue; }
    $t = esc_attr($z['tytul']);
    $f = "\n<figure class=\"wp-caption aligncenter film-youtube\" style=\"max-width:640px;margin:1.5em auto;\">"
       . "<a href=\"https://www.youtube.com/watch?v=$v\" target=\"_blank\" rel=\"noopener\" title=\"Obejrzyj film na YouTube: $t\">"
       . "<img src=\"https://i.ytimg.com/vi/$v/hqdefault.jpg\" alt=\"Film: $t\" width=\"480\" height=\"360\" loading=\"lazy\" style=\"width:100%;height:auto;aspect-ratio:16/9;object-fit:cover;display:block;\" /></a>"
       . "<figcaption class=\"wp-caption-text\">▶ <a href=\"https://www.youtube.com/watch?v=$v\" target=\"_blank\" rel=\"noopener\">Obejrzyj film: " . esc_html($z['tytul']) . "</a></figcaption></figure>\n\n";
    // Tresc bez znacznikow <p> (zapisana w edytorze klasycznym) albo blokowa: blok <figure> znika przy wyswietlaniu.
    // Wtedy wstawiamy prosty format: osobna linia z obrazkiem-linkiem i linia z podpisem (jak zwykle zdjecia we wpisie).
    if (substr_count($c, '<p') == 0 || strpos($c, '<!-- wp:') !== false) {
        $f = "\n<!-- film-youtube -->\n<a href=\"https://www.youtube.com/watch?v=$v\" target=\"_blank\" rel=\"noopener\" title=\"Obejrzyj film na YouTube: $t\">"
           . "<img class=\"aligncenter\" src=\"https://i.ytimg.com/vi/$v/hqdefault.jpg\" alt=\"Film: $t\" width=\"640\" height=\"360\" loading=\"lazy\" style=\"width:100%;max-width:640px;height:auto;aspect-ratio:16/9;object-fit:cover;\" /></a>\n"
           . "▶ <a href=\"https://www.youtube.com/watch?v=$v\" target=\"_blank\" rel=\"noopener\">Obejrzyj film: " . esc_html($z['tytul']) . "</a>\n<!-- /film-youtube -->\n\n";
    }
    if (!empty($z['przed'])) {
        $poz = strpos($c, $z['przed']);
        if ($poz === false) { echo "wpis $id: nie znaleziono miejsca \"" . mb_substr(strip_tags($z['przed']), 0, 50) . "\" - pomijam\n"; continue; }
    } else {
        // motyw bloga usuwa obrazek/figure stojacy na poczatku tresci, dlatego wstawiamy przed DRUGIM naglowkiem H2
        preg_match_all('/<h2[\s>]/i', $c, $m, PREG_OFFSET_CAPTURE);
        if (count($m[0]) >= 2) { $poz = $m[0][1][1]; }
        elseif (count($m[0]) == 1) { $poz = $m[0][0][1]; }
        else { $poz = strlen($c); }
    }
    file_put_contents("$kopie/kopia-film-$id-" . date('Ymd-His') . '.html', $oryg);
    $c = substr($c, 0, $poz) . $f . substr($c, $poz);
    $wpdb->update($wpdb->posts, ['post_content' => $c], ['ID' => $id]);
    clean_post_cache($id); odswiez_render($id);
    echo "wpis $id: OK - film $v wstawiony\n";
}
