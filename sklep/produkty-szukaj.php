<?php
// produkty-szukaj.php - TYLKO ODCZYT. Szuka WLACZONYCH, widocznych produktow po slowach w nazwie i pokazuje stan, cene i adres.
//   php ../private_html/produkty-szukaj.php slowa=szampan,wiaderk,lod
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$raw = implode(' ', array_slice($argv, 1));
if (!preg_match('~slowa=([^\s]+)~u', $raw, $m)) exit("Podaj: slowa=szampan,wiaderk\n");
$slowa = array_filter(array_map('trim', explode(',', mb_strtolower($m[1]))));
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$N = $a('name'); $ST = $a('status'); $VI = $a('visibility'); $PR = $a('price');
$baza = rtrim((string)$p->query("SELECT value FROM core_config_data WHERE path='web/secure/base_url' AND scope='default'")->fetchColumn(), '/');
$w = implode(' OR ', array_map(fn($s) => 'LOWER(n.value) LIKE ' . $p->quote('%' . $s . '%'), $slowa));
$sql = "SELECT e.entity_id id, TRIM(e.sku) sku, n.value nazwa,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=$PR AND store_id=0) cena,
  (SELECT GROUP_CONCAT(CONCAT(source_code,':',ROUND(quantity)) SEPARATOR ' ') FROM inventory_source_item WHERE sku=e.sku) stany,
  (SELECT request_path FROM url_rewrite WHERE entity_type='product' AND entity_id=e.entity_id AND store_id=1 AND redirect_type=0 AND metadata IS NULL LIMIT 1) url
  FROM catalog_product_entity e JOIN catalog_product_entity_varchar n ON n.entity_id=e.entity_id AND n.attribute_id=$N AND n.store_id=0
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=$ST AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id=$VI AND v.store_id=0 AND v.value IN (2,4)
  WHERE ($w) ORDER BY n.value LIMIT 80";
$r = $p->query($sql)->fetchAll(PDO::FETCH_ASSOC);
echo "Znaleziono: " . count($r) . " (max 80)\n";
foreach ($r as $x) echo "{$x['sku']} | " . ($x['stany'] ?: 'brak stanu') . " | " . ($x['cena'] ? number_format($x['cena'], 0, ',', ' ') . ' zl' : '-') . " | {$x['nazwa']} | " . ($x['url'] ? "$baza/{$x['url']}" : 'BRAK ADRESU') . "\n";
