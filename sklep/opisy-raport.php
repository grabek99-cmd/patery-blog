<?php
// opisy-raport.php - patery / superpromocja (dowolny sklep): TYLKO ODCZYT. Ocena SEO opisow produktow (pole "description", sklep PL) wlaczonych i widocznych produktow.
// Wynik: podsumowanie na ekranie + plik var/log/opisy-raport.csv (sku, nazwa, adres, dlugosc, problemy) do pobrania FileZilla.
//   php ../private_html/opisy-raport.php
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']));
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$BAZA = rtrim((string)$p->query("SELECT value FROM core_config_data WHERE path='web/secure/base_url' ORDER BY FIELD(scope,'stores','websites','default') LIMIT 1")->fetchColumn(), '/') . '/';
$DOM = preg_quote(preg_replace('~^https?://(www\\.)?|/.*$~', '', $BAZA), '~');
$NM = $a('name'); $DS = $a('description'); $ST = $a('status'); $VI = $a('visibility');
$rows = $p->query("SELECT e.entity_id id, TRIM(e.sku) sku,
  COALESCE((SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=1),(SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0)) nazwa,
  COALESCE((SELECT value FROM catalog_product_entity_text WHERE entity_id=e.entity_id AND attribute_id=$DS AND store_id=1),(SELECT value FROM catalog_product_entity_text WHERE entity_id=e.entity_id AND attribute_id=$DS AND store_id=0)) opis,
  (SELECT request_path FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.store_id=1 AND u.redirect_type=0 AND u.metadata IS NULL LIMIT 1) url,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan
  FROM catalog_product_entity e
  WHERE (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$ST AND store_id=0)=1
    AND (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$VI AND store_id=0) IN (2,4)")->fetchAll(PDO::FETCH_ASSOC);

$tekst = function ($h) {
    $h = preg_replace('~<(script|style)\b.*?</\1>~is', ' ', (string)$h);
    $h = preg_replace('~<(br|/p|/li|/h\d|/div)[^>]*>~i', ' ', $h);
    return trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
};
$NAZWY = [
 'brak' => 'brak opisu', 'b_krotki' => 'bardzo krotki (<150 znakow)', 'krotki' => 'krotki (150-299 znakow)',
 'duplikat' => 'ten sam opis co w innym produkcie', 'nazwa' => 'opis nie zawiera nazwy/rodzaju produktu',
 'kodowanie' => 'zepsute polskie znaki (Ä, Å, Ã...)', 'angielski' => 'opis po angielsku', 'sciana' => 'dlugi tekst bez akapitow/naglowkow/listy',
 'h1' => 'naglowek H1 w opisie (drugi H1 na stronie)', 'style' => 'stare formatowanie (font, style=, kolory)', 'puste' => 'puste akapity/znaczniki',
 'linki' => 'linki do obcych stron', 'rodzaj' => 'opis mowi o innym rodzaju wyrobu niz nazwa', 'omnibus' => 'dopisek o najnizszej cenie z 30 dni', 'ai' => 'ogolnikowy tekst AI (Odkryj/Przedstawiamy/symbol)', 'pagebuilder' => 'opis w Page Builderze', 'caps' => 'duzo WIELKICH LITER',
];
$st = array_fill_keys(array_keys($NAZWY), 0); $grupy = []; $wyniki = []; $dl = [];
foreach ($rows as $r) $grupy[md5(mb_strtolower($tekst($r['opis'])))][] = $r['id'];
foreach ($rows as $r) {
    $h = (string)$r['opis']; $t = $tekst($h); $len = mb_strlen($t); $dl[] = $len; $pr = [];
    if ($len == 0) $pr[] = 'brak';
    elseif ($len < 150) $pr[] = 'b_krotki';
    elseif ($len < 300) $pr[] = 'krotki';
    if ($len > 0 && count($grupy[md5(mb_strtolower($t))]) > 1) $pr[] = 'duplikat';
    $slowa = array_filter(preg_split('~[^\p{L}]+~u', mb_strtolower((string)$r['nazwa'])), fn($w) => mb_strlen($w) >= 5 && !in_array($w, ['srebrny', 'srebrna', 'srebrne', 'srebra', 'złoty', 'złota', 'złote', 'złota', 'próby', 'gram', 'sztuki', 'sztuk', 'komplet', 'zestaw']));
    if ($len > 0 && $slowa && !array_filter($slowa, fn($w) => mb_stripos($t, mb_substr($w, 0, max(5, mb_strlen($w) - 2))) !== false)) $pr[] = 'nazwa';
    if (preg_match('~Ã[\x{0080}-\x{00BF}\x{2018}-\x{203A}³]|Ä[\x{0080}-\x{00BF}\x{2018}-\x{203A}…™‡]|Å[\x{0080}-\x{00BF}\x{2018}-\x{203A}¼º»„›]|â€~u', $t)) $pr[] = 'kodowanie';
    $en = preg_match_all('~\b(the|with|and|for|this|silver|made|from|your)\b~i', $t); $pl = preg_match_all('~\b(i|w|z|na|do|ze|jest|się|oraz)\b~iu', $t);
    if ($len > 80 && $en > 4 && $en > $pl) $pr[] = 'angielski';
    if ($len > 600 && !preg_match('~<(p|h2|h3|h4|ul|ol|br)\b~i', $h)) $pr[] = 'sciana';
    if (preg_match('~<h1\b~i', $h)) $pr[] = 'h1';
    if (preg_match('~<font\b|style\s*=\s*["\'][^"\']*(font-family|font-size|color)~i', $h)) $pr[] = 'style';
    if (preg_match('~<(p|span|div|strong)[^>]*>(\s|&nbsp;|<br\s*/?>)*</\1>~i', $h)) $pr[] = 'puste';
    if (preg_match_all('~href=["\']https?://(?!(www\.)?' . $DOM . ')~i', $h)) $pr[] = 'linki';
    if (strpos($h, 'data-content-type=') !== false) $pr[] = 'pagebuilder';
    $RZ = ['obrącz' => 'obrącz', 'sygnet' => 'sygnet', 'pierścion' => 'pierścion', 'kolczyk' => 'kolczyk', 'łańcusz' => 'łańcusz', 'bransolet' => 'bransolet', 'naszyjnik' => 'naszyjnik|kolia', 'medalik' => 'medalik', 'krzyż' => 'krzyż', 'zawiesz' => 'zawiesz|przywiesz|literk|wisior', 'zegar' => 'zegar', 'ramk' => 'ramk', 'cukiernic' => 'cukiernic', 'kubek' => 'kub(ek|ka|ki)'];
    $wl = null; foreach ($RZ as $k => $w) if (preg_match("~$w~iu", (string)$r['nazwa'])) { $wl = $w; break; }
    if ($wl && $len > 0 && !preg_match("~$wl~iu", $t)) { $inne = array_filter($RZ, fn($w) => $w !== $wl && preg_match("~(^|\\s)\\p{L}*($w)~iu", mb_substr($t, 0, 400))); if ($inne) $pr[] = 'rodzaj'; }
    if (preg_match('~najni(ż|z)sza cena z ostatnich 30~iu', $t)) $pr[] = 'omnibus';
    if (preg_match_all('~\\b(Odkryj|Przedstawiamy|Daj się oczarować|symbolem|symbolicznym|nie tylko materiał)\\b~iu', $t) >= 2) $pr[] = 'ai';
    if ($len > 50 && preg_match_all('~\p{Lu}~u', $t) > 0.4 * preg_match_all('~\p{L}~u', $t)) $pr[] = 'caps';
    foreach ($pr as $x) $st[$x]++;
    $wyniki[] = [$r['sku'], $r['nazwa'], $BAZA . $r['url'], $len, (float)$r['stan'] > 0 ? 'tak' : 'nie', implode(', ', array_map(fn($x) => $NAZWY[$x], $pr))];
}
sort($dl); $n = count($dl);
echo "Sprawdzono wlaczonych i widocznych produktow: $n | mediana dlugosci opisu: " . ($n ? $dl[intdiv($n, 2)] : 0) . " znakow\n\n";
$bez = count(array_filter($wyniki, fn($w) => $w[5] === '')); echo "Bez zastrzezen: $bez\n";
foreach ($NAZWY as $k => $v) if ($st[$k]) echo str_pad($v, 48) . $st[$k] . "\n";
$dupG = array_filter($grupy, fn($g) => count($g) > 1); echo "\nGrup produktow z identycznym opisem: " . count($dupG) . " (najwieksza: " . ($dupG ? max(array_map('count', $dupG)) : 0) . " produktow)\n";
@mkdir('var/log', 0775, true);
$f = fopen('var/log/opisy-raport.csv', 'w'); fwrite($f, "\xEF\xBB\xBF"); fputcsv($f, ['sku', 'nazwa', 'adres', 'dlugosc_opisu', 'na_stanie', 'problemy'], ';');
usort($wyniki, fn($x, $y) => substr_count($y[5], ',') <=> substr_count($x[5], ',') ?: $x[3] <=> $y[3]);
foreach ($wyniki as $w) fputcsv($f, $w, ';'); fclose($f);
echo "\nPelna lista: var/log/opisy-raport.csv (pobierz FileZilla: public_html/var/log)\n";
