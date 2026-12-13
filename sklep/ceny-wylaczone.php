<?php
// ceny-wylaczone.php - patery: nowe ceny dla WYLACZONYCH produktow Zaramella z marza ponizej 30% (wg cennika Zaramella B2B, marza 30% od ceny sprzedazy + VAT).
//   php ../private_html/ceny-wylaczone.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/ceny-wylaczone.php tak      -> zapis + kopia JSON w private_html + odswiezenie stron tych produktow
//   php ../private_html/ceny-wylaczone.php cofnij   -> przywraca ceny z ostatniej kopii
$CENY = ['00128-11' => 22672, '00130-11' => 22672, '00152-10' => 16823, '00152-11' => 19704, '00152-7' => 10494, '00152-9' => 13658, '00157-1' => 1685, '00161-1' => 2669, '00161-10' => 14375, '00161-12' => 20743, '00161-2' => 3063, '00161-4' => 4047, '00161-5' => 5157, '00161-6' => 6739, '00161-7' => 8313, '00161-8' => 10407, '00161-9' => 12352, '00247-2B' => 725, '00350-10' => 20909, '00350-9' => 19964, '00352-10' => 21334, '00352-9' => 19964, '00429-3' => 18893, '00429-5' => 26049, '00444-1' => 9415, '00600-6' => 25403, '00626-10' => 10171, '00626-12' => 14816, '00626-3' => 2827, '00626-4' => 3126, '00626-5' => 4078, '00626-6' => 4921, '00626-7' => 6007, '00626-8' => 7377, '00636-5' => 16335, '00724-1' => 2708, '00724-10' => 16854, '00724-4' => 4181, '00724-9' => 12281, '00755-2B' => 21436, '00755-3B' => 30166, '00807-1' => 22924, '00807-2' => 28985, '00808-2' => 24593, '00814-1-IM' => 24884, '00814-2-IM' => 36558, '01008-1B' => 21932, '01150-3B' => 10974, '01556-1BBL' => 24341, '01724-3' => 10651, '01841-1' => 11509, '02819T-16' => 1134, '02819T-18' => 1473, '02820T-13' => 898, '04513-R' => 19248, '04517-L' => 19373, '04522-RM' => 24703, '04525-RM' => 26962, '04539-BD' => 5684, '04549-1F' => 21200, '04549-2' => 23955, '04549-2F' => 26136, '04563-1M' => 22766, '04564-1' => 20853, '04585-1' => 23979, '04588-1-PO' => 20531, '04597-1SG' => 24404, '04598-1' => 25018, '04598-2' => 29088, '04599-PO' => 24049, '04677-1' => 22325, '04763-1PO' => 23829, '04805-2FB' => 22861, '04806-4' => 22231, '04862-1' => 567, '04862-2' => 1008, '04862-3' => 2126, '04865-1L' => 25671, '04955-1M' => 19657, '04955-2M' => 23491, '04955-3M' => 30135, '1284-1' => 6337, '1808-2' => 10478, '1964-08' => 31685, '1964-C8' => 11061, '1964-T8' => 11596, '290001Z-FB' => 19964, '3320-1' => 21735, '3477-1' => 2732, '3477-2' => 5952, '3477-3' => 4196, '93180' => 2102, '93182' => 4188, '93328' => 1354, '93330' => 2472, '93380' => 2338, '93388' => 3748, 'AJ-FL0010' => 25238, 'AJ-FL0010-H-S' => 17697, 'AJ-FL0010-PO' => 37251, 'AJ-FL0010A-ST' => 14516, 'AJ-FL0010E-PO' => 36975, 'AJ-FL0104' => 6086, 'AJ-FL0154' => 15729, 'AJ-FL0170' => 26080, 'AJ-Z0001' => 1811, 'AJ-Z0001-SB' => 1811, 'AJ-Z0002-SB' => 1811, 'AJ-Z0005-SB' => 1811, 'AJ-Z0009' => 1811, 'AJ-Z0009-SB' => 1811, 'AJ-Z0010' => 1811, 'AJ-Z0010-SB' => 1811, 'AJ-Z0011-R' => 1811, 'AJ-Z0011-R-SB' => 1811, 'AJ-Z0012' => 1811, 'AJ-Z0012-SB' => 1811, 'FQ-Z101-BA' => 2126, 'FQ-Z101-BL' => 2126, 'FQ-Z101-CC' => 2126, 'FQ-Z101-CD' => 2126, 'FQ-Z101-DN' => 2126, 'FQ-Z101-FL' => 2126, 'FQ-Z101-IM' => 2126, 'FQ-Z101-ME' => 2260, 'FQ-Z101-MZ' => 2126, 'FQ-Z101-OT' => 2126, 'FQ-Z101-RA' => 2197, 'FQ-Z101-SP' => 2055, 'FQ-Z101-SV' => 2197, 'K230307-6B' => 43155, 'MB0081D' => 552, 'MO-VZ0016A' => 489];
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$PR = $a('price'); $SP = $a('special_price'); $NM = $a('name');
$kat = __DIR__;
if ($cofnij) {
    $pl = glob("$kat/ceny-wylaczone-*.json"); rsort($pl); if (!$pl) exit("Brak kopii do cofniecia\n");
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
if ($tak) { $f = "$kat/ceny-wylaczone-" . date('Ymd-His') . ".json"; file_put_contents($f, json_encode($kop, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); echo "Kopia: " . basename($f) . "\n"; }
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
$act = $om->get(\Magento\Catalog\Model\Product\Action::class);
foreach ($nowe as $id => $cena) $act->updateAttributes([(int)$id], ['price' => $cena], 0);
$om->get(\Magento\Catalog\Model\Indexer\Product\Price\Processor::class)->reindexList(array_map('intval', array_keys($nowe)));
$tagi = array_map(fn($id) => 'cat_p_' . (int)$id, array_keys($nowe));
$om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($tagi); $om->get(\Magento\Framework\App\CacheInterface::class)->clean($tagi);
echo date('Y-m-d H:i') . " ZAPISANO ceny " . count($nowe) . " produktow i odswiezono ich strony\n";
