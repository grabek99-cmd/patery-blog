<?php
// kategoria-zdjecia-sprawdz.php - TYLKO ODCZYT: dla produktow z kategorii (z podkategoriami) pokazuje wspolne zdjecia
// (te same pliki w wielu produktach), ktore produkty ich nie maja, i czy maja pole tabliczki/graweru.
//   php ../private_html/kategoria-zdjecia-sprawdz.php            -> lista kategorii z "prezent" lub "dziec" w nazwie
//   php ../private_html/kategoria-zdjecia-sprawdz.php 12         -> raport dla kategorii 12
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$aid = fn($k, $t) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=$t")->fetchColumn();
$NC = $aid('name', 3); $NP = $aid('name', 4); $ST = $aid('status', 4);
if (empty($args[0])) {
    foreach ($p->query("SELECT c.entity_id, c.path, v.value, (SELECT COUNT(*) FROM catalog_category_product cp WHERE cp.category_id=c.entity_id) ile FROM catalog_category_entity c JOIN catalog_category_entity_varchar v ON v.entity_id=c.entity_id AND v.attribute_id=$NC AND v.store_id=0 WHERE v.value LIKE '%prezent%' OR v.value LIKE '%dziec%' OR v.value LIKE '%chrzest%' ORDER BY c.path") as $r)
        echo str_pad($r['entity_id'], 6) . "| " . str_pad($r['ile'], 5) . "| {$r['value']} | {$r['path']}\n";
    exit("\nUruchom: php ../private_html/kategoria-zdjecia-sprawdz.php ID\n");
}
$k = (int)$args[0];
$ids = $p->query("SELECT entity_id FROM catalog_category_entity WHERE entity_id=$k OR path LIKE '%/$k/%'")->fetchAll(PDO::FETCH_COLUMN);
$prod = $p->query("SELECT DISTINCT e.entity_id, e.sku, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NP AND store_id=0) n,
   (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$ST AND store_id=0) st,
   (SELECT GROUP_CONCAT(DISTINCT t.title SEPARATOR ' / ') FROM catalog_product_option o JOIN catalog_product_option_title t ON t.option_id=o.option_id AND t.store_id=0 WHERE o.product_id=e.entity_id AND (t.title LIKE '%abliczk%' OR t.title LIKE '%rawer%' OR t.title LIKE '%czcion%')) opcja
  FROM catalog_category_product cp JOIN catalog_product_entity e ON e.entity_id=cp.product_id WHERE cp.category_id IN (" . implode(',', $ids) . ") ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$wl = array_filter($prod, fn($r) => (int)$r['st'] === 1);
echo "Kategoria $k (z podkategoriami: " . count($ids) . "): produktow " . count($prod) . ", wlaczonych " . count($wl) . "\n\n";
$gal = []; foreach ($p->query("SELECT t.entity_id, g.value FROM catalog_product_entity_media_gallery_value_to_entity t JOIN catalog_product_entity_media_gallery g ON g.value_id=t.value_id WHERE t.entity_id IN (" . (implode(',', array_column($wl, 'entity_id')) ?: 0) . ")") as $r) $gal[$r['entity_id']][basename($r['value'])] = 1;
$ile = []; foreach ($gal as $pl) foreach ($pl as $f => $_) $ile[$f] = ($ile[$f] ?? 0) + 1;
arsort($ile); $wsp = array_filter($ile, fn($n) => $n >= 3);
echo "== Wspolne zdjecia (ten sam plik w co najmniej 3 wlaczonych produktach):\n";
foreach (array_slice($wsp, 0, 20, true) as $f => $n) echo "  $n / " . count($wl) . " | $f\n";
echo "\n== Wlaczone produkty BEZ najczestszych wspolnych zdjec:\n";
foreach (array_slice(array_keys($wsp), 0, 4) as $f) {
    $brak = array_filter($wl, fn($r) => empty($gal[$r['entity_id']][$f]));
    echo "  -- $f: brakuje w " . count($brak) . "\n"; foreach (array_slice($brak, 0, 8) as $r) echo "       {$r['sku']} | " . mb_substr((string)$r['n'], 0, 55) . "\n";
}
$bezOp = array_filter($wl, fn($r) => !$r['opcja']);
echo "\n== Wlaczone bez pola tabliczki/graweru: " . count($bezOp) . "\n"; foreach (array_slice($bezOp, 0, 15) as $r) echo "   {$r['sku']} | " . mb_substr((string)$r['n'], 0, 60) . "\n";
$op = []; foreach ($wl as $r) if ($r['opcja']) $op[$r['opcja']] = ($op[$r['opcja']] ?? 0) + 1; arsort($op);
echo "\n== Nazwy pol tabliczki/graweru:\n"; foreach ($op as $t => $n) echo "   $n | $t\n";
