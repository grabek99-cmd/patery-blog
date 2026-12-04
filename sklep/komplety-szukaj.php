<?php
// komplety-szukaj.php - lista produktow, ktorych nazwa pasuje do wzorca, z iloscia >= 1 w zrodle "polski" (sklep PL).
// Uruchamiane w public_html sklepu: php ../private_html/komplety-szukaj.php ['wzorzec REGEXP']
// Domyslnie szuka kompletow/zestawow sztuccow. NIC NIE ZMIENIA. Bez danych klientow.
$wz = $argv[1] ?? '(komplet|zestaw).*(sztu|element|osob|os\\.)|(sztu|element).*(komplet|zestaw)';
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$t = $p->query("SELECT entity_type_id FROM {$x}eav_entity_type WHERE entity_type_code='catalog_product'")->fetchColumn();
$a = function ($kod) use ($p, $x, $t) { $s = $p->prepare("SELECT attribute_id FROM {$x}eav_attribute WHERE attribute_code=? AND entity_type_id=?"); $s->execute([$kod, $t]); return (int)$s->fetchColumn(); };
$aN = $a('name'); $aS = $a('status'); $aP = $a('price'); $aV = $a('visibility');
$sql = "SELECT e.entity_id, e.sku,
  COALESCE(n1.value, n0.value) AS nazwa,
  COALESCE(st1.value, st0.value) AS status,
  COALESCE(v1.value, v0.value) AS widocznosc,
  pr.value AS cena, s.quantity AS ilosc,
  (SELECT request_path FROM {$x}url_rewrite u WHERE u.store_id=1 AND u.entity_type='product' AND u.entity_id=e.entity_id AND u.redirect_type=0 ORDER BY (u.metadata IS NULL) DESC, LENGTH(u.request_path) LIMIT 1) AS url
FROM {$x}catalog_product_entity e
JOIN {$x}inventory_source_item s ON s.sku=e.sku AND s.source_code='polski' AND s.quantity>=1
LEFT JOIN {$x}catalog_product_entity_varchar n0 ON n0.entity_id=e.entity_id AND n0.attribute_id=$aN AND n0.store_id=0
LEFT JOIN {$x}catalog_product_entity_varchar n1 ON n1.entity_id=e.entity_id AND n1.attribute_id=$aN AND n1.store_id=1
LEFT JOIN {$x}catalog_product_entity_int st0 ON st0.entity_id=e.entity_id AND st0.attribute_id=$aS AND st0.store_id=0
LEFT JOIN {$x}catalog_product_entity_int st1 ON st1.entity_id=e.entity_id AND st1.attribute_id=$aS AND st1.store_id=1
LEFT JOIN {$x}catalog_product_entity_int v0 ON v0.entity_id=e.entity_id AND v0.attribute_id=$aV AND v0.store_id=0
LEFT JOIN {$x}catalog_product_entity_int v1 ON v1.entity_id=e.entity_id AND v1.attribute_id=$aV AND v1.store_id=1
LEFT JOIN {$x}catalog_product_entity_decimal pr ON pr.entity_id=e.entity_id AND pr.attribute_id=$aP AND pr.store_id=0
HAVING status=1 AND widocznosc>1 AND nazwa REGEXP ? AND url IS NOT NULL
ORDER BY nazwa";
$q = $p->prepare($sql); $q->execute([$wz]);
$n = 0;
foreach ($q as $r) {
    $n++;
    echo (float)$r['ilosc'] . " szt | " . number_format((float)$r['cena'], 2, ',', '') . " zl | " . $r['nazwa'] . "\n    https://www.patery.com.pl/" . $r['url'] . "\n";
}
echo "\nZnaleziono: $n (tylko wlaczone, widoczne, ilosc >= 1 w zrodle polski)\n";
