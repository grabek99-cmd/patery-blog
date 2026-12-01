<?php
// meta-en.php - angielskie opisy meta (widok "en", store 4) wg grupy w ANGIELSKIEJ nazwie produktu.
// Dotyczy produktow, ktore maja angielska nazwe, a nie maja angielskiego opisu albo maja krotszy niz 100 znakow.
// Produkty bez angielskiej nazwy sa pomijane (nie wstawiamy polskiego tekstu do wersji angielskiej).
// Uruchamiane w public_html sklepu: php ../private_html/meta-en.php [tak | cofnij PLIK_KOPII]
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$S = 4;
$at = function ($c) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code=" . $p->quote($c))->fetchColumn(); };
$aMeta = $at('meta_description'); $aName = $at('name'); $aMan = $at('manufacturer');
if (($argv[1] ?? '') === 'cofnij') {
    $k = json_decode(file_get_contents($argv[2]), true); $n = 0;
    $del = $p->prepare("DELETE FROM catalog_product_entity_varchar WHERE attribute_id=$aMeta AND store_id=$S AND entity_id=?");
    $upd = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE attribute_id=$aMeta AND store_id=$S AND entity_id=?");
    foreach ($k as $id => $old) { if ($old === null) { $del->execute([$id]); } else { $upd->execute([$old, $id]); } $n++; }
    echo "Cofnieto $n opisow.\n"; return;
}
$nazwy = $p->query("SELECT entity_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$aName AND store_id=$S AND TRIM(value)<>''")->fetchAll(PDO::FETCH_KEY_PAIR);
$meta = $p->query("SELECT entity_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$aMeta AND store_id=$S")->fetchAll(PDO::FETCH_KEY_PAIR);
$prod = $aMan ? $p->query("SELECT i.entity_id, v.value FROM catalog_product_entity_int i JOIN eav_attribute_option_value v ON v.option_id=i.value AND v.store_id=0 WHERE i.attribute_id=$aMan AND i.store_id=0")->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$wszystkie = (int)$p->query('SELECT COUNT(*) FROM catalog_product_entity')->fetchColumn();
$grupy = [
  'devotional'    => ['/holy|christ|jesus|mary|madonna|angel|saint|cross|crucifix|icon|motherhood|religious|devotional|guardian|pope|john paul|jan pawe|papie|virgin|communion|madonn/u', ['A meaningful keepsake and gift for christening, communion and family occasions.', 'A meaningful family keepsake.']],
  'silver-plated' => ['/plated|silverplate/u', ['Silver-plated tableware – elegant for everyday use and special occasions.', 'Elegant silver-plated tableware.']],
  'frame'         => ['/frame/u', ['Silver photo frame – a personal gift and keepsake for years.', 'Silver photo frame – a keepsake.']],
  'kids'          => ['/child|baby|kid|christen|baptism|rattle/u', ['Silver gift for a child – for christening, first birthday and birthdays.', 'Silver gift for a child.']],
  'silver-925'    => ['/silver|925|sterling/u', ['925 sterling silver – durable, elegant and timeless, a gift for generations.', '925 sterling silver for generations.']],
  'steel'         => ['/steel|stainless/u', ['Stainless steel cutlery and accessories – durable and elegant for everyday use.', 'Durable stainless steel.']],
  'other'         => ['/.*/u', ['Elegant gifts and home accessories from a Polish jewellery shop.', 'An elegant gift.']],
];
$cta = [' Order at Patery.com.pl.', ' Shop at Patery.com.pl.', ''];
$wynik = []; $ile = []; $prz = []; $brakEn = 0; $dobre = 0;
$ids = $p->query('SELECT entity_id FROM catalog_product_entity')->fetchAll(PDO::FETCH_COLUMN);
foreach ($ids as $id) {
    $m = trim((string)($meta[$id] ?? ''));
    if (mb_strlen($m) >= 100) { $dobre++; continue; }
    if (!isset($nazwy[$id])) { $brakEn++; continue; }
    $nz = trim(preg_replace('/\s+/u', ' ', $nazwy[$id])); $l = mb_strtolower($nz);
    foreach ($grupy as $g => $def) { if (preg_match($def[0], $l)) { break; } }
    $pr = trim($prod[$id] ?? '');
    // Leader Argenti: nie wszystkie wyroby sa ze srebra 925 - neutralne zdanie zamiast "925 sterling silver" / "tableware"
    if (stripos($pr, 'leader') !== false && in_array($g, ['silver-925', 'other'], true)) { $g = 'leader'; $def = [null, ['An elegant silver keepsake and gift for years.', 'An elegant keepsake.']]; }
    $pr = preg_match('/wyr[oó]b/iu', $pr) ? '' : trim(preg_replace('/\s+(Polska|Włochy|Wlochy|Niemcy|Hiszpania|Francja|Anglia)$/u', '', $pr));
    $glowa = rtrim($nz, '. ') . (($pr !== '' && mb_stripos($nz, explode(' ', $pr)[0]) === false) ? " by $pr" : '') . '.';
    $op = '';
    foreach ($def[1] as $zd) { foreach ($cta as $z) { $t = "$glowa $zd$z"; if (mb_strlen($t) <= 160) { $op = $t; break 2; } } }
    if ($op === '') { $op = mb_strlen($glowa) <= 160 ? $glowa : rtrim(mb_substr($glowa, 0, 157), ' ,.–') . '.'; }
    $wynik[$id] = $op; $ile[$g] = ($ile[$g] ?? 0) + 1; if (count($prz[$g] ?? []) < 2) { $prz[$g][] = $op; }
}
echo "Produktow: $wszystkie | dobre EN (>=100 zn, bez zmian): $dobre | bez angielskiej nazwy (pominiete): $brakEn | do zapisu: " . count($wynik) . ' ' . json_encode($ile) . "\n";
foreach ($prz as $g => $lst) { foreach ($lst as $t) { echo "[$g] (" . mb_strlen($t) . " zn) $t\n"; } }
if (!$wynik) { return; }
$dl = array_map('mb_strlen', $wynik); echo 'Dlugosc: min ' . min($dl) . ', max ' . max($dl) . ', srednio ' . round(array_sum($dl) / count($dl)) . "\n";
if (($argv[1] ?? '') !== 'tak') { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby zapisac.\n"; return; }
$kop = []; foreach ($wynik as $id => $t) { $kop[$id] = array_key_exists($id, $meta) ? $meta[$id] : null; }
$plik = dirname(getcwd()) . '/private_html/meta-en-kopia-' . date('Ymd-His') . '.json';
file_put_contents($plik, json_encode($kop, JSON_UNESCAPED_UNICODE)); chmod($plik, 0600);
$ins = $p->prepare("INSERT INTO catalog_product_entity_varchar (attribute_id, store_id, entity_id, value) VALUES ($aMeta, $S, ?, ?) ON DUPLICATE KEY UPDATE value=VALUES(value)");
$p->beginTransaction(); foreach ($wynik as $id => $t) { $ins->execute([$id, $t]); } $p->commit();
echo 'Zapisano ' . count($wynik) . " angielskich opisow. Kopia: $plik\nCofniecie: php ../private_html/meta-en.php cofnij $plik\n";
