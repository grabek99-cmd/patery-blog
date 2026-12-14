<?php
// popraw-inne.php - superpromocja: 6 produktow "Zlote Dewocjonalia Inne" (rozance na palec / bransoletka rozaniec).
// Zmienia nazwe, meta title, meta description; produkty bez kategorii dopisuje do kategorii ROD-60413 (Zlote Rozance). Adres strony zostaje.
//   php ../private_html/popraw-inne.php        -> podglad
//   php ../private_html/popraw-inne.php tak    -> zapis + kopia JSON
//   php ../private_html/popraw-inne.php cofnij -> przywraca
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-','„'=>'"','”'=>'"']));
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true); $kat = __DIR__;
$NOWE = [
    'ROD-60413' => 'Złoty pierścionek różaniec z krzyżykiem i poprzeczkami ROD-60413',
    'ROD-46727' => 'Złota bransoletka różaniec z grawerowanymi kuleczkami ROD-46727',
    'ROD-58198' => 'Pierścionek różaniec ze złota z krzyżykiem ROD-58198',
    'ROD-58197' => 'Złoty pierścionek różaniec z kuleczkami, falbanką i krzyżykiem ROD-58197',
    'ROD-60770' => 'Złoty pierścionek różaniec gładki z poprzeczkami i krzyżykiem ROD-60770',
    'ROD-60772' => 'Złoty pierścionek różaniec ażurowy z kuleczkami i krzyżykiem ROD-60772',
];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$AT = ['name' => $a('name'), 'meta_title' => $a('meta_title'), 'meta_description' => $a('meta_description')];
$ids = []; $katy = [];
if ($cofnij) {
    $pl = glob("$kat/popraw-inne-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $k = json_decode(file_get_contents($pl[0]), true);
    foreach ($k['v'] as $r) { if ($r['old'] === null) $p->prepare("DELETE FROM catalog_product_entity_varchar WHERE attribute_id=? AND store_id=? AND entity_id=?")->execute([$r['a'], $r['s'], $r['e']]);
        else $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE attribute_id=? AND store_id=? AND entity_id=?")->execute([$r['old'], $r['a'], $r['s'], $r['e']]); $ids[] = $r['e']; }
    foreach ($k['k'] as $r) { $p->prepare("DELETE FROM catalog_category_product WHERE category_id=? AND product_id=?")->execute([$r['c'], $r['e']]); $katy[] = $r['c']; }
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique($ids); echo "Przywrocono\n"; goto koniec;
}
$e0 = (int)$p->query("SELECT entity_id FROM catalog_product_entity WHERE TRIM(sku)='ROD-60413'")->fetchColumn();
$katWzor = $p->query("SELECT category_id FROM catalog_category_product WHERE product_id=$e0")->fetchAll(PDO::FETCH_COLUMN);
$zm = []; $kz = [];
foreach ($NOWE as $sku => $nazwa) {
    $e = (int)$p->query("SELECT entity_id FROM catalog_product_entity WHERE TRIM(sku)=" . $p->quote($sku))->fetchColumn(); if (!$e) { echo "$sku: BRAK\n"; continue; }
    $bez = trim(preg_replace('~\s*ROD-\d+$~', '', $nazwa));
    $nowe = ['name' => $nazwa, 'meta_title' => "$nazwa Superpromocja.pl",
        'meta_description' => "$bez" . (preg_match('~złot~iu', $bez) ? ', próba 585.' : ' ze złota próby 585.') . " Pamiątka na chrzest, komunię lub bierzmowanie. Pudełko jubilerskie w komplecie, tabliczka z dedykacją na życzenie."];
    echo "\n$sku\n";
    foreach ($nowe as $k => $v) {
        $st = $p->query("SELECT store_id, value FROM catalog_product_entity_varchar WHERE entity_id=$e AND attribute_id={$AT[$k]} AND store_id IN (0,1)")->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!isset($st[0])) $st[0] = null;
        if ($k === 'meta_description' && isset($st[0]) && $st[0] !== null && trim($st[0]) !== '' && !preg_match('~\binne\b~iu', $st[0])) continue; // dobry istniejacy opis zostaje
        foreach ($st as $s => $old) if ($old !== $v) { $zm[] = ['a' => $AT[$k], 's' => (int)$s, 'e' => $e, 'old' => $old, 'new' => $v]; if ($s == 0) echo "  $k: " . ($old ?? '(brak)') . "\n     -> $v\n"; }
    }
    $ma = $p->query("SELECT COUNT(*) FROM catalog_category_product WHERE product_id=$e")->fetchColumn();
    if (!$ma) foreach ($katWzor as $cid) { $kz[] = ['c' => (int)$cid, 'e' => $e]; echo "  kategoria: dopisanie do ID $cid (jak ROD-60413)\n"; }
    $ids[] = $e;
}
echo "\nZmian pol: " . count($zm) . ", dopisan do kategorii: " . count($kz) . "\n";
if (!$tak) exit("Podglad - nic nie zmieniono. Zapis: dopisz tak\n");
file_put_contents("$kat/popraw-inne-" . date('Ymd-His') . ".json", json_encode(['v' => $zm, 'k' => $kz], JSON_UNESCAPED_UNICODE));
foreach ($zm as $r) $p->prepare("INSERT INTO catalog_product_entity_varchar (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)")->execute([$r['a'], $r['s'], $r['e'], $r['new']]);
foreach ($kz as $r) { $p->prepare("INSERT IGNORE INTO catalog_category_product (category_id, product_id, position) VALUES (?,?,0)")->execute([$r['c'], $r['e']]); $katy[] = $r['c']; }
echo "Zapisano\n";
koniec:
$ids = array_values(array_unique($ids)); $katy = array_values(array_unique($katy));
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
foreach (['catalog_category_product', 'catalog_product_category', 'catalogsearch_fulltext'] as $ix) try { $om->get(\Magento\Framework\Indexer\IndexerRegistry::class)->get($ix)->reindexList($ids); } catch (\Throwable $e) {}
$tagi = array_merge(array_map(fn($i) => 'cat_p_' . (int)$i, $ids), array_map(fn($i) => 'cat_c_' . (int)$i, $katy));
try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($tagi); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($tagi); } catch (\Throwable $e) {}
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
