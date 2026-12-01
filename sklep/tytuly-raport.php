<?php
// tytuly-raport.php - raport tytulow meta (meta_title) produktow. NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/tytuly-raport.php [STORE=1]
// Tytul na stronie = meta_title widoku (albo admin) -> gdy pusty, nazwa produktu; do tego prefiks/sufiks z konfiguracji.
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$S = (int)($argv[1] ?? 1);
$at = function ($c) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code=" . $p->quote($c))->fetchColumn(); };
$aT = $at('meta_title'); $aN = $at('name'); $aSt = $at('status'); $aV = $at('visibility');
$wart = function ($a) use ($p, $S) {
    $r = [];
    foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$a AND store_id IN (0,$S)") as $w) {
        if ($w['store_id'] == $S || !isset($r[$w['entity_id']])) { $r[$w['entity_id']] = trim((string)$w['value']); }
    } return $r;
};
$int = function ($a) use ($p, $S) {
    $r = [];
    foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_int WHERE attribute_id=$a AND store_id IN (0,$S)") as $w) {
        if ($w['store_id'] == $S || !isset($r[$w['entity_id']])) { $r[$w['entity_id']] = (int)$w['value']; }
    } return $r;
};
$tyt = $wart($aT); $naz = $wart($aN); $st = $int($aSt); $vis = $int($aV);
$sku = $p->query("SELECT entity_id, sku FROM catalog_product_entity")->fetchAll(PDO::FETCH_KEY_PAIR);
$cfg = function ($path) use ($p, $S) { $v = $p->query("SELECT value FROM core_config_data WHERE path=" . $p->quote($path) . " AND ((scope='stores' AND scope_id=$S) OR (scope='websites') OR scope='default') ORDER BY FIELD(scope,'stores','websites','default') LIMIT 1")->fetchColumn(); return $v === false ? '' : (string)$v; };
$pre = $cfg('design/head/title_prefix'); $suf = $cfg('design/head/title_suffix');
echo "Widok $S | prefiks: \"$pre\" | sufiks: \"$suf\"\n";
$st_ = ['wszystkie' => 0, 'wylaczone/niewidoczne (pominiete)' => 0, 'z wlasnym meta_title' => 0, 'pusty -> nazwa produktu' => 0];
$dl = ['<30' => 0, '30-60 (dobrze)' => 0, '61-70' => 0, '>70 (za dlugi)' => 0];
$przyk = ['<30' => [], '61-70' => [], '>70 (za dlugi)' => []]; $licz = []; $rowne = 0; $smieci = [];
foreach ($sku as $id => $s) {
    $st_['wszystkie']++;
    if (($st[$id] ?? 1) != 1 || ($vis[$id] ?? 4) == 1) { $st_['wylaczone/niewidoczne (pominiete)']++; continue; }
    $t = $tyt[$id] ?? '';
    if ($t !== '') { $st_['z wlasnym meta_title']++; if (mb_strtolower($t) === mb_strtolower($naz[$id] ?? '')) { $rowne++; } }
    else { $st_['pusty -> nazwa produktu']++; $t = $naz[$id] ?? ''; }
    $pelny = trim($pre . ($pre !== '' ? ' ' : '') . $t . ($suf !== '' ? ' ' : '') . $suf);
    $n = mb_strlen($pelny);
    $k = $n < 30 ? '<30' : ($n <= 60 ? '30-60 (dobrze)' : ($n <= 70 ? '61-70' : '>70 (za dlugi)'));
    $dl[$k]++; if (isset($przyk[$k]) && count($przyk[$k]) < 6) { $przyk[$k][] = "($n) $s: $pelny"; }
    $licz[mb_strtolower($pelny)][] = $s;
    if (preg_match('/www\.|patery\.com|renata|sklep|  |\|.*\|/iu', $t) && count($smieci) < 8) { $smieci[] = "$s: $t"; }
}
foreach ($st_ as $k => $v) { echo str_pad($k, 36) . " $v\n"; }
echo "meta_title identyczny z nazwa: $rowne\n\nDlugosc tytulu na stronie (z prefiksem/sufiksem):\n";
foreach ($dl as $k => $v) { echo "  " . str_pad($k, 16) . " $v\n"; }
foreach ($przyk as $k => $l) { if ($l) { echo "\nPrzyklady $k:\n  " . implode("\n  ", $l) . "\n"; } }
$dup = array_filter($licz, function ($l) { return count($l) > 1; });
echo "\nPowtorzone tytuly: " . count($dup) . " tytulow, " . array_sum(array_map('count', $dup)) . " produktow\n";
foreach (array_slice($dup, 0, 8, true) as $t => $l) { echo "  " . count($l) . "x \"$t\" (" . implode(', ', array_slice($l, 0, 4)) . ")\n"; }
if ($smieci) { echo "\nTytuly z dopiskami sklepu/adresu:\n  " . implode("\n  ", $smieci) . "\n"; }
