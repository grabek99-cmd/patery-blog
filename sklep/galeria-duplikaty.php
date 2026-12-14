<?php
// galeria-duplikaty.php - patery: szuka zdublowanych zdjec w galerii produktow (ten sam obraz = ta sama suma md5 pliku), domyslnie w produktach,
// ktore maja zdjecia pudelka na chrzest. Pokazuje tez inne zdjecia "pudelek" (po nazwie pliku), zeby ocenic recznie.
//   php ../private_html/galeria-duplikaty.php               -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/galeria-duplikaty.php tak           -> usuwa z galerii powtorzone zdjecia (zostaje pierwsze w kolejnosci galerii)
//   php ../private_html/galeria-duplikaty.php cofnij        -> przywraca
//   dopisz "wszystkie" aby sprawdzic cala galerie sklepu (dluzej)
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $wsz = in_array('wszystkie', $args, true); $cofnij = in_array('cofnij', $args, true);
$kat = __DIR__; $media = getcwd() . '/pub/media/catalog/product';
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$NM = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=4")->fetchColumn();
if ($cofnij) {
    $pl = glob("$kat/galeria-duplikaty-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $k = json_decode(file_get_contents($pl[0]), true);
    foreach ($k['vte'] as $r) $p->prepare("INSERT IGNORE INTO catalog_product_entity_media_gallery_value_to_entity (value_id, entity_id) VALUES (?,?)")->execute([$r['value_id'], $r['entity_id']]);
    foreach ($k['val'] as $r) { $kol = array_keys($r); $p->prepare("INSERT IGNORE INTO catalog_product_entity_media_gallery_value (" . implode(',', $kol) . ") VALUES (" . implode(',', array_fill(0, count($kol), '?')) . ")")->execute(array_values($r)); }
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique(array_column($k['vte'], 'entity_id')); echo "Przywrocono zdjecia w " . count($ids) . " produktach\n";
} else {
    $w = $wsz ? '' : "WHERE t.entity_id IN (SELECT t2.entity_id FROM catalog_product_entity_media_gallery g2 JOIN catalog_product_entity_media_gallery_value_to_entity t2 ON t2.value_id=g2.value_id
        WHERE g2.value LIKE '%na-chrzest%' OR g2.value LIKE '%pudel%')";
    $rows = $p->query("SELECT g.value_id, g.value plik, t.entity_id, TRIM(e.sku) sku,
        (SELECT MIN(position) FROM catalog_product_entity_media_gallery_value v WHERE v.value_id=g.value_id AND v.entity_id=t.entity_id) poz,
        (SELECT MAX(disabled) FROM catalog_product_entity_media_gallery_value v WHERE v.value_id=g.value_id AND v.entity_id=t.entity_id AND v.store_id=0) ukryte,
        (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=t.entity_id AND attribute_id=$NM AND store_id=0) nazwa
        FROM catalog_product_entity_media_gallery g JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id JOIN catalog_product_entity e ON e.entity_id=t.entity_id
        $w ORDER BY t.entity_id, poz, g.value_id")->fetchAll(PDO::FETCH_ASSOC);
    $md5 = []; $hash = function ($f) use (&$md5, $media) { if (!isset($md5[$f])) $md5[$f] = is_file($media . $f) ? md5_file($media . $f) : 'BRAK:' . $f; return $md5[$f]; };
    $prod = []; foreach ($rows as $r) $prod[$r['entity_id']][] = $r;
    $role = []; $ra = implode(',', array_map('intval', $p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code IN ('image','small_image','thumbnail','swatch_image') AND entity_type_id=4")->fetchAll(PDO::FETCH_COLUMN)));
    foreach ($p->query("SELECT entity_id, value FROM catalog_product_entity_varchar WHERE attribute_id IN ($ra)") as $x) $role[$x[0]][$x[1]] = 1;
    $usun = []; $pudla = 0; $pokaz = 0;
    foreach ($prod as $id => $lista) {
        $widz = []; $dup = [];
        foreach ($lista as $r) {
            if (preg_match('~pudel|opakow|box|etui~i', $r['plik'])) $pudla++;
            $h = $hash($r['plik']);
            if (isset($widz[$h]) && !isset($role[$id][$r['plik']])) { $dup[] = $r; $usun[] = $r; } elseif (!isset($widz[$h])) $widz[$h] = $r['plik'];
        }
        if ($dup && $pokaz < 15) { $pokaz++; echo "  {$lista[0]['sku']} " . mb_substr((string)$lista[0]['nazwa'], 0, 45) . ": " . count($lista) . " zdjec, powtorzone: " . implode(', ', array_map(fn($r) => basename($r['plik']) . " (=" . basename($widz[$hash($r['plik'])]) . ")", $dup)) . "\n"; }
    }
    echo "\nSprawdzono produktow: " . count($prod) . " | zdjec: " . count($rows) . " | produktow z powtorzonym zdjeciem: " . count(array_unique(array_column($usun, 'entity_id'))) . " | powtorzonych zdjec do usuniecia: " . count($usun) . "\n";
    if (!$tak) exit("\nPodglad - nic nie zmieniono. Usuniecie powtorzen: dopisz tak\n");
    if (!$usun) exit("Nic do zrobienia\n");
    $kop = ['vte' => [], 'val' => []];
    foreach ($usun as $r) {
        $kop['vte'][] = ['value_id' => (int)$r['value_id'], 'entity_id' => (int)$r['entity_id']];
        foreach ($p->query("SELECT * FROM catalog_product_entity_media_gallery_value WHERE value_id=" . (int)$r['value_id'] . " AND entity_id=" . (int)$r['entity_id'], PDO::FETCH_ASSOC) as $v) { unset($v['record_id']); $kop['val'][] = $v; }
    }
    file_put_contents("$kat/galeria-duplikaty-" . date('Ymd-His') . ".json", json_encode($kop, JSON_UNESCAPED_UNICODE));
    foreach ($usun as $r) {
        $p->exec("DELETE FROM catalog_product_entity_media_gallery_value WHERE value_id=" . (int)$r['value_id'] . " AND entity_id=" . (int)$r['entity_id']);
        $p->exec("DELETE FROM catalog_product_entity_media_gallery_value_to_entity WHERE value_id=" . (int)$r['value_id'] . " AND entity_id=" . (int)$r['entity_id']);
    }
    $ids = array_unique(array_map(fn($r) => (int)$r['entity_id'], $usun)); echo "Usunieto " . count($usun) . " powtorzonych zdjec z " . count($ids) . " produktow\n";
}
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$tagi = array_map(fn($i) => 'cat_p_' . (int)$i, array_values($ids));
foreach (array_chunk($tagi, 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) {} }
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
