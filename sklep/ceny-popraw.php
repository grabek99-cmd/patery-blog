<?php
// ceny-popraw.php - patery: nowe ceny dla produktow sprzedawanych ponizej kosztu (wg cennika Zaramella B2B, marza 30% od ceny sprzedazy + VAT).
//   php ../private_html/ceny-popraw.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/ceny-popraw.php tak      -> zapis + kopia JSON w private_html + odswiezenie stron tych produktow
//   php ../private_html/ceny-popraw.php cofnij   -> przywraca ceny z ostatniej kopii
$CENY = ['04812-1P' => 2197, '3469-1B' => 6857, '6115-ME' => 544, '6117-CDB' => 780, '6119-RA' => 764, '6125-SV' => 536, '6135-BBL' => 1520, '6139-BBL' => 1693, '6143-RA' => 725, '6309-BBL' => 1126, '6311-BBL' => 780, '6335-DN' => 1929, '8404-EL' => 441, '8404-OR' => 441, '8404-TR' => 441, '93323' => 1457, 'CX-FL0038' => 441, 'GI0081M' => 473, 'GI0081T' => 473, 'GI0121B' => 473, 'GI0121D' => 473, 'GI0122A-MP' => 465, 'GI0122B-MP' => 465, 'GI0122C-MP' => 465, 'GI0122D-MP' => 465, 'GI0301A' => 654, 'GI0431F' => 654, 'GI0441M' => 709, 'MB0081O' => 473, 'MB0121B' => 473, 'MM0010-4' => 977, 'MM0021-5' => 3330, 'MM0024-5' => 3330, 'MM0030-5' => 1331, 'MM0035T-3' => 3330, 'MM0049-5' => 874, 'MM0053-3' => 1063, 'MM0061-2' => 874, 'MO-Z0001' => 591, 'SA-FL0017' => 591, 'SA-FL0019A' => 945, 'SA-FL0019B' => 827, 'SA-FL0020C' => 866, 'SA-FL0026' => 504, 'SA-FL0027' => 536, 'SA-FL0030' => 504, 'SA-FL0031' => 536, 'TE-FL2006' => 240];
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$PR = $a('price'); $SP = $a('special_price'); $NM = $a('name');
$kat = __DIR__;
if ($cofnij) {
    $pl = glob("$kat/ceny-popraw-*.json"); rsort($pl); if (!$pl) exit("Brak kopii do cofniecia\n");
    $kop = json_decode(file_get_contents($pl[0]), true); $nowe = []; foreach ($kop as $id => $w) $nowe[$id] = $w['cena'];
    echo "Cofanie z pliku " . basename($pl[0]) . "\n";
} else {
    $nowe = []; $kop = [];
    foreach ($CENY as $sku => $cena) {
        $r = $p->query("SELECT e.entity_id, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) n,
            (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=$PR AND store_id=0) cena,
            (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=$SP AND store_id=0) promo
            FROM catalog_product_entity e WHERE TRIM(e.sku)=" . $p->quote($sku))->fetch(PDO::FETCH_ASSOC);
        if (!$r) { echo "  BRAK produktu $sku\n"; continue; }
        printf("  %-12s %-45s %8.2f -> %8.2f zl%s\n", $sku, mb_substr((string)$r['n'], 0, 45), $r['cena'], $cena, $r['promo'] !== null ? "  (UWAGA: ma cene promocyjna {$r['promo']} - zostaje)" : '');
        $nowe[$r['entity_id']] = $cena; $kop[$r['entity_id']] = ['sku' => $sku, 'cena' => (float)$r['cena']];
    }
}
echo "Produktow: " . count($nowe) . "\n";
if (!$tak && !$cofnij) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
if ($tak) { $f = "$kat/ceny-popraw-" . date('Ymd-His') . ".json"; file_put_contents($f, json_encode($kop, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); echo "Kopia: " . basename($f) . "\n"; }
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
$act = $om->get(\Magento\Catalog\Model\Product\Action::class);
foreach ($nowe as $id => $cena) $act->updateAttributes([(int)$id], ['price' => $cena], 0);
$om->get(\Magento\Catalog\Model\Indexer\Product\Price\Processor::class)->reindexList(array_map('intval', array_keys($nowe)));
$tagi = array_map(fn($id) => 'cat_p_' . (int)$id, array_keys($nowe));
$om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($tagi); $om->get(\Magento\Framework\App\CacheInterface::class)->clean($tagi);
echo date('Y-m-d H:i') . " ZAPISANO ceny " . count($nowe) . " produktow i odswiezono ich strony\n";
