<?php
// kat-linki.php - pokazuje fragmenty opisow kategorii z podanym tekstem i stan produktow. NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/kat-linki.php
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$aid = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=3 AND attribute_code='description'")->fetchColumn();
$an = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=3 AND attribute_code='name'")->fetchColumn();
foreach (['grzechotka-wzor-dla-chlopca', 'srebrne-komplety.html"', 'srebrne-komplety.html&quot;'] as $s) {
    echo "=== $s\n";
    $q = $p->prepare("SELECT t.entity_id, t.store_id, t.value, (SELECT value FROM catalog_category_entity_varchar n WHERE n.entity_id=t.entity_id AND n.attribute_id=$an AND n.store_id=0) nazwa FROM catalog_category_entity_text t WHERE t.attribute_id=$aid AND t.value LIKE ?");
    $q->execute(['%' . $s . '%']);
    foreach ($q as $r) {
        $off = 0;
        while (($pos = strpos($r['value'], $s, $off)) !== false) {
            echo "kategoria {$r['entity_id']} ({$r['nazwa']}), widok {$r['store_id']}:\n   ..." . str_replace("\n", ' ', substr($r['value'], max(0, $pos - 140), strlen($s) + 200)) . "...\n";
            $off = $pos + 1;
        }
    }
}
echo "=== grzechotki 'wzor dla chlopca' - stan i adresy\n";
foreach ($p->query("SELECT e.entity_id, e.sku, s.quantity, (SELECT value FROM catalog_product_entity_int i JOIN eav_attribute a ON a.attribute_id=i.attribute_id AND a.attribute_code='status' AND a.entity_type_id=4 WHERE i.entity_id=e.entity_id AND i.store_id=0) status,
  (SELECT request_path FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.store_id=1 AND u.redirect_type=0 AND u.metadata IS NULL ORDER BY LENGTH(request_path) LIMIT 1) adres
  FROM catalog_product_entity e LEFT JOIN inventory_source_item s ON s.sku=e.sku AND s.source_code='polski' WHERE e.entity_id IN (8709,8714)") as $r) {
    echo "  {$r['entity_id']} {$r['sku']}: stan polski " . (float)$r['quantity'] . " szt, status " . ($r['status'] == 1 ? 'wlaczony' : 'WYLACZONY') . ", adres /{$r['adres']}\n";
}
