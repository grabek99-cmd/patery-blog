<?php
// anomalie-super.php - przeglad podejrzanych danych produktow w superpromocji (TYLKO ODCZYT).
// Uruchamiane w public_html superpromocji: php ../private_html/anomalie-super.php
// Wynik: podsumowanie na ekranie + pelna lista w var/log/anomalie.txt
$MAKS = 12; // ile przykladow na ekranie na kazda grupe
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$id = function ($k) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(); };
$xml = []; $wyk = (string)@file_get_contents('var/rodium/wykluczone.txt');
if (is_file('app/code/Hurtownia/Rodium/Model/Feed/Parser.php') && is_file('var/rodium/products.xml')) {
    require 'app/code/Hurtownia/Rodium/Model/Feed/Parser.php';
    foreach ((new Hurtownia\Rodium\Model\Feed\Parser)->parse(file_get_contents('var/rodium/products.xml')) as $nr => $r) $xml['ROD-' . ($r['nr_kat'] ?? $nr)] = $r;
}
$num = fn($v) => (float)str_replace(',', '.', (string)$v);
$sql = "SELECT e.entity_id, e.sku,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=" . $id('name') . " AND store_id=0) nazwa,
  (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=" . $id('status') . " AND store_id=0) status,
  (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=" . $id('visibility') . " AND store_id=0) widocznosc,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=" . $id('price') . " AND store_id=0) cena,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=" . $id('special_price') . " AND store_id=0) sp,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=" . $id('weight') . " AND store_id=0) waga,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=" . $id('image') . " AND store_id=0) zdjecie,
  (SELECT COUNT(*) FROM catalog_category_product cp WHERE cp.product_id=e.entity_id) kategorie,
  (SELECT COUNT(*) FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.redirect_type=0) adresy,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan
  FROM catalog_product_entity e";
