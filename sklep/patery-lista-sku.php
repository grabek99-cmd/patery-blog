<?php
// patery-lista-sku.php - patery: lista wszystkich produktow (SKU, nazwa, cena, cena promo, stan, wlaczony) do porownan z cennikami dostawcow.
// Tylko odczyt. Zapisuje var/log/patery-lista-sku.txt (TAB).  Uruchom: php ../private_html/patery-lista-sku.php
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$N = $a('name'); $S = $a('status'); $P = $a('price');
$sql = "SELECT e.entity_id, e.sku,
 (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$N AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1) nazwa,
 (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$S AND store_id=0) wl,
 (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=$P AND store_id=0) cena,
 (SELECT MIN(final_price) FROM catalog_product_index_price WHERE entity_id=e.entity_id AND website_id=1 AND customer_group_id=0) koncowa,
 (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan,
 (SELECT request_path FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.store_id=1 AND u.redirect_type=0 AND u.metadata IS NULL LIMIT 1) url
 FROM catalog_product_entity e ORDER BY e.sku";
$f = fopen('var/log/patery-lista-sku.txt', 'w'); fwrite($f, "id\tsku\tnazwa\twlaczony\tcena\tcena_koncowa\tstan\turl\n"); $n = 0;
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    fwrite($f, implode("\t", [$r['entity_id'], $r['sku'], preg_replace('~\s+~u', ' ', (string)$r['nazwa']), $r['wl'] == 1 ? 'tak' : 'nie', $r['cena'], $r['koncowa'], (float)$r['stan'], $r['url']]) . "\n"); $n++;
}
fclose($f); echo "Zapisano var/log/patery-lista-sku.txt: $n produktow\n";
