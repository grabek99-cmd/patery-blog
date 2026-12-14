<?php
// produkt-dane.php - TYLKO ODCZYT (dowolny sklep). Wypisuje wszystkie atrybuty produktow (z nazwami opcji) do var/log/produkt-dane.txt.
//   php ../private_html/produkt-dane.php ROD-5233,ROD-54475,ROD-44012
//   php ../private_html/produkt-dane.php losowe=12 prefiks=ROD     -> 12 losowych produktow o SKU zaczynajacym sie od ROD
$arg = implode(' ', array_slice($argv, 1)); $los = 0; $pref = '';
if (preg_match('~losowe=(\d+)~', $arg, $m)) $los = (int)$m[1];
if (preg_match('~prefiks=([A-Za-z0-9-]+)~', $arg, $m)) $pref = $m[1];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($los) $skus = $p->query("SELECT TRIM(sku) FROM catalog_product_entity WHERE sku LIKE " . $p->quote($pref . '%') . " ORDER BY RAND() LIMIT $los")->fetchAll(PDO::FETCH_COLUMN);
else $skus = array_filter(array_map('trim', explode(',', preg_replace('~[^A-Za-z0-9,._/-]~', '', $arg))));
$opt = []; foreach ($p->query("SELECT option_id, value FROM eav_attribute_option_value WHERE store_id=0") as $r) $opt[$r[0]] = $r[1];
$typ = []; foreach ($p->query("SELECT attribute_id, frontend_input FROM eav_attribute WHERE entity_type_id=4") as $r) $typ[$r[0]] = $r[1];
$kn = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=3")->fetchColumn();
$out = '';
foreach ($skus as $s) {
    $e = $p->query("SELECT entity_id FROM catalog_product_entity WHERE TRIM(sku)=" . $p->quote($s))->fetchColumn(); if (!$e) { $out .= "### $s BRAK\n\n"; continue; }
    $out .= "### $s (ID $e)\n";
    foreach (['varchar', 'text', 'decimal', 'int'] as $t)
        foreach ($p->query("SELECT a.attribute_id id, a.attribute_code k, v.store_id s, v.value v FROM catalog_product_entity_$t v JOIN eav_attribute a ON a.attribute_id=v.attribute_id WHERE v.entity_id=$e AND v.value IS NOT NULL AND v.value<>'' AND v.store_id IN (0,1) ORDER BY a.attribute_code", PDO::FETCH_ASSOC) as $r) {
            $v = (string)$r['v'];
            if (in_array($typ[$r['id']] ?? '', ['select', 'multiselect'], true)) $v = implode(', ', array_map(fn($x) => $opt[$x] ?? $x, explode(',', $v))) . " [$v]";
            $out .= "  {$r['k']}[{$r['s']}]: " . mb_substr(trim(preg_replace('~\s+~u', ' ', $t === 'text' ? strip_tags(str_replace(['</p>', '<br>', '</li>'], ' | ', $v)) : $v)), 0, 1500) . "\n";
        }
    $out .= "  KATEGORIE: " . $p->query("SELECT GROUP_CONCAT(v.value SEPARATOR ' / ') FROM catalog_category_product cp JOIN catalog_category_entity_varchar v ON v.entity_id=cp.category_id AND v.attribute_id=$kn AND v.store_id=0 WHERE cp.product_id=$e")->fetchColumn() . "\n\n";
}
@mkdir('var/log', 0775, true); file_put_contents('var/log/produkt-dane.txt', $out);
echo "Zapisano var/log/produkt-dane.txt (" . count($skus) . " produktow)\n";