$g = []; $dodaj = function ($grupa, $linia) use (&$g) { $g[$grupa][] = $linia; };
$wszystkie = 0; $sprzedawane = 0;
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    $wszystkie++;
    $wl = (int)$r['status'] === 1; $stan = (float)$r['stan']; $cena = (float)$r['cena']; $waga = (float)$r['waga'];
    $opis = "{$r['sku']} | " . mb_substr((string)$r['nazwa'], 0, 45) . " | cena " . round($cena, 2) . " | waga " . ($waga ?: '-') . " | stan $stan";
    if (!$wl) continue;
    if ($stan > 0) $sprzedawane++;
    $zloto = preg_match('~z[łl]ot|585|750|333~iu', (string)$r['nazwa']) && !preg_match('~zegar|srebr|posrebr|pozłac|pozlac~iu', (string)$r['nazwa']);
    // 1. cena
    if ($cena <= 0) $dodaj('01 Wlaczony produkt bez ceny (0 zl)', $opis);
    elseif ($stan > 0 && $cena < 50) $dodaj('02 Na stanie, cena ponizej 50 zl', $opis);
    if ($r['sp'] !== null && (float)$r['sp'] >= $cena && $cena > 0) $dodaj('03 Cena promocyjna wyzsza lub rowna cenie regularnej', $opis . ' | promo ' . round((float)$r['sp'], 2));
    if ($r['sp'] !== null && (float)$r['sp'] > 0 && (float)$r['sp'] < $cena * 0.5) $dodaj('04 Cena promocyjna nizsza niz polowa ceny', $opis . ' | promo ' . round((float)$r['sp'], 2));
    // 2. waga i cena za gram (zloto, na stanie)
    if ($stan > 0 && $zloto && $waga <= 0) $dodaj('05 Zloty wyrob na stanie bez wagi', $opis);
    if ($stan > 0 && $zloto && $waga > 0 && $cena / $waga > 2500 && !preg_match('~brylant|diament~iu', (string)$r['nazwa'])) $dodaj('06 Zloty wyrob (bez brylantow) powyzej 2500 zl/g - mozliwa zla waga lub cena', $opis . ' | ' . round($cena / $waga) . ' zl/g');
    if ($stan > 0 && $zloto && $waga > 60) $dodaj('07 Waga powyzej 60 g - sprawdz (gramy czy kg?)', $opis);
    // 3. widocznosc
    if ($stan > 0 && (empty($r['zdjecie']) || $r['zdjecie'] === 'no_selection')) $dodaj('08 Na stanie bez zdjecia glownego', $opis);
    if ($stan > 0 && (int)$r['kategorie'] === 0) $dodaj('09 Na stanie bez zadnej kategorii', $opis);
    if ($stan > 0 && (int)$r['widocznosc'] === 1) $dodaj('10 Na stanie, ale niewidoczny pojedynczo (Not Visible Individually)', $opis);
    if ($stan > 0 && (int)$r['adresy'] === 0 && (int)$r['widocznosc'] > 1) $dodaj('11 Na stanie bez adresu URL strony', $opis);
    // 4. zgodnosc z Rodium
    if (strpos($r['sku'], 'ROD-') === 0 && $xml) {
        $x = $xml[$r['sku']] ?? null; $wykl = (bool)preg_match('/^' . preg_quote($r['sku'], '/') . '([^0-9]|$)/m', $wyk);
        if (!$x) { if ($stan > 0) $dodaj('12 ROD- na stanie, ale brak w XML Rodium', $opis); continue; }
        $cm = round($num($x['cena'] ?? 0) / 0.7 * 1.23); $nx = $num($x['na_stanie'] ?? 0);
        if (!$wykl && $cm > 0 && abs($cena - $cm) > 2) $dodaj('13 Cena inna niz wyliczona z XML Rodium', $opis . " | z XML $cm zl");
        if (!$wykl && $stan > 0 && $nx <= 0) $dodaj('14 Na stanie w sklepie, a w Rodium stan 0', $opis);
        $mx = $num($x['masa'] ?? 0); if ($stan > 0 && $mx > 0 && $waga > 0 && abs($mx - $waga) / $mx > 0.1) $dodaj('15 Waga w sklepie inna niz w Rodium (>10%)', $opis . " | Rodium $mx g");
    }
}
// 5. zdublowane nazwy wsrod wlaczonych
$dup = $p->query("SELECT v.value, COUNT(*) n, GROUP_CONCAT(e.sku ORDER BY e.sku SEPARATOR ', ') s FROM catalog_product_entity_varchar v JOIN catalog_product_entity e ON e.entity_id=v.entity_id
  JOIN catalog_product_entity_int st ON st.entity_id=e.entity_id AND st.attribute_id=" . $id('status') . " AND st.store_id=0 AND st.value=1
  WHERE v.attribute_id=" . $id('name') . " AND v.store_id=0 GROUP BY v.value HAVING n>1 ORDER BY n DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($dup as $d) $dodaj('16 Ta sama nazwa u kilku wlaczonych produktow', "{$d['n']}x | " . mb_substr($d['value'], 0, 50) . " | " . mb_substr($d['s'], 0, 80));
ksort($g);
$out = "Produktow: $wszystkie | wlaczonych na stanie: $sprzedawane | XML Rodium: " . count($xml) . " pozycji\n\n";
$plik = $out;
foreach ($g as $k => $l) {
    $out .= "== $k: " . count($l) . "\n"; foreach (array_slice($l, 0, $MAKS) as $x) $out .= "   $x\n"; if (count($l) > $MAKS) $out .= "   ... (+" . (count($l) - $MAKS) . " w pliku)\n";
    $plik .= "== $k: " . count($l) . "\n" . implode("\n", $l) . "\n\n";
}
if (!$g) $out .= "Nie znaleziono anomalii.\n";
file_put_contents('var/log/anomalie.txt', $plik);
echo $out . "\nPelna lista: var/log/anomalie.txt\n";
