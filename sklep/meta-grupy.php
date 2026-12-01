<?php
// meta-grupy.php - konkretne opisy meta dla 867 produktow (z kopii meta-krotkie), wg grupy w nazwie:
//   posrebrzane / srebro 925 / prezenty dla dzieci / ramki / stal / pozostale.
// Kazdy opis: nazwa + producent + zdanie grupy (+ zacheta, jesli sie miesci), max 160 znakow, konczy sie pelnym zdaniem.
// Uruchamiane w public_html sklepu: php ../private_html/meta-grupy.php KOPIA.json [tak|cofnij]
//   bez "tak" - podglad (liczby i przyklady), "tak" - zapis, "cofnij" - usuwa te opisy (wraca opis z szablonu Swissup).
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$k = json_decode(file_get_contents($argv[1]), true);
$ids = []; foreach ($k as $r) { if ((int)$r['store_id'] === 0) { $ids[] = (int)$r['entity_id']; } }
$at = function ($c) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code=" . $p->quote($c))->fetchColumn(); };
$aMeta = $at('meta_description'); $aName = $at('name'); $aMan = $at('manufacturer');
$in = implode(',', $ids);
if (($argv[2] ?? '') === 'cofnij') {
    $n = $p->exec("DELETE FROM catalog_product_entity_varchar WHERE attribute_id=$aMeta AND store_id=0 AND entity_id IN ($in)");
    echo "Usunieto $n opisow - te produkty znow uzywaja szablonu Swissup.\n"; return;
}
$nazwy = $p->query("SELECT entity_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$aName AND store_id=0 AND entity_id IN ($in)")->fetchAll(PDO::FETCH_KEY_PAIR);
$prod = $aMan ? $p->query("SELECT i.entity_id, v.value FROM catalog_product_entity_int i JOIN eav_attribute_option_value v ON v.option_id=i.value AND v.store_id=0 WHERE i.attribute_id=$aMan AND i.store_id=0 AND i.entity_id IN ($in)")->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$grupy = [
  'pamiatki'    => ['/święt|swiet|matk|jezus|chrystus|maryj|rodzin|anioł|aniol|krzyż|krzyz|ikon|madonn|macierzy|religij|dewocj/u', ['Pamiątka i prezent na chrzest, komunię i ważne rodzinne chwile – piękna na lata.', 'Piękna pamiątka rodzinna.']],
  'posrebrzane' => ['/posrebrzan/u', ['Posrebrzany wyrób stołowy – elegancja na co dzień i od święta.', 'Elegancka posrebrzana zastawa.']],
  'ramki'       => ['/ramk/u', ['Srebrna ramka na zdjęcie – osobisty prezent i pamiątka na lata.', 'Srebrna ramka – pamiątka na lata.']],
  'dzieci'      => ['/dziec|kubek|chrz|grzechot/u', ['Srebrny prezent dla dziecka na chrzest, roczek i urodziny – pamiątka na lata.', 'Srebrny prezent dla dziecka.']],
  'srebro925'   => ['/srebr|925/u', ['Srebro próby 925 – trwałe, eleganckie i ponadczasowe, na prezent i na pokolenia.', 'Srebro próby 925 na pokolenia.']],
  'stal'        => ['/stal/u', ['Sztućce i akcesoria ze stali nierdzewnej – trwałe i eleganckie na co dzień.', 'Stal nierdzewna na co dzień.']],
  'pozostale'   => ['/.*/u', ['Elegancka zastawa i dodatki stołowe ze sklepu jubilerskiego Renata Poznań.', 'Elegancka zastawa stołowa.']],
];
$zacheta = [' Zamów na Patery.com.pl.', ' Sklep Patery.com.pl.', ''];
$wynik = []; $ile = []; $prz = [];
foreach ($nazwy as $id => $nz) {
    $nz = trim(preg_replace('/\s+/u', ' ', $nz)); $l = mb_strtolower($nz);
    foreach ($grupy as $g => $def) { if (preg_match($def[0], $l)) { break; } }
    $pr = trim($prod[$id] ?? '');
    // Leader Argenti: nie wszystkie wyroby sa ze srebra 925 - neutralne zdanie
    if (stripos($pr, 'leader') !== false && in_array($g, ['srebro925', 'pozostale'], true)) { $g = 'leader'; $def = [null, ['Elegancka srebrna pamiątka i prezent na lata.', 'Elegancka pamiątka na lata.']]; }
    $glowa = rtrim($nz, '. ') . (($pr !== '' && mb_stripos($nz, explode(' ', $pr)[0]) === false) ? " – $pr" : '') . '.';
    $op = '';
    foreach ($def[1] as $zd) { foreach ($zacheta as $z) { $t = "$glowa $zd$z"; if (mb_strlen($t) <= 160) { $op = $t; break 2; } } }
    if ($op === '') { $op = mb_strlen($glowa) <= 160 ? $glowa : rtrim(mb_substr($glowa, 0, 157), ' ,.–') . '.'; }
    $wynik[$id] = $op; $ile[$g] = ($ile[$g] ?? 0) + 1; if (count($prz[$g] ?? []) < 2) { $prz[$g][] = $op; }
}
echo 'Opisow: ' . count($wynik) . ' ' . json_encode($ile) . "\n";
foreach ($prz as $g => $lst) { foreach ($lst as $t) { echo "[$g] (" . mb_strlen($t) . " zn) $t\n"; } }
$dl = array_map('mb_strlen', $wynik); echo 'Dlugosc: min ' . min($dl) . ', max ' . max($dl) . ', srednio ' . round(array_sum($dl) / count($dl)) . "\n";
if (($argv[2] ?? '') !== 'tak') { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby zapisac.\n"; return; }
$ins = $p->prepare("INSERT INTO catalog_product_entity_varchar (attribute_id, store_id, entity_id, value) VALUES ($aMeta, 0, ?, ?) ON DUPLICATE KEY UPDATE value=VALUES(value)");
$p->beginTransaction(); foreach ($wynik as $id => $t) { $ins->execute([$id, $t]); } $p->commit();
echo 'Zapisano ' . count($wynik) . " opisow. Cofniecie: php ../private_html/meta-grupy.php $argv[1] cofnij\n";
