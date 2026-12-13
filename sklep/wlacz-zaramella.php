<?php
// wlacz-zaramella.php - patery: wlacza 133 wylaczone produkty Zaramella (te, ktorym ceny-wylaczone.php ustawil marze 30%).
//   php ../private_html/wlacz-zaramella.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/wlacz-zaramella.php tak      -> wlacza + kopia JSON + przeliczenie indeksow tych produktow + odswiezenie ich stron i kategorii
//   php ../private_html/wlacz-zaramella.php cofnij   -> przywraca poprzednie statusy
$SKU = ['00128-11', '00130-11', '00152-10', '00152-11', '00152-7', '00152-9', '00157-1', '00161-1', '00161-10', '00161-12', '00161-2', '00161-4', '00161-5', '00161-6', '00161-7', '00161-8', '00161-9', '00247-2B', '00350-10', '00350-9', '00352-10', '00352-9', '00429-3', '00429-5', '00444-1', '00600-6', '00626-10', '00626-12', '00626-3', '00626-4', '00626-5', '00626-6', '00626-7', '00626-8', '00636-5', '00724-1', '00724-10', '00724-4', '00724-9', '00755-2B', '00755-3B', '00807-1', '00807-2', '00808-2', '00814-1-IM', '00814-2-IM', '01008-1B', '01150-3B', '01556-1BBL', '01724-3', '01841-1', '02819T-16', '02819T-18', '02820T-13', '04513-R', '04517-L', '04522-RM', '04525-RM', '04539-BD', '04549-1F', '04549-2', '04549-2F', '04563-1M', '04564-1', '04585-1', '04588-1-PO', '04597-1SG', '04598-1', '04598-2', '04599-PO', '04677-1', '04763-1PO', '04805-2FB', '04806-4', '04862-1', '04862-2', '04862-3', '04865-1L', '04955-1M', '04955-2M', '04955-3M', '1284-1', '1808-2', '1964-08', '1964-C8', '1964-T8', '290001Z-FB', '3320-1', '3477-1', '3477-2', '3477-3', '93180', '93182', '93328', '93330', '93380', '93388', 'AJ-FL0010', 'AJ-FL0010-H-S', 'AJ-FL0010-PO', 'AJ-FL0010A-ST', 'AJ-FL0010E-PO', 'AJ-FL0104', 'AJ-FL0154', 'AJ-FL0170', 'AJ-Z0001', 'AJ-Z0001-SB', 'AJ-Z0002-SB', 'AJ-Z0005-SB', 'AJ-Z0009', 'AJ-Z0009-SB', 'AJ-Z0010', 'AJ-Z0010-SB', 'AJ-Z0011-R', 'AJ-Z0011-R-SB', 'AJ-Z0012', 'AJ-Z0012-SB', 'FQ-Z101-BA', 'FQ-Z101-BL', 'FQ-Z101-CC', 'FQ-Z101-CD', 'FQ-Z101-DN', 'FQ-Z101-FL', 'FQ-Z101-IM', 'FQ-Z101-ME', 'FQ-Z101-MZ', 'FQ-Z101-OT', 'FQ-Z101-RA', 'FQ-Z101-SP', 'FQ-Z101-SV', 'K230307-6B', 'MB0081D', 'MO-VZ0016A'];
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$ST = $a('status'); $NM = $a('name'); $IM = $a('image'); $kat = __DIR__;
$stat = []; $bez = ['zdjecia' => 0, 'adresu' => 0, 'stanu' => 0]; $ile = 0;
if ($cofnij) {
    $pl = glob("$kat/wlacz-zaramella-*.json"); rsort($pl); if (!$pl) exit("Brak kopii do cofniecia\n");
    $stat = json_decode(file_get_contents($pl[0]), true); echo "Cofanie z pliku " . basename($pl[0]) . "\n";
} else {
    foreach ($SKU as $sku) {
        $r = $p->query("SELECT e.entity_id id, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) n,
          (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$IM AND store_id=0) img,
          (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan,
          (SELECT COUNT(*) FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.store_id=1 AND u.redirect_type=0) url
          FROM catalog_product_entity e WHERE TRIM(e.sku)=" . $p->quote($sku))->fetch(PDO::FETCH_ASSOC);
        if (!$r) { echo "  BRAK $sku\n"; continue; }
        $st = []; foreach ($p->query("SELECT store_id, value FROM catalog_product_entity_int WHERE entity_id={$r['id']} AND attribute_id=$ST") as $s) $st[$s[0]] = (int)$s[1];
        if (($st[0] ?? 2) == 1 && !in_array(2, $st, true)) continue; // juz wlaczony
        $stat[$r['id']] = $st; $ile++;
        if (!$r['img'] || $r['img'] === 'no_selection') $bez['zdjecia']++; if (!$r['url']) $bez['adresu']++; if ((float)$r['stan'] <= 0) $bez['stanu']++;
        if ($ile <= 5) echo "  np. $sku  " . mb_substr((string)$r['n'], 0, 50) . "  stan " . (float)$r['stan'] . "\n";
    }
    echo "Do wlaczenia: $ile | bez zdjecia: {$bez['zdjecia']} | bez adresu strony: {$bez['adresu']} | stan 0 (beda 'brak w magazynie'): {$bez['stanu']}\n";
}
if (!$tak && !$cofnij) exit("\nPodglad - nic nie zmieniono. Wlaczenie: dopisz tak\n");
if (!$stat) exit("Nic do zrobienia\n");
if ($tak) { $f = "$kat/wlacz-zaramella-" . date('Ymd-His') . ".json"; file_put_contents($f, json_encode($stat)); echo "Kopia: " . basename($f) . "\n"; }
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
$act = $om->get(\Magento\Catalog\Model\Product\Action::class);
foreach ($stat as $id => $st) {
    if ($cofnij) { foreach ($st as $store => $v) $act->updateAttributes([(int)$id], ['status' => (int)$v], (int)$store); }
    else { foreach (array_keys($st + [0 => 0]) as $store) $act->updateAttributes([(int)$id], ['status' => 1], (int)$store); }
}
$ids = array_map('intval', array_keys($stat));
$reg = $om->get(\Magento\Framework\Indexer\IndexerRegistry::class);
foreach (['catalog_product_attribute', 'catalog_product_price', 'catalog_product_category', 'cataloginventory_stock', 'inventory', 'catalogsearch_fulltext', 'catalogrule_product'] as $ix) {
    try { $reg->get($ix)->reindexList($ids); echo "  indeks $ix OK\n"; } catch (\Throwable $e) { echo "  indeks $ix pominiety: " . $e->getMessage() . "\n"; }
}
$tagi = array_map(fn($id) => 'cat_p_' . $id, $ids);
foreach ($p->query("SELECT DISTINCT category_id FROM catalog_category_product WHERE product_id IN (" . implode(',', $ids) . ")") as $k) $tagi[] = 'cat_c_' . (int)$k[0];
$purge = $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class); $cache = $om->get(\Magento\Framework\App\CacheInterface::class);
foreach (array_chunk($tagi, 100) as $ch) { $purge->sendPurgeRequest($ch); $cache->clean($ch); usleep(200000); }
echo date('Y-m-d H:i') . ($cofnij ? " COFNIETO" : " WLACZONO") . " " . count($ids) . " produktow; odswiezono " . count($tagi) . " stron (produkty + kategorie)\n";
