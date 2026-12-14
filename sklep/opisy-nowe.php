<?php
// opisy-nowe.php - patery: nowe opisy (pole description, sklep PL) dla 49 produktow z krotkimi lub zdublowanymi opisami (tresc w opisy-nowe.json),
// zmiana nazw 01946-A (karafki na oliwe i ocet) i AJ-Z0002 / AJ-Z0005 (noz do chalki), wylaczenie duplikatu 6207-ST-1 z przekierowaniem 301 na 6207-ST.
//   php ../private_html/opisy-nowe.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/opisy-nowe.php tak      -> zapis + kopia JSON + odswiezenie stron
//   php ../private_html/opisy-nowe.php cofnij   -> przywraca poprzedni stan
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']));
$URL = 'https://raw.githubusercontent.com/grabek99-cmd/patery-blog/93447ae/sklep/opisy-nowe.json';
$NAZWY = ['01946-A' => 'Srebrne karafki na oliwę i ocet owalne Inglese 310 gram', 'AJ-Z0002' => 'Srebrny nóż do chałki Rose 68 gram', 'AJ-Z0005' => 'Srebrny nóż do chałki Daisy 75 gram'];
$WYLACZ = ['6207-ST-1' => '6207-ST'];
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$kat = __DIR__;
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$DS = $a('description'); $NM = $a('name'); $ST = $a('status');
$id = fn($s) => (int)$p->query("SELECT entity_id FROM catalog_product_entity WHERE TRIM(sku)=" . $p->quote($s))->fetchColumn();

if ($cofnij) {
    $pl = glob("$kat/opisy-nowe-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $k = json_decode(file_get_contents($pl[0]), true);
    foreach ($k['wiersze'] as $r) {
        if ($r['old'] === null) $p->prepare("DELETE FROM {$r['t']} WHERE attribute_id=? AND store_id=? AND entity_id=?")->execute([$r['a'], $r['s'], $r['e']]);
        else $p->prepare("INSERT INTO {$r['t']} (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)")->execute([$r['a'], $r['s'], $r['e'], $r['old']]);
    }
    foreach ($k['url'] as $u) $p->prepare("UPDATE url_rewrite SET entity_type=?, entity_id=?, redirect_type=?, target_path=? WHERE url_rewrite_id=?")->execute([$u['entity_type'], $u['entity_id'], $u['redirect_type'], $u['target_path'], $u['url_rewrite_id']]);
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique(array_column($k['wiersze'], 'e')); echo "Przywrocono poprzedni stan (" . count($k['wiersze']) . " wartosci)\n";
} else {
    $d = @file_get_contents($URL); $O = $d ? json_decode($d, true) : null; if (!$O) exit("Nie moge pobrac opisow z GitHub\n");
    $plan = []; // [tabela, atrybut, store, entity, nowa]
    foreach ($O as $sku => $html) { $e = $id($sku); if (!$e) { echo "  BRAK $sku\n"; continue; }
        $plan[] = ['catalog_product_entity_text', $DS, 0, $e, $html];
        if ($p->query("SELECT COUNT(*) FROM catalog_product_entity_text WHERE attribute_id=$DS AND store_id=1 AND entity_id=$e")->fetchColumn()) $plan[] = ['catalog_product_entity_text', $DS, 1, $e, $html]; }
    foreach ($NAZWY as $sku => $n) { $e = $id($sku); if (!$e) continue;
        $plan[] = ['catalog_product_entity_varchar', $NM, 0, $e, $n];
        if ($p->query("SELECT COUNT(*) FROM catalog_product_entity_varchar WHERE attribute_id=$NM AND store_id=1 AND entity_id=$e")->fetchColumn()) $plan[] = ['catalog_product_entity_varchar', $NM, 1, $e, $n]; }
    $urlPlan = [];
    foreach ($WYLACZ as $sku => $cel) { $e = $id($sku); $ce = $id($cel); if (!$e || !$ce) continue;
        $plan[] = ['catalog_product_entity_int', $ST, 0, $e, 2];
        foreach ([1, 4] as $s) { $tp = $p->query("SELECT request_path FROM url_rewrite WHERE entity_type='product' AND entity_id=$ce AND store_id=$s AND redirect_type=0 AND metadata IS NULL LIMIT 1")->fetchColumn();
            if (!$tp) continue;
            foreach ($p->query("SELECT * FROM url_rewrite WHERE entity_type='product' AND entity_id=$e AND store_id=$s", PDO::FETCH_ASSOC) as $u) $urlPlan[] = [$u, $tp]; } }
    $stare = function ($t, $a, $s, $e) use ($p) { $v = $p->query("SELECT value FROM $t WHERE attribute_id=$a AND store_id=$s AND entity_id=$e"); $r = $v->fetchColumn(); return $r === false ? null : $r; };
    echo "Nowe opisy: " . count($O) . " produktow | zmiana nazwy: " . count($NAZWY) . " | wylaczenie duplikatu: " . implode(', ', array_keys($WYLACZ)) . " (adresow do przekierowania 301: " . count($urlPlan) . ")\n\n";
    foreach (array_slice($plan, 0, 3) as $x) { $t = trim(preg_replace('~\s+~u', ' ', strip_tags(str_replace(['</p>', '</li>', '</h3>'], ' | ', (string)$x[4])))); echo "  ID {$x[3]}: " . mb_substr($t, 0, 260) . "...\n\n"; }
    foreach ($NAZWY as $s => $n) echo "  nazwa $s -> $n\n";
    if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
    $kop = ['wiersze' => [], 'url' => []];
    foreach ($plan as [$t, $a, $s, $e, $n]) $kop['wiersze'][] = ['t' => $t, 'a' => $a, 's' => $s, 'e' => $e, 'old' => $stare($t, $a, $s, $e)];
    foreach ($urlPlan as [$u, $tp]) $kop['url'][] = $u;
    file_put_contents("$kat/opisy-nowe-" . date('Ymd-His') . ".json", json_encode($kop, JSON_UNESCAPED_UNICODE));
    foreach ($plan as [$t, $a, $s, $e, $n]) $p->prepare("INSERT INTO $t (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)")->execute([$a, $s, $e, $n]);
    foreach ($urlPlan as [$u, $tp]) $p->prepare("UPDATE url_rewrite SET entity_type='custom', entity_id=0, redirect_type=301, target_path=? WHERE url_rewrite_id=?")->execute([$tp, $u['url_rewrite_id']]);
    $ids = array_unique(array_column($kop['wiersze'], 'e')); echo "\nZapisano: " . count($plan) . " wartosci, przekierowano " . count($urlPlan) . " adresow\n";
}
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$reg = $om->get(\Magento\Framework\Indexer\IndexerRegistry::class);
foreach (['catalog_product_attribute', 'catalogsearch_fulltext', 'catalog_product_category', 'catalog_product_price'] as $ix) try { $reg->get($ix)->reindexList(array_values($ids)); } catch (\Throwable $e) {}
$tagi = array_map(fn($i) => 'cat_p_' . (int)$i, array_values($ids));
try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($tagi); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($tagi); } catch (\Throwable $e) {}
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
