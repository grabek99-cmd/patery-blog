<?php
// patery-wazony.php - patery: recznie napisane meta title / meta description / krotki opis / opis / nazwa (tylko wersja PL: widoki 0 i 1; EN bez zmian).
//   php ../private_html/patery-wazony.php          -> podglad
//   php ../private_html/patery-wazony.php tak      -> zapis
//   php ../private_html/patery-wazony.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$D = [
 '01358-2' => ['n' => 'Srebrny wazon Ottagonale 21 cm gładki', 't' => 'Srebrny wazon Ottagonale 21 cm gładki, 580 g | Patery.com.pl',
   'md' => 'Gładki srebrny wazon Ottagonale Zaramella Argenti, lustrzana powierzchnia, wysokość 21 cm, waga 580 g, srebro 925. Pudełko i certyfikat.'],
 '01358-2B' => ['n' => 'Srebrny wazon Ottagonale 21 cm młotkowany', 't' => 'Srebrny wazon Ottagonale 21 cm młotkowany, 580 g',
   'md' => 'Młotkowany srebrny wazon Ottagonale Zaramella Argenti, ręcznie kuta powierzchnia, wysokość 21 cm, waga 580 g, srebro 925. Pudełko i certyfikat.'],
];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$A = []; foreach (['name' => 'varchar', 'meta_title' => 'varchar', 'meta_description' => 'varchar', 'short_description' => 'text', 'description' => 'text', 'weight' => 'decimal'] as $k => $t)
    $A[$k] = [(int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(), $t];
$dir = dirname(__FILE__);

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/patery-wazony-*.json"); sort($pl); if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) {
        if ($r['stara'] === null) $p->prepare("DELETE FROM catalog_product_entity_{$r['typ']} WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$r['id'], $r['attr'], $r['store']]);
        else $p->prepare("UPDATE catalog_product_entity_{$r['typ']} SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$r['stara'], $r['id'], $r['attr'], $r['store']]);
        $n++;
    }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n wartosci z " . basename($f) . "\n");
}

$KON = ' | Patery.com.pl'; $zmiany = []; $bledy = [];
$q = $p->prepare("SELECT entity_id FROM catalog_product_entity WHERE sku=?");
foreach ($D as $sku => $d) {
    $q->execute([$sku]); $eid = (int)$q->fetchColumn(); if (!$eid) { $bledy[] = "$sku: brak produktu"; continue; }
    $w = $p->query("SELECT value FROM catalog_product_entity_decimal WHERE entity_id=$eid AND attribute_id={$A['weight'][0]} AND store_id=0")->fetchColumn();
    $waga = $w ? rtrim(rtrim(number_format((float)$w, 2, ',', ''), '0'), ',') : null;
    $nazwa = $d['n'] ?? $p->query("SELECT value FROM catalog_product_entity_varchar WHERE entity_id=$eid AND attribute_id={$A['name'][0]} AND store_id=0")->fetchColumn();
    $nowe = [];
    if (isset($d['n'])) $nowe['name'] = $d['n'];
    if (isset($d['t'])) { $t = $d['t']; if (mb_strlen($t . $KON) <= 65) $t .= $KON; $nowe['meta_title'] = $t; }
    $nowe['meta_description'] = $d['md'];
    if (isset($d['s'])) $nowe['short_description'] = $d['s'];
    if (isset($d['lead'])) {
        $html = '<h2>' . htmlspecialchars($nazwa) . '</h2><p>' . $d['lead'] . '</p><h3>Parametry</h3><ul>';
        foreach ($d['c'] as $k => $v) $html .= "<li>$k: $v</li>";
        $nowe['description'] = $html . '</ul>';
    }
    foreach ($nowe as $k => &$v) {
        if (strpos($v, '{waga}') !== false) { if ($waga === null) { $bledy[] = "$sku: brak wagi - pomijam $k"; unset($nowe[$k]); continue; } $v = str_replace('{waga}', $waga, $v); }
    } unset($v);
    if (mb_strlen($nowe['meta_title'] ?? '') > 70) $bledy[] = "$sku: tytul > 70";
    if (isset($nowe['meta_description']) && (mb_strlen($nowe['meta_description']) > 160 || mb_strlen($nowe['meta_description']) < 70)) $bledy[] = "$sku: meta opis " . mb_strlen($nowe['meta_description']) . " zn.";
    foreach ($nowe + (isset($d['fix']) ? ['description' => null] : []) as $k => $v) {
        [$aid, $typ] = $A[$k];
        $wiersze = $p->query("SELECT store_id, value FROM catalog_product_entity_$typ WHERE entity_id=$eid AND attribute_id=$aid AND store_id IN (0,1)", PDO::FETCH_ASSOC)->fetchAll();
        if (!$wiersze) $wiersze = [['store_id' => 0, 'value' => null]];
        foreach ($wiersze as $r) {
            $nv = $v ?? strtr((string)$r['value'], $d['fix']);
            if ($v !== null && isset($d['fix'])) $nv = strtr($nv, $d['fix']);
            if ($nv !== $r['value']) $zmiany[] = ['sku' => $sku, 'id' => $eid, 'attr' => $aid, 'typ' => $typ, 'kod' => $k, 'store' => (int)$r['store_id'], 'stara' => $r['value'], 'nowa' => $nv];
        }
    }
}
$poSku = []; foreach ($zmiany as $z) $poSku[$z['sku']][] = $z;
foreach ($poSku as $sku => $l) {
    echo "== $sku\n";
    foreach ($l as $z) echo "   [{$z['kod']}" . ($z['store'] ? ", widok {$z['store']}" : '') . "] " . ($z['kod'] === 'description' ? '(nowy opis, ' . mb_strlen(strip_tags($z['nowa'])) . ' zn.)' : $z['nowa']) . "\n";
}
echo "\nProduktow: " . count($poSku) . " | zmian: " . count($zmiany) . "\n";
if ($bledy) echo "UWAGI:\n   " . implode("\n   ", $bledy) . "\n";
if (!in_array('tak', $arg)) exit("To byl PODGLAD - nic nie zmieniono.\n");
$p->beginTransaction();
foreach ($zmiany as $z) {
    if ($z['stara'] === null) $p->prepare("INSERT INTO catalog_product_entity_{$z['typ']} (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?)")->execute([$z['attr'], $z['store'], $z['id'], $z['nowa']]);
    else $p->prepare("UPDATE catalog_product_entity_{$z['typ']} SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$z['nowa'], $z['id'], $z['attr'], $z['store']]);
}
$p->commit();
$f = "$dir/patery-wazony-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "ZAPISANO. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu.\n";
