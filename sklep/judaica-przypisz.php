<?php
// judaica-przypisz.php - patery: dopisuje produkty judaistyczne (kielichy kiduszowe, podstawki, menory, lichtarze, seder, besamim) do kategorii Judaica.
// Produkty ZOSTAJA w dotychczasowych kategoriach - dochodzi tylko nowa. Nic innego nie jest zmieniane.
//   php ../private_html/judaica-przypisz.php          -> podglad
//   php ../private_html/judaica-przypisz.php tak      -> zapis + kopia JSON
//   php ../private_html/judaica-przypisz.php cofnij   -> zdejmuje z kategorii tylko produkty dopisane tym skryptem
$KAT = 166;
$8237,8239,8244,8246,8257,8267,8271,8273,8397,10728,10729,10730,10824,11040,11041,11042,11043,11044,11045,11046,11047,11048,11049,11050,11051,11052,11054,11056,11058,11059,11060,11073,11074,11075,11076,11077,11078,11079,11080,11081,11082,11083,11084,11085,11086,11087,11088,11089,11090,11091,11092,11093,11094,11095,11096,11097,11098,11099,11100,11102,11103,11104,11107,11108,11109,11110,11111,11113,11114,11115,11116,11117,11118,11119,11120,11121,11122,11123,11124,11125,11126,11127,11128,11129,11130,11131,11132,11133,11134,11136,11137,11139,11140,11141,11142,11143,11144,11145,11146,11147,11148,11149,11150,11151,11152,11153,11154,11155,11156,11157,11158,11159,11160,11161,11162,11163,11164,11165,11167,11168,11169,11170,11171,11172,11173,11174,11175,11176,11177,11178,11179,11180,11181,11182,11183,11187,11188,11189,11191,11216,11217,11218,11219,11221,11222,11226,11236,11237,11239,11240,11241,11244,11245,11249,11250,11251,11256,11257,11258,11259,11260,11261,11262,11263,11272,11274,11275,11278,11288,11289,11290,11291,11294,11295,11296,11297,11298,11299,11300,11301,11302,11303,11304,11305,11307,11308,11309,11310,11311,11312,11313,11314,11315,11316,11317,11318,11319,11320,11321,11328,11329,11330,11695,11696,11697,11698,11699,11700,11701,11702,11703,11704,11839,11840,11841,11842,11843 = [8237,8239,8244,8246,8257,8267,8271,8273,8397,10728,10729,10730,10824,11040,11041,11042,11043,11044,11045,11046,11047,11048,11049,11050,11051,11052,11054,11056,11058,11059,11060,11073,11074,11075,11076,11077,11078,11079,11080,11081,11082,11083,11084,11085,11086,11087,11088,11089,11090,11091,11092,11093,11094,11095,11096,11097,11098,11099,11100,11102,11103,11104,11107,11108,11109,11110,11111,11113,11114,11115,11116,11117,11118,11119,11120,11121,11122,11123,11124,11125,11126,11127,11128,11129,11130,11131,11132,11133,11134,11136,11137,11139,11140,11141,11142,11143,11144,11145,11146,11147,11148,11149,11150,11151,11152,11153,11154,11155,11156,11157,11158,11159,11160,11161,11162,11163,11164,11165,11167,11168,11169,11170,11171,11172,11173,11174,11175,11176,11177,11178,11179,11180,11181,11182,11183,11187,11188,11189,11191,11216,11217,11218,11219,11221,11222,11226,11236,11237,11239,11240,11241,11244,11245,11249,11250,11251,11256,11257,11258,11259,11260,11261,11262,11263,11272,11274,11275,11278,11288,11289,11290,11291,11294,11295,11296,11297,11298,11299,11300,11301,11302,11303,11304,11305,11307,11308,11309,11310,11311,11312,11313,11314,11315,11316,11317,11318,11319,11320,11321,11328,11329,11330,11695,11696,11697,11698,11699,11700,11701,11702,11703,11704,11839,11840,11841,11842,11843];
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$kat = __DIR__;
if (!$p->query("SELECT COUNT(*) FROM catalog_category_entity WHERE entity_id=$KAT")->fetchColumn()) exit("Brak kategorii $KAT\n");
if ($cofnij) {
    $pl = glob("$kat/judaica-przypisz-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $ids = json_decode(file_get_contents($pl[0]), true);
    $p->exec("DELETE FROM catalog_category_product WHERE category_id=$KAT AND product_id IN (" . implode(',', array_map('intval', $ids)) . ")");
    rename($pl[0], $pl[0] . '.cofniete'); echo "Zdjeto " . count($ids) . " produktow z kategorii $KAT\n";
} else {
    $juz = $p->query("SELECT product_id FROM catalog_category_product WHERE category_id=$KAT")->fetchAll(PDO::FETCH_COLUMN);
    $ist = $p->query("SELECT entity_id FROM catalog_product_entity WHERE entity_id IN (" . implode(',', $8237,8239,8244,8246,8257,8267,8271,8273,8397,10728,10729,10730,10824,11040,11041,11042,11043,11044,11045,11046,11047,11048,11049,11050,11051,11052,11054,11056,11058,11059,11060,11073,11074,11075,11076,11077,11078,11079,11080,11081,11082,11083,11084,11085,11086,11087,11088,11089,11090,11091,11092,11093,11094,11095,11096,11097,11098,11099,11100,11102,11103,11104,11107,11108,11109,11110,11111,11113,11114,11115,11116,11117,11118,11119,11120,11121,11122,11123,11124,11125,11126,11127,11128,11129,11130,11131,11132,11133,11134,11136,11137,11139,11140,11141,11142,11143,11144,11145,11146,11147,11148,11149,11150,11151,11152,11153,11154,11155,11156,11157,11158,11159,11160,11161,11162,11163,11164,11165,11167,11168,11169,11170,11171,11172,11173,11174,11175,11176,11177,11178,11179,11180,11181,11182,11183,11187,11188,11189,11191,11216,11217,11218,11219,11221,11222,11226,11236,11237,11239,11240,11241,11244,11245,11249,11250,11251,11256,11257,11258,11259,11260,11261,11262,11263,11272,11274,11275,11278,11288,11289,11290,11291,11294,11295,11296,11297,11298,11299,11300,11301,11302,11303,11304,11305,11307,11308,11309,11310,11311,11312,11313,11314,11315,11316,11317,11318,11319,11320,11321,11328,11329,11330,11695,11696,11697,11698,11699,11700,11701,11702,11703,11704,11839,11840,11841,11842,11843) . ")")->fetchAll(PDO::FETCH_COLUMN);
    $ids = array_values(array_diff($ist, $juz));
    $st = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='status' AND entity_type_id=4")->fetchColumn();
    $wl = $ids ? (int)$p->query("SELECT COUNT(*) FROM catalog_product_entity_int WHERE attribute_id=$st AND store_id=0 AND value=1 AND entity_id IN (" . implode(',', $ids) . ")")->fetchColumn() : 0;
    echo "Do dopisania do Judaica: " . count($ids) . " produktow (wlaczonych: $wl, wylaczone nie beda widoczne) | juz w kategorii: " . count($juz) . "\n";
    if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
    if (!$ids) exit("Nic do zrobienia\n");
    file_put_contents("$kat/judaica-przypisz-" . date('Ymd-His') . ".json", json_encode($ids));
    $q = $p->prepare("INSERT IGNORE INTO catalog_category_product (category_id, product_id, position) VALUES ($KAT, ?, 0)");
    foreach ($ids as $id) $q->execute([(int)$id]);
    echo "Dopisano " . count($ids) . " produktow\n";
}
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$reg = $om->get(\Magento\Framework\Indexer\IndexerRegistry::class);
try { $reg->get('catalog_category_product')->reindexList([$KAT]); echo "  indeks kategorii OK\n"; } catch (\Throwable $e) { echo "  indeks: " . $e->getMessage() . "\n"; }
try { $reg->get('catalogsearch_fulltext')->reindexList(array_map('intval', $ids)); } catch (\Throwable $e) {}
$tagi = ['cat_c_' . $KAT, 'cat_c_p_' . $KAT];
$om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($tagi); $om->get(\Magento\Framework\App\CacheInterface::class)->clean($tagi);
echo date('Y-m-d H:i') . " gotowe - strona https://www.patery.com.pl/judaica.html odswiezona\n";
