<?php
// meta-krotkie.php - usuwa ZA KROTKIE (1-99 znakow) opisy meta produktow, zeby w ich miejsce
// wszedl opis z szablonu Swissup SEO Templates. Dluzsze opisy zostaja bez zmian.
// Uruchamiane w public_html sklepu: php ../private_html/meta-krotkie.php [tak]
// Bez "tak" tylko podglad. Z "tak" najpierw zapisuje kopie usuwanych opisow do ../private_html/meta-krotkie-kopia-DATA.json
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if (($argv[1] ?? '') === 'przywroc') {
    $k = json_decode(file_get_contents($argv[2]), true); $ins = $p->prepare('INSERT IGNORE INTO catalog_product_entity_varchar (value_id, attribute_id, store_id, entity_id, value) VALUES (?,?,?,?,?)');
    $at = $p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='meta_description'")->fetchColumn();
    foreach ($k as $r) { $ins->execute([$r['value_id'], $at, $r['store_id'], $r['entity_id'], $r['value']]); }
    echo 'Przywrocono ' . count($k) . " opisow.\n"; return;
}
$a = $p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='meta_description'")->fetchColumn();
$w = $p->query("SELECT value_id, entity_id, store_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$a AND store_id=0 AND CHAR_LENGTH(TRIM(value)) BETWEEN 1 AND 99")->fetchAll(PDO::FETCH_ASSOC);
$ile = []; foreach ($w as $r) { $ile[$r['store_id']] = ($ile[$r['store_id']] ?? 0) + 1; }
echo 'Krotkich opisow: ' . count($w) . ' (wg widoku sklepu: ' . json_encode($ile) . ")\n";
foreach (array_slice($w, 0, 3) as $r) { echo ' przyklad: ' . $r['value'] . "\n"; }
if (($argv[1] ?? '') !== 'tak') { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby usunac (z kopia).\n"; return; }
$plik = dirname(getcwd()) . '/private_html/meta-krotkie-kopia-' . date('Ymd-His') . '.json';
file_put_contents($plik, json_encode($w, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); chmod($plik, 0600);
$p->beginTransaction();
$del = $p->prepare('DELETE FROM catalog_product_entity_varchar WHERE value_id=?');
foreach ($w as $r) { $del->execute([$r['value_id']]); }
$p->commit();
echo 'Usunieto ' . count($w) . " krotkich opisow. Kopia: $plik\n";
echo "Przywrocenie w razie potrzeby: php ../private_html/meta-krotkie.php przywroc $plik\n";
