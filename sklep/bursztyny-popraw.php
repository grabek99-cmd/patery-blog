<?php
// bursztyny-popraw.php - superpromocja: wyroby z bursztynem (VEN/KAM/KK/JJJ)
//  1) usuwa nadpisany na widoku sklepu meta description "...Ditta Zimmermann z malachitem..." (wraca wlasny opis produktu)
//  2) poprawia literowki w nazwie, meta title, meta description i opisie
//   php ../private_html/bursztyny-popraw.php          -> podglad
//   php ../private_html/bursztyny-popraw.php tak      -> zapis
//   php ../private_html/bursztyny-popraw.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1); // ekran bez polskich liter (w bazie zostaja)
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dir = dirname(__FILE__);
$atr = []; foreach (['name' => 'varchar', 'meta_title' => 'varchar', 'meta_description' => 'varchar', 'description' => 'text'] as $k => $t)
    $atr[$k] = [(int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(), $t];

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/bursztyny-popraw-*.json"); sort($pl);
    if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) {
        $p->prepare("INSERT INTO catalog_product_entity_{$r['typ']} (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)")
          ->execute([$r['attr'], $r['store'], $r['id'], $r['stara']]); $n++;
    }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n wartosci z " . basename($f) . "\n");
}

$SKU = ['VEN01','VEN02','VEN03','VEN04','VEN05','VEN06','VEN07','KAM01','KAM02','KAM03','KAM04','KAM05','KK01','KK02','KK03','KK04','KK05','JJJ01'];
// literowki - we wszystkich polach
$zamien = ['burszynem' => 'bursztynem', 'Pieśconek' => 'Pierścionek', 'Pieśconka' => 'Pierścionka', 'Pierśionek' => 'Pierścionek', 'Pierścione z' => 'Pierścionek z',
    'Branoleta' => 'Bransoleta', 'zklistymi' => 'z kulistymi', 'zkilkoma' => 'z kilkoma', 'Naszyjnikz ' => 'Naszyjnik z ', 'Bursztynami' => 'bursztynami', 'Bursztynem' => 'bursztynem'];
// konkretne wartosci (nazwa / meta title) dla pojedynczych produktow
$stale = [
    'VEN02' => ['meta_title' => 'Bransoleta srebrna z kulistymi bursztynami Ven02'],
    'VEN03' => ['meta_title' => 'Bransoleta srebrna z kwadratowymi bursztynami Ven03'],
    'VEN04' => ['meta_title' => 'Bransoleta srebrna z kwadratowymi bursztynami Ven04'],
    'VEN07' => ['name' => 'Zawieszka srebrna z bursztynem Ven07'],
    'KK02'  => ['name' => 'Pierścionek srebrny z żółtym bursztynem KK02'],
    'KK04'  => ['name' => 'Pierścionek z bursztynem na kciuk KK04', 'meta_title' => 'Pierścionek srebrny z bursztynem na kciuk KK04'],
    'KK05'  => ['name' => 'Pierścionek z bursztynem na kciuk KK05', 'meta_title' => 'Pierścionek srebrny z bursztynem na kciuk KK05'],
    'JJJ01' => ['name' => 'Naszyjnik z bursztynami JJ01'],
];
// zamiany tylko w jednym produkcie
$tylko = ['VEN07' => ['Ven06' => 'Ven07'], 'KK04' => ['KK05' => 'KK04']];

$zmiany = [];
$id = $p->prepare("SELECT entity_id FROM catalog_product_entity WHERE sku=?");
foreach ($SKU as $sku) {
    $id->execute([$sku]); $eid = (int)$id->fetchColumn(); if (!$eid) { echo "$sku: brak produktu\n"; continue; }
    foreach ($atr as $kod => [$aid, $typ]) {
        foreach ($p->query("SELECT store_id, value FROM catalog_product_entity_$typ WHERE entity_id=$eid AND attribute_id=$aid", PDO::FETCH_ASSOC) as $r) {
            $v = (string)$r['value'];
            if ($kod === 'meta_description' && (int)$r['store_id'] > 0 && strpos($v, 'Ditta Zimmermann z malachitem') !== false) {
                $zmiany[] = ['sku' => $sku, 'id' => $eid, 'attr' => $aid, 'typ' => $typ, 'kod' => $kod, 'store' => (int)$r['store_id'], 'stara' => $v, 'nowa' => null]; continue;
            }
            $n = isset($stale[$sku][$kod]) && (int)$r['store_id'] === 0 ? $stale[$sku][$kod] : strtr($v, ($kod === 'description' ? array_diff_key($zamien, ['Bursztynami' => 1, 'Bursztynem' => 1]) : $zamien) + ($tylko[$sku] ?? []));
            if ($kod !== 'description') $n = trim(preg_replace('~ {2,}~u', ' ', $n));
            if ($n !== $v) $zmiany[] = ['sku' => $sku, 'id' => $eid, 'attr' => $aid, 'typ' => $typ, 'kod' => $kod, 'store' => (int)$r['store_id'], 'stara' => $v, 'nowa' => $n];
        }
    }
}
foreach ($zmiany as $z) {
    if ($z['nowa'] === null) { echo "{$z['sku']} [{$z['kod']}, widok {$z['store']}] USUN nadpisanie o malachicie\n"; continue; }
    if ($z['kod'] === 'description') { echo "{$z['sku']} [opis] poprawione literowki\n"; continue; }
    echo "{$z['sku']} [{$z['kod']}] \"{$z['stara']}\"\n      -> \"{$z['nowa']}\"\n";
}
echo "\nZmian: " . count($zmiany) . "\n";
if (!in_array('tak', $arg)) exit("To byl PODGLAD - nic nie zmieniono.\n");
$p->beginTransaction();
foreach ($zmiany as $z) {
    if ($z['nowa'] === null) $p->prepare("DELETE FROM catalog_product_entity_{$z['typ']} WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$z['id'], $z['attr'], $z['store']]);
    else $p->prepare("UPDATE catalog_product_entity_{$z['typ']} SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$z['nowa'], $z['id'], $z['attr'], $z['store']]);
}
$p->commit();
$f = "$dir/bursztyny-popraw-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "ZAPISANO. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu (23:10).\n";
