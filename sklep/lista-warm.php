<?php
// lista-warm.php - lista adresow do szybkiego rozgrzania Varnisha (TYLKO ODCZYT bazy), z tabeli url_rewrite.
// Kolejnosc: strona glowna, strony CMS, kategorie (wlaczone), produkty wlaczone, widoczne, na stanie
// (najpierw krotkie adresy produktu, potem adresy w sciezce kategorii).
// Uruchamiane w public_html sklepu:  php ../private_html/lista-warm.php https://www.superpromocja.pl/ [store_id, domyslnie 1]
// Wynik: ../private_html/warm_urls.txt
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$baza = $argv[1] ?? (string)$p->query("SELECT value FROM core_config_data WHERE path='web/secure/base_url' AND scope='default' LIMIT 1")->fetchColumn();
if ($baza === '' || strpos($baza, '{{') !== false) exit("Podaj adres sklepu, np.: php ../private_html/lista-warm.php https://www.superpromocja.pl/\n");
$baza = rtrim($baza, '/') . '/'; $st = (int)($argv[2] ?? 1);
$id = fn($k, $t) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=$t AND attribute_code='$k'")->fetchColumn();
$ce = in_array('row_id', $p->query("DESCRIBE catalog_category_entity_int")->fetchAll(PDO::FETCH_COLUMN)) ? 'row_id' : 'entity_id';
$sql = "SELECT u.request_path, u.entity_type FROM url_rewrite u
  LEFT JOIN catalog_product_entity_int ps ON u.entity_type='product' AND ps.entity_id=u.entity_id AND ps.attribute_id=" . $id('status', 4) . " AND ps.store_id=0
  LEFT JOIN catalog_product_entity_int pv ON u.entity_type='product' AND pv.entity_id=u.entity_id AND pv.attribute_id=" . $id('visibility', 4) . " AND pv.store_id=0
  LEFT JOIN cataloginventory_stock_status ss ON u.entity_type='product' AND ss.product_id=u.entity_id AND ss.website_id=0
  LEFT JOIN catalog_category_entity_int ca ON u.entity_type='category' AND ca.$ce=u.entity_id AND ca.attribute_id=" . $id('is_active', 3) . " AND ca.store_id=0
  WHERE u.store_id=$st AND u.redirect_type=0
    AND ( u.entity_type='cms-page'
       OR (u.entity_type='category' AND COALESCE(ca.value,1)=1)
       OR (u.entity_type='product' AND ps.value=1 AND pv.value>1 AND ss.stock_status=1) )
  ORDER BY FIELD(u.entity_type,'cms-page','category','product'), (u.request_path LIKE '%/%'), u.url_rewrite_id";
$out = [$baza]; $byly = [$baza => 1]; $ile = [];
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    $u = $baza . ltrim($r['request_path'], '/'); if (isset($byly[$u])) continue;
    $byly[$u] = 1; $out[] = $u; $ile[$r['entity_type']] = ($ile[$r['entity_type']] ?? 0) + 1;
}
file_put_contents(dirname(__FILE__) . '/warm_urls.txt', implode("\n", $out) . "\n");
echo "Adresow: " . count($out) . " (CMS: " . ($ile['cms-page'] ?? 0) . ", kategorie: " . ($ile['category'] ?? 0) . ", produkty: " . ($ile['product'] ?? 0) . ") -> ../private_html/warm_urls.txt\n";
