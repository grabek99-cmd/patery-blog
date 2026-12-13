<?php
// seo-produkty.php - kontrola meta title, meta description i opisu produktow (TYLKO ODCZYT).
// Sprawdza tez ALT zdjecia glownego.
// Dotyczy wlaczonych, widocznych produktow na stanie. Dziala w kazdym sklepie Magento.
//   php ../private_html/seo-produkty.php            -> podsumowanie + przyklady
// Pelna lista (CSV, do Excela): var/log/seo-produkty.csv
$MAKS = 6;
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$sklep = (int)$p->query("SELECT store_id FROM store WHERE store_id>0 AND is_active=1 ORDER BY store_id LIMIT 1")->fetchColumn();
// wartosc z widoku sklepu, a jesli brak - domyslna
$w = fn($kod, $typ) => "(SELECT value FROM catalog_product_entity_$typ WHERE entity_id=e.entity_id AND attribute_id=" . $id($kod) . " AND store_id IN (0,$sklep) ORDER BY store_id DESC LIMIT 1)";
$sql = "SELECT e.entity_id, e.sku, e.created_at, " . $w('name', 'varchar') . " nazwa, " . $w('meta_title', 'varchar') . " mt, " . $w('meta_description', 'varchar') . " md, "
    . $w('description', 'text') . " opis, " . $w('short_description', 'text') . " krotki, " . $w('image', 'varchar') . " img,
    (SELECT gv.label FROM catalog_product_entity_media_gallery_value_to_entity t JOIN catalog_product_entity_media_gallery g ON g.value_id=t.value_id
       JOIN catalog_product_entity_media_gallery_value gv ON gv.value_id=g.value_id AND gv.store_id IN (0,$sklep)
       WHERE t.entity_id=e.entity_id AND g.value=" . $w('image', 'varchar') . " AND gv.label IS NOT NULL AND gv.label<>'' ORDER BY gv.store_id DESC LIMIT 1) alt
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id=" . $id('visibility') . " AND v.store_id=0 AND v.value>1
  WHERE EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)";
