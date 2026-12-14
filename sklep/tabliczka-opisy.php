<?php
// tabliczka-opisy.php - patery: w opisach i meta nowych produktow Zaramella (i kategorii Judaica) zamienia "grawer na przedmiocie" na "grawerowana tabliczka na opakowaniu".
//   php ../private_html/tabliczka-opisy.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/tabliczka-opisy.php tak      -> zapis + kopia JSON + odswiezenie stron tych produktow
//   php ../private_html/tabliczka-opisy.php cofnij   -> przywraca poprzednie teksty
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$ZAM = [
  'Na życzenie wykonamy <strong>grawer</strong> z inicjałami, datą lub dedykacją.' => 'Do prezentu możemy dołączyć <strong>grawerowaną tabliczkę</strong> z imieniem, datą lub dedykacją, umieszczaną na opakowaniu – treść wpisz przy zamówieniu w polu „Tabliczka na opakowaniu/czcionka”.',
  'Engraving available on request.' => 'An <strong>engraved plaque</strong> with a name, date or dedication can be added to the gift box.',
  'Handmade, engraving available.' => 'Handmade, engraved plaque available.',
  'Ręczna robota, grawer na życzenie.' => 'Ręczna robota, tabliczka z dedykacją.',
  'Grawer na życzenie.' => 'Tabliczka z dedykacją.',
  // kategoria Judaica
  'Na większości wyrobów możemy wykonać <strong>grawer</strong> z imieniem, datą lub dedykacją.' => 'Do prezentu możemy dołączyć <strong>grawerowaną tabliczkę</strong> z imieniem, datą lub dedykacją.',
  'Ręczna robota, grawer na zamówienie.' => 'Ręczna robota, tabliczka z dedykacją.',
  'engraving available on request' => 'engraved plaque available on request',
];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$kat = __DIR__;
$at = fn($k, $t) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=$t")->fetchColumn();
// tylko encje, ktore maja nasz opis (produkty Zaramella dodane skryptem) + kategoria 166
$znak = ['Na życzenie wykonamy <strong>grawer</strong>%', '%Engraving available on request.%'];
$ids = $p->query("SELECT DISTINCT entity_id FROM catalog_product_entity_text WHERE attribute_id=" . $at('description', 4) . " AND (value LIKE '%Na życzenie wykonamy <strong>grawer</strong>%' OR value LIKE '%Engraving available on request.%')")->fetchAll(PDO::FETCH_COLUMN);
$tabele = [];
foreach (['description', 'meta_description', 'short_description'] as $k) {
    $id = $at($k, 4); if (!$id) continue;
    foreach (['catalog_product_entity_text', 'catalog_product_entity_varchar'] as $t) $tabele[] = [$t, $id, 'p'];
}
foreach (['description', 'meta_description'] as $k) foreach (['catalog_category_entity_text', 'catalog_category_entity_varchar'] as $t) $tabele[] = [$t, $at($k, 3), 'k'];

if ($cofnij) {
    $pl = glob("$kat/tabliczka-opisy-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $kop = json_decode(file_get_contents($pl[0]), true); $q = [];
    foreach ($kop as $r) { $p->prepare("UPDATE {$r['t']} SET value=? WHERE value_id=?")->execute([$r['v'], $r['id']]); }
    rename($pl[0], $pl[0] . '.cofniete'); echo "Przywrocono " . count($kop) . " tekstow\n"; $ids = array_unique(array_column($kop, 'e'));
} else {
    $zm = []; $przyklad = '';
    foreach ($tabele as [$t, $a, $typ]) {
        $w = $typ === 'p' ? ($ids ? "entity_id IN (" . implode(',', array_map('intval', $ids)) . ")" : '0') : "entity_id=166";
        foreach ($p->query("SELECT value_id, entity_id, value FROM $t WHERE attribute_id=$a AND $w") as $r) {
            $n = strtr((string)$r['value'], $ZAM);
            if ($n !== $r['value'] && mb_strlen($n) > 160 && mb_strlen($r['value']) <= 160) $n = str_replace('Ręczna robota, tabliczka z dedykacją.', 'Tabliczka z dedykacją.', $n);
            if ($n !== $r['value']) { $zm[] = ['t' => $t, 'id' => (int)$r['value_id'], 'e' => (int)$r['entity_id'], 'v' => $r['value'], 'n' => $n]; if (!$przyklad && strpos($n, 'tabliczk') !== false && strlen($n) > 300) $przyklad = $n; }
        }
    }
    echo "Produktow z naszym opisem: " . count($ids) . " | tekstow do zmiany: " . count($zm) . "\n";
    if ($przyklad) { preg_match('~<p>Do prezentu.*?</p>~u', $przyklad, $m); echo "Nowy akapit: " . strip_tags($m[0] ?? '') . "\n"; }
    if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
    file_put_contents("$kat/tabliczka-opisy-" . date('Ymd-His') . ".json", json_encode(array_map(fn($r) => ['t' => $r['t'], 'id' => $r['id'], 'e' => $r['e'], 'v' => $r['v']], $zm), JSON_UNESCAPED_UNICODE));
    foreach ($zm as $r) $p->prepare("UPDATE {$r['t']} SET value=? WHERE value_id=?")->execute([$r['n'], $r['id']]);
    echo "Zapisano " . count($zm) . " zmian\n";
}
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$tagi = array_merge(array_map(fn($i) => 'cat_p_' . (int)$i, $ids), ['cat_c_166']);
foreach (array_chunk($tagi, 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) {} usleep(200000); }
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow i kategorii Judaica\n";
