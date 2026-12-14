<?php
// stan-zaramella.php - patery: ustawia stan 1 szt. wszystkim nowym produktom Zaramella (z pliku zaramella-nowe-*.json), zeby byly "na stanie".
//   php ../private_html/stan-zaramella.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/stan-zaramella.php tak      -> zapis + kopia JSON + przeliczenie stanow + odswiezenie stron
//   php ../private_html/stan-zaramella.php cofnij   -> przywraca poprzednie stany
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true); $STAN = 1;
$kat = __DIR__;
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$src = $p->query("SELECT source_code FROM inventory_source_item GROUP BY source_code ORDER BY COUNT(*) DESC LIMIT 1")->fetchColumn() ?: 'default';
if ($cofnij) {
    $pl = glob("$kat/stan-zaramella-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $kop = json_decode(file_get_contents($pl[0]), true);
    foreach ($kop as $r) {
        if ($r['msi'] === null) $p->prepare("DELETE FROM inventory_source_item WHERE source_code=? AND sku=?")->execute([$src, $r['sku']]);
        else $p->prepare("UPDATE inventory_source_item SET quantity=?, status=? WHERE source_code=? AND sku=?")->execute([$r['msi'][0], $r['msi'][1], $src, $r['sku']]);
        $p->prepare("UPDATE cataloginventory_stock_item SET qty=?, is_in_stock=? WHERE product_id=?")->execute([$r['qty'], $r['iis'], $r['id']]);
    }
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_column($kop, 'id'); echo "Przywrocono stany " . count($ids) . " produktow\n";
} else {
    $pl = glob("$kat/zaramella-nowe-*.json"); usort($pl, fn($a, $b) => filemtime($b) <=> filemtime($a)); if (!$pl) exit("Brak pliku zaramella-nowe-*.json\n");
    $skus = array_column(json_decode(file_get_contents($pl[0]), true)['produkty'], 'sku');
    $in = implode(',', array_map([$p, 'quote'], $skus));
    $rows = $p->query("SELECT e.entity_id id, e.sku, si.qty, si.is_in_stock iis, isi.quantity mq, isi.status ms FROM catalog_product_entity e
        LEFT JOIN cataloginventory_stock_item si ON si.product_id=e.entity_id AND si.stock_id=1
        LEFT JOIN inventory_source_item isi ON isi.sku=e.sku AND isi.source_code=" . $p->quote($src) . " WHERE TRIM(e.sku) IN ($in)")->fetchAll(PDO::FETCH_ASSOC);
    $do = array_values(array_filter($rows, fn($r) => (float)$r['qty'] < $STAN || (float)$r['mq'] < $STAN));
    echo "Zrodlo magazynu: $src | nowych produktow w sklepie: " . count($rows) . " | do ustawienia stanu $STAN: " . count($do) . "\n";
    if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
    file_put_contents("$kat/stan-zaramella-" . date('Ymd-His') . ".json", json_encode(array_map(fn($r) => ['id' => (int)$r['id'], 'sku' => $r['sku'], 'qty' => $r['qty'], 'iis' => $r['iis'], 'msi' => $r['mq'] === null ? null : [$r['mq'], $r['ms']]], $do)));
    $u1 = $p->prepare("UPDATE cataloginventory_stock_item SET qty=?, is_in_stock=1 WHERE product_id=?");
    $u2 = $p->prepare("INSERT INTO inventory_source_item (source_code, sku, quantity, status) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity), status=1");
    foreach ($do as $r) { $u1->execute([$STAN, $r['id']]); $u2->execute([$src, $r['sku'], $STAN]); }
    $ids = array_map(fn($r) => (int)$r['id'], $do); echo "Ustawiono stan $STAN dla " . count($ids) . " produktow\n";
}
if (!$ids) exit;
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$reg = $om->get(\Magento\Framework\Indexer\IndexerRegistry::class);
foreach (['cataloginventory_stock', 'inventory', 'catalog_product_price'] as $ix) { try { $reg->get($ix)->reindexList($ids); echo "  indeks $ix OK\n"; } catch (\Throwable $e) { echo "  indeks $ix: " . $e->getMessage() . "\n"; } }
$tagi = array_map(fn($i) => 'cat_p_' . $i, $ids);
foreach (array_chunk($tagi, 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) {} usleep(200000); }
echo date('Y-m-d H:i') . " gotowe - odswiezono strony " . count($ids) . " produktow\n";