$czysty = fn($h) => trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(preg_replace('~<(style|script)[^>]*>.*?</\1>~is', ' ', (string)$h)), ENT_QUOTES, 'UTF-8')));
$dl = fn($t) => mb_strlen((string)$t);
$rows = $p->query($sql, PDO::FETCH_ASSOC)->fetchAll();
// duplikaty
$ileMt = []; $ileMd = []; $ileOp = [];
foreach ($rows as &$r) {
    $r['mt'] = trim((string)$r['mt']); $r['md'] = trim((string)$r['md']); $r['op'] = $czysty($r['opis']);
    if ($r['mt'] !== '') $ileMt[mb_strtolower($r['mt'])] = ($ileMt[mb_strtolower($r['mt'])] ?? 0) + 1;
    if ($r['md'] !== '') $ileMd[mb_strtolower($r['md'])] = ($ileMd[mb_strtolower($r['md'])] ?? 0) + 1;
    if ($r['op'] !== '') { $h = md5(mb_strtolower($r['op'])); $ileOp[$h] = ($ileOp[$h] ?? 0) + 1; $r['oph'] = $h; }
} unset($r);
$g = []; $csv = [["sku", "rok dodania", "nazwa", "problemy", "meta title", "meta description", "dlugosc opisu"]];
$lata = []; $zle = 0;
foreach ($rows as $r) {
    $pr = []; $mt = $r['mt']; $md = $r['md']; $op = $r['op']; $nz = trim((string)$r['nazwa']);
    // META TITLE (Magento bez meta title uzywa nazwy produktu)
    if ($mt === '') $pr[] = 'T1 brak meta title (uzyta sama nazwa)';
    else {
        if ($dl($mt) < 30) $pr[] = 'T2 meta title za krotki (<30 znakow)';
        if ($dl($mt) > 65) $pr[] = 'T3 meta title za dlugi (>65 znakow - Google obetnie)';
        if (mb_strtolower($mt) === mb_strtolower($nz)) $pr[] = 'T4 meta title = nazwa produktu';
        if ($ileMt[mb_strtolower($mt)] > 1) $pr[] = 'T5 meta title powtarza sie w innych produktach';
        if (preg_match('~^(ROD|REN)[- ]?\d+$|^[A-Z0-9_.\- ]{3,}$~', $mt)) $pr[] = 'T6 meta title to sam kod / wielkie litery';
    }
    // META DESCRIPTION
    if ($md === '') $pr[] = 'D1 brak meta description';
    else {
        if ($dl($md) < 70) $pr[] = 'D2 meta description za krotki (<70 znakow)';
        if ($dl($md) > 160) $pr[] = 'D3 meta description za dlugi (>160 znakow)';
        if ($ileMd[mb_strtolower($md)] > 1) $pr[] = 'D4 meta description powtarza sie w innych produktach';
        if (mb_strtolower($md) === mb_strtolower($mt) || mb_strtolower($md) === mb_strtolower($nz)) $pr[] = 'D5 meta description = tytul/nazwa';
    }
    // OPIS
    if ($op === '') $pr[] = 'O1 brak opisu';
    else {
        if ($dl($op) < 150) $pr[] = 'O2 opis bardzo krotki (<150 znakow)';
        elseif ($dl($op) < 400) $pr[] = 'O3 opis krotki (150-400 znakow)';
        if (($ileOp[$r['oph']] ?? 0) > 5) $pr[] = 'O4 ten sam opis w ponad 5 produktach';
        if (preg_match('~lorem ipsum|&lt;|\{\{|undefined|null~i', $r['opis'] ?? '')) $pr[] = 'O5 smieci w opisie (lorem, kod, znaczniki)';
    }
    // ALT ZDJECIA GLOWNEGO (etykieta zdjecia w galerii; bez niej Magento wstawia nazwe produktu)
    $alt = trim((string)$r['alt']);
    if ($r['img'] && $r['img'] !== 'no_selection') {
        if ($alt === '') $pr[] = 'A1 zdjecie glowne bez ALT (Magento wstawia nazwe produktu)';
        elseif (preg_match('~\.(jpe?g|png|webp)$|^(ROD|REN)[- ]?\d+$|^[\d_\-]+$~i', $alt) || $dl($alt) < 10) $pr[] = 'A2 ALT zdjecia glownego bez sensu (kod, nazwa pliku, za krotki)';
    }
    $rok = substr((string)$r['created_at'], 0, 4);
    $lata[$rok]['razem'] = ($lata[$rok]['razem'] ?? 0) + 1;
    if ($pr) {
        $zle++; $lata[$rok]['zle'] = ($lata[$rok]['zle'] ?? 0) + 1;
        foreach ($pr as $x) $g[$x][] = "{$r['sku']} | " . mb_substr($nz, 0, 40) . ($x[0] === 'A' ? " | ALT: " . mb_substr($alt, 0, 60) : ($x[0] === 'T' ? " | MT: " . mb_substr($mt, 0, 70) : ($x[0] === 'D' ? " | MD: " . mb_substr($md, 0, 70) : " | opis: " . $dl($op) . " zn.")));
        $csv[] = [$r['sku'], $rok, $nz, implode('; ', array_map(fn($x) => substr($x, 0, 2), $pr)), $mt, $md, $dl($op)];
    }
}
ksort($g); ksort($lata);
echo "Sprawdzono: " . count($rows) . " produktow (wlaczone, widoczne, na stanie) | z jakims problemem: $zle\n\nWedlug roku dodania (z problemem / razem):\n";
foreach ($lata as $rok => $l) printf("   %s: %d / %d\n", $rok, $l['zle'] ?? 0, $l['razem']);
echo "\n";
foreach ($g as $k => $l) {
    echo "== $k: " . count($l) . "\n";
    foreach (array_slice($l, 0, $MAKS) as $x) echo "   $x\n";
}
$f = fopen('var/log/seo-produkty.csv', 'w'); fwrite($f, "\xEF\xBB\xBF"); foreach ($csv as $r) fputcsv($f, $r, ';'); fclose($f);
echo "\nPelna lista: var/log/seo-produkty.csv\n";
