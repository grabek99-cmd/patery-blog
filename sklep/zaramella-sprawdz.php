<?php
// zaramella-sprawdz.php - patery: tylko odczyt. Sprawdza nowe produkty Zaramella: czy sa w sklepie, wlaczone, widoczne, maja adres, zdjecie,
// "na zamowienie" (zamowienia oczekujace) i czy trafily do pliku Google pub/merchant-patery.txt.
$pl = glob(__DIR__ . '/zaramella-nowe-*.json'); usort($pl, fn($a, $b) => filemtime($b) <=> filemtime($a));
if (!$pl) exit("Brak pliku danych zaramella-nowe-*.json\n");
$skus = array_column(json_decode(file_get_contents($pl[0]), true)['produkty'], 'sku');
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$ST = $a('status'); $VI = $a('visibility'); $IM = $a('image');
$feed = []; if (is_file('pub/merchant-patery.txt')) foreach (file('pub/merchant-patery.txt') as $i => $l) if ($i) { $k = explode("\t", $l); $feed[$k[0]] = $k[6] ?? ''; }
$in = implode(',', array_map([$p, 'quote'], $skus));
$rows = $p->query("SELECT e.entity_id id, TRIM(e.sku) sku,
  (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$ST AND store_id=0) st,
  (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$VI AND store_id=0) vi,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$IM AND store_id=0) img,
  (SELECT COUNT(*) FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.store_id=1 AND u.redirect_type=0 AND u.metadata IS NULL) url,
  (SELECT CONCAT(use_config_backorders, '/', backorders, '/', is_in_stock) FROM cataloginventory_stock_item si WHERE si.product_id=e.entity_id LIMIT 1) bo,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan
  FROM catalog_product_entity e WHERE TRIM(e.sku) IN ($in)")->fetchAll(PDO::FETCH_ASSOC);
$s = ['w_pliku_danych' => count($skus), 'w_sklepie' => count($rows), 'wylaczone' => 0, 'niewidoczne' => 0, 'bez_zdjecia' => 0, 'bez_adresu' => 0, 'bez_zamowien_oczek' => 0, 'stan>0' => 0, 'w_pliku_google' => 0];
$dost = []; $przyk = [];
foreach ($rows as $r) {
    if ($r['st'] != 1) $s['wylaczone']++; if ($r['vi'] != 4) $s['niewidoczne']++; if (!$r['img'] || $r['img'] === 'no_selection') $s['bez_zdjecia']++;
    if (!$r['url']) $s['bez_adresu']++; if ($r['bo'] !== '0/1/1') $s['bez_zamowien_oczek']++; if ((float)$r['stan'] > 0) $s['stan>0']++;
    if (isset($feed[$r['id']])) { $s['w_pliku_google']++; $dost[$feed[$r['id']]] = ($dost[$feed[$r['id']]] ?? 0) + 1; }
    elseif (count($przyk) < 8) $przyk[] = "{$r['sku']} (ID {$r['id']}): status {$r['st']}, widocznosc {$r['vi']}, adres {$r['url']}, zdjecie " . ($r['img'] ? 'tak' : 'nie') . ", zamowienia {$r['bo']}, stan {$r['stan']}";
}
foreach ($s as $k => $v) echo str_pad($k, 22) . $v . "\n";
echo "Dostepnosc w pliku Google: " . json_encode($dost) . "\n";
if ($przyk) echo "Przyklady nowych produktow, ktorych NIE MA w pliku Google:\n  " . implode("\n  ", $przyk) . "\n";
