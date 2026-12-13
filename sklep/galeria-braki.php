<?php
// galeria-braki.php - ukrywa w galerii zdjecia, ktorych pliku NIE MA na serwerze (szara zaslepka na stronie).
// Dotyczy wlaczonych produktow na stanie. Nie rusza zdjecia glownego. Nic nie usuwa - tylko "ukryj z galerii" (disabled=1).
// Uruchamiane w public_html:
//   php ../private_html/galeria-braki.php          -> podglad (nic nie zmienia)
//   php ../private_html/galeria-braki.php tak      -> ukrywa
//   php ../private_html/galeria-braki.php cofnij   -> przywraca z ostatniego zapisu
$arg = array_slice($argv, 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$dir = dirname(__FILE__);
$lf = in_array('row_id', $p->query("DESCRIBE catalog_product_entity_media_gallery_value")->fetchAll(PDO::FETCH_COLUMN)) ? 'row_id' : 'entity_id';

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/galeria-braki-*.json"); sort($pl);
    if (!$pl) exit("Brak pliku z kopia - nie ma czego cofac.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) {
        if ($r['bylo'] === null) $p->prepare("DELETE FROM catalog_product_entity_media_gallery_value WHERE value_id=? AND store_id=0 AND $lf=?")->execute([$r['value_id'], $r['id']]);
        else $p->prepare("UPDATE catalog_product_entity_media_gallery_value SET disabled=? WHERE value_id=? AND store_id=0 AND $lf=?")->execute([$r['bylo'], $r['value_id'], $r['id']]);
        $n++;
    }
    rename($f, $f . '.cofniete');
    exit("Przywrocono $n zdjec z " . basename($f) . "\n");
}

$sql = "SELECT e.entity_id, e.sku, t.value_id, g.value plik, v.disabled, v.record_id,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=" . $id('image') . " AND store_id=0) glowne
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.$lf=e.entity_id
  JOIN catalog_product_entity_media_gallery g ON g.value_id=t.value_id
  LEFT JOIN catalog_product_entity_media_gallery_value v ON v.value_id=t.value_id AND v.store_id=0 AND v.$lf=e.entity_id
  WHERE EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)";
$do = []; $glowne = [];
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    if ((int)$r['disabled'] === 1 || is_file('pub/media/catalog/product' . $r['plik'])) continue;
    if ($r['plik'] === $r['glowne']) { $glowne[] = "{$r['sku']}: {$r['plik']}"; continue; }
    $do[] = $r;
}
echo "Zdjec w galerii bez pliku (do ukrycia): " . count($do) . " w " . count(array_unique(array_column($do, 'sku'))) . " produktach\n";
foreach ($do as $r) echo "   {$r['sku']}: {$r['plik']}\n";
if ($glowne) echo "\nUWAGA - brak pliku ZDJECIA GLOWNEGO (nie ruszam, do recznej poprawy):\n   " . implode("\n   ", $glowne) . "\n";
if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
if (!$do) exit("Nic do zmiany.\n");
$kopia = []; $p->beginTransaction();
foreach ($do as $r) {
    if ($r['record_id'] !== null) {
        $p->prepare("UPDATE catalog_product_entity_media_gallery_value SET disabled=1 WHERE record_id=?")->execute([$r['record_id']]);
        $kopia[] = ['id' => (int)$r['entity_id'], 'value_id' => (int)$r['value_id'], 'bylo' => (int)$r['disabled']];
    } else {
        $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value (value_id, store_id, $lf, label, position, disabled) VALUES (?, 0, ?, NULL, 99, 1)")->execute([$r['value_id'], $r['entity_id']]);
        $kopia[] = ['id' => (int)$r['entity_id'], 'value_id' => (int)$r['value_id'], 'bylo' => null];
    }
}
$p->commit();
$f = "$dir/galeria-braki-" . date('Ymd-His') . '.json';
file_put_contents($f, json_encode($kopia));
echo "\nUKRYTO: " . count($kopia) . " zdjec. Kopia: " . basename($f) . "\nNa stronie widoczne po nocnym odswiezeniu (23:10).\n";
