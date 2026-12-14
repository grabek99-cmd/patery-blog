<?php
// chrzest-zdjecia-lyzeczka.php - patery: 2 zdjecia pudelka na chrzest pokazuja LYZECZKE w srodku. Usuwa je z galerii produktow, ktore NIE sa lyzeczkami/sztuccami.
// Zdjecia: srebrna-lyzeczka-na-chrzest-pudelko-z-grawerowana-tabliczka*.jpg, pudelko-z-tabliczka-i-certyfikatem-na-chrzest*.jpg (plik na dysku zostaje - nic nie kasujemy z dysku)
//   php ../private_html/chrzest-zdjecia-lyzeczka.php                 -> podglad: gdzie sa te zdjecia (wg rodzaju produktu)
//   php ../private_html/chrzest-zdjecia-lyzeczka.php tak             -> usuwa tylko z KUBKOW
//   php ../private_html/chrzest-zdjecia-lyzeczka.php tak wszystkie   -> usuwa ze wszystkich produktow, ktore nie sa lyzeczkami / sztuccami
//   php ../private_html/chrzest-zdjecia-lyzeczka.php dublowane       -> podglad: lyzeczki, ktore maja juz WLASNE zdjecia pudelka (box_grawer...) - nasze 2 sa wtedy zbedne
//   php ../private_html/chrzest-zdjecia-lyzeczka.php tak dublowane   -> usuwa nasze 2 zdjecia z tych produktow
//   php ../private_html/chrzest-zdjecia-lyzeczka.php cofnij          -> przywraca usuniete
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $wsz = in_array('wszystkie', $args, true); $dubl = in_array('dublowane', $args, true); $cofnij = in_array('cofnij', $args, true);
$kat = __DIR__;
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$NM = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=4")->fetchColumn();
if ($cofnij) {
    $pl = glob("$kat/chrzest-zdjecia-lyzeczka-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $k = json_decode(file_get_contents($pl[0]), true);
    foreach ($k['vte'] as $r) $p->prepare("INSERT IGNORE INTO catalog_product_entity_media_gallery_value_to_entity (value_id, entity_id) VALUES (?,?)")->execute([$r['value_id'], $r['entity_id']]);
    foreach ($k['val'] as $r) { $kol = array_keys($r); $p->prepare("INSERT IGNORE INTO catalog_product_entity_media_gallery_value (" . implode(',', $kol) . ") VALUES (" . implode(',', array_fill(0, count($kol), '?')) . ")")->execute(array_values($r)); }
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique(array_column($k['vte'], 'entity_id')); echo "Przywrocono zdjecia w " . count($ids) . " produktach\n";
} else {
    $rows = $p->query("SELECT g.value_id, g.value plik, t.entity_id, TRIM(e.sku) sku, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=t.entity_id AND attribute_id=$NM AND store_id=0) nazwa
        FROM catalog_product_entity_media_gallery g JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id JOIN catalog_product_entity e ON e.entity_id=t.entity_id
        WHERE g.value LIKE '%srebrna-lyzeczka-na-chrzest-pudelko-z-grawerowana-tabliczka%' OR g.value LIKE '%pudelko-z-tabliczka-i-certyfikatem-na-chrzest%'")->fetchAll(PDO::FETCH_ASSOC);
    $grupy = []; $usun = [];
    $maja = $dubl ? array_flip($p->query("SELECT DISTINCT t.entity_id FROM catalog_product_entity_media_gallery g JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id WHERE g.value LIKE '%box_grawer%'")->fetchAll(PDO::FETCH_COLUMN)) : [];
    if ($dubl) {
        foreach ($rows as $r) if (isset($maja[$r['entity_id']])) $usun[] = $r;
        $l = []; foreach ($usun as $r) $l[$r['entity_id']] = $r['sku'] . ' ' . mb_substr((string)$r['nazwa'], 0, 45);
        echo "Produkty z naszymi zdjeciami pudelka, ktore maja tez wlasne zdjecia pudelka (box_grawer...): " . count($l) . "\n  np.: " . implode("\n       ", array_slice($l, 0, 8)) . "\n";
        echo "Do usuniecia: " . count($usun) . " zdjec (wlasne zdjecia pudelka zostaja)\n";
        if (!$tak) exit("\nPodglad - nic nie zmieniono. Usuniecie: tak dublowane\n");
        $rows = []; 
    }
    foreach ($rows as $r) {
        $n = mb_strtolower((string)$r['nazwa']);
        if (preg_match('~łyżecz|łyżk|lyzecz|lyzk|sztućc|sztucc|widel|nożyk|nozyk~u', $n)) $g = 'lyzeczki/sztucce (zostaja)';
        elseif (preg_match('~kub(ek|ki|eczek)~u', $n)) $g = 'kubki';
        elseif (preg_match('~grzechot~u', $n)) $g = 'grzechotki';
        elseif (preg_match('~ramk~u', $n)) $g = 'ramki';
        elseif (preg_match('~obraz|medalik|krzyż|krzyz|różaniec|rozaniec~u', $n)) $g = 'obrazki/medaliki/krzyzyki';
        elseif (preg_match('~pudeł|pudel|szkatuł|szkatul~u', $n)) $g = 'pudelka';
        else $g = 'inne';
        $grupy[$g][$r['entity_id']] = $r['sku'] . ' ' . mb_substr((string)$r['nazwa'], 0, 50);
        if ($g !== 'lyzeczki/sztucce (zostaja)' && ($wsz || $g === 'kubki')) $usun[] = $r;
    }
    if (!$dubl) echo "Zdjecia pudelka z lyzeczka sa w " . count(array_unique(array_column($rows, 'entity_id'))) . " produktach:\n";
    if (!$dubl) foreach ($grupy as $g => $l) { echo "  " . str_pad($g, 28) . count($l) . " produktow, np.: " . implode(' | ', array_slice($l, 0, 3)) . "\n"; }
    echo "\nDo usuniecia w tym trybie: " . count(array_unique(array_column($usun, 'entity_id'))) . " produktow (" . count($usun) . " zdjec)\n";
    if (!$tak) exit("\nPodglad - nic nie zmieniono. Usun z kubkow: dopisz tak | ze wszystkich nie-lyzeczek: tak wszystkie\n");
    if (!$usun) exit("Nic do zrobienia\n");
    $kop = ['vte' => [], 'val' => []];
    foreach ($usun as $r) {
        $kop['vte'][] = ['value_id' => (int)$r['value_id'], 'entity_id' => (int)$r['entity_id']];
        foreach ($p->query("SELECT * FROM catalog_product_entity_media_gallery_value WHERE value_id=" . (int)$r['value_id'] . " AND entity_id=" . (int)$r['entity_id'], PDO::FETCH_ASSOC) as $v) { unset($v['record_id']); $kop['val'][] = $v; }
    }
    file_put_contents("$kat/chrzest-zdjecia-lyzeczka-" . date('Ymd-His') . ".json", json_encode($kop, JSON_UNESCAPED_UNICODE));
    foreach ($usun as $r) {
        $p->exec("DELETE FROM catalog_product_entity_media_gallery_value WHERE value_id=" . (int)$r['value_id'] . " AND entity_id=" . (int)$r['entity_id']);
        $p->exec("DELETE FROM catalog_product_entity_media_gallery_value_to_entity WHERE value_id=" . (int)$r['value_id'] . " AND entity_id=" . (int)$r['entity_id']);
    }
    $ids = array_unique(array_map(fn($r) => (int)$r['entity_id'], $usun)); echo "Usunieto " . count($usun) . " zdjec z " . count($ids) . " produktow\n";
}
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$tagi = array_map(fn($i) => 'cat_p_' . (int)$i, array_values($ids));
foreach (array_chunk($tagi, 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) {} }
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
