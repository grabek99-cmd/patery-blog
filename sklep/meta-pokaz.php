<?php
// meta-pokaz.php - pokazuje nazwe, meta title, meta description i opis podanych produktow (TYLKO ODCZYT).
//   php ../private_html/meta-pokaz.php SKU1 SKU2 ...
// Wynik (UTF-8): var/log/meta-pokaz.txt
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$w = fn($kod, $typ) => "(SELECT GROUP_CONCAT(CONCAT('[', store_id, '] ', value) SEPARATOR ' || ') FROM catalog_product_entity_$typ WHERE entity_id=e.entity_id AND attribute_id=" . $id($kod) . ")";
$q = $p->prepare("SELECT e.sku, " . $w('name', 'varchar') . " nazwa, " . $w('meta_title', 'varchar') . " mt, " . $w('meta_description', 'varchar') . " md, " . $w('description', 'text') . " opis, " . $w('short_description', 'text') . " krotki FROM catalog_product_entity e WHERE e.sku=?");
$out = '';
foreach (array_slice($argv, 1) as $sku) {
    $q->execute([$sku]); $r = $q->fetch(PDO::FETCH_ASSOC);
    if (!$r) { $out .= "=== $sku: NIE ZNALEZIONO\n\n"; continue; }
    $op = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags((string)$r['opis']), ENT_QUOTES, 'UTF-8')));
    $kr = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags((string)$r['krotki']), ENT_QUOTES, 'UTF-8')));
    $out .= "=== {$r['sku']}\nNAZWA: {$r['nazwa']}\nMETA TITLE: {$r['mt']}\nMETA DESC: {$r['md']}\nKROTKI OPIS: $kr\nOPIS: " . mb_substr($op, 0, 1500) . "\n\n";
}
file_put_contents('var/log/meta-pokaz.txt', $out);
echo "Zapisano: var/log/meta-pokaz.txt (" . (count($argv) - 1) . " produktow)\n";
