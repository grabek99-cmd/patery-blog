<?php
// tytuly-popraw.php - skraca/porzadkuje tytuly meta (meta_title) widocznych produktow: za dlugie (>60) i za krotkie (<30).
// Uruchamiane w public_html sklepu: php ../private_html/tytuly-popraw.php [tak | cofnij PLIK_KOPII]
// Bez "tak": tylko podglad. Z "tak": kopia starych wartosci (JSON), potem zapis.
// Zasady: 1) usun dopiski sklepu (Patery.com.pl, Poznan, "Wyroby srebrne wloskie"), popraw spacje i kropki;
// 2) gdy dalej >60: producent Hefra z poczatku na koniec, bez wagi na koncu; NIGDY ciecie w polowie ani zamiana na nazwe;
// 3) nie zapisuje, gdy nowy tytul bylby taki sam jak innego produktu;
// 4) za krotkie (<30) - dopisz producenta.
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$S = 1; $MAX = 60; $MIN = 30;
$at = function ($c) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code=" . $p->quote($c))->fetchColumn(); };
$aT = $at('meta_title'); $aN = $at('name'); $aSt = $at('status'); $aV = $at('visibility'); $aM = $at('manufacturer');
if (($argv[1] ?? '') === 'cofnij') {
    $k = json_decode(file_get_contents($argv[2]), true); $n = 0;
    $u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE attribute_id=$aT AND store_id=? AND entity_id=?");
    foreach ($k as $r) { $u->execute([$r['stary'], $r['store'], $r['id']]); $n++; }
    echo "Cofnieto $n tytulow.\n"; return;
}
$wart = function ($a, $tab = 'varchar') use ($p, $S) {
    $r = [];
    foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_$tab WHERE attribute_id=$a AND store_id IN (0,$S)") as $w) {
        if ($w['store_id'] == $S || !isset($r[$w['entity_id']])) { $r[$w['entity_id']] = [$w['value'], (int)$w['store_id']]; }
    } return $r;
};
$tyt = $wart($aT); $naz = $wart($aN); $st = $wart($aSt, 'int'); $vis = $wart($aV, 'int');
$sku = $p->query("SELECT entity_id, sku FROM catalog_product_entity")->fetchAll(PDO::FETCH_KEY_PAIR);
$prod = $aM ? $p->query("SELECT i.entity_id, v.value FROM catalog_product_entity_int i JOIN eav_attribute_option_value v ON v.option_id=i.value AND v.store_id=0 WHERE i.attribute_id=$aM AND i.store_id=0")->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$len = function ($t) { return mb_strlen($t, 'UTF-8'); };
$porzadek = function ($t) {
    $t = preg_replace('/\s+/u', ' ', trim($t));
    $t = preg_replace('/\s+([.,;:])/u', '$1', $t);
    $t = preg_replace('/([.,;:]){2,}/u', '$1', $t);
    return trim($t, " \t-–|,;:");
};
$czysc = function ($t) use ($porzadek) {
    $t = $porzadek($t);
    $t = preg_replace('/(sklep\s+)?(jubilerski\s+)?(renata\s+)?(pozna[nń]\s*)?[,.\-–|]?\s*(https?:\/\/)?(www\.)?patery\.com\.pl\/?/iu', ' ', $t);
    $t = preg_replace('/[.,]?\s*wyroby\s+srebrne\s+w[lł]oskie\.?/iu', '.', $t);
    $t = preg_replace('/[\s,.\-–|]+sklep(\s+\S+){0,2}\s+pozna[nń]\s*$/iu', '', $t);
    $t = preg_replace('/[\s,.\-–|]+(sklep\s+)?(jubilerski\s+)?(renata\s+)?pozna[nń]\s*$/iu', '', $t);
    $t = preg_replace('/[.,\-–]?\s*opakowani[ea]\s+(tekturowe|kartonowe)\.?/iu', '.', $t);
    $t = preg_replace('/[.,]?\s*polskie\s+wyroby\s+ze\s+srebra\.?/iu', '.', $t);
    // "Hefra Zestaw ... Hefra" - producent dwa razy: zostaw ten na koncu
    if (preg_match('/^(hefra)\s+(.*\bhefra\b.*)$/iu', $t, $m)) { $t = $m[2]; }
    $t = $porzadek($t);
    return rtrim($t, ' .');
};
$tnij = function ($t, $max) use ($len) {
    if ($len($t) <= $max) { return $t; }
    // lagodne skroty: bez slowa "wzor", bez wagi na koncu
    foreach (['/\s+wz[oó]r\s+/iu' => ' ', '/[\s,\-–]+\d+([.,]\d+)?\s*(gram|gr|g)\.?$/iu' => ''] as $re => $na) {
        $t2 = preg_replace($re, $na, $t); if ($t2 !== $t) { $t = $t2; if ($len($t) <= $max) { return $t; } }
    }
    $s = mb_substr($t, 0, $max + 1, 'UTF-8');
    $s = mb_substr($s, 0, (int)mb_strrpos($s, ' ', 0, 'UTF-8'), 'UTF-8');
    // nie konczymy na spojniku/przyimku/znaku
    for ($i = 0; $i < 4; $i++) {
        $s = rtrim($s, " \t-–|,;:.(");
        if (preg_match('/\s(i|w|z|ze|do|na|od|dla|o|a|oraz|lub|by|of|the|and|-|–|x|\d+([.,]\d+)?)$/iu', $s)) { $s = preg_replace('/\s\S+$/u', '', $s); } else { break; }
    }
    return rtrim($s, " \t-–|,;:.(");
};
$kolizje = 0; $zajete = [];
foreach ($tyt as $i => $v) { if ((int)($st[$i][0] ?? 1) == 1 && (int)($vis[$i][0] ?? 4) != 1) { $zajete[mb_strtolower(trim((string)$v[0]))] = $i; } }
$pozostal = 0; $wyniki = []; $sposob = ['czyszczenie' => 0, 'producent (krotki)' => 0, 'bez zmian' => 0];
foreach ($sku as $id => $s) {
    if ((int)($st[$id][0] ?? 1) != 1 || (int)($vis[$id][0] ?? 4) == 1 || !isset($tyt[$id])) { continue; }
    [$stary, $store] = $tyt[$id]; $stary = (string)$stary; $n0 = $len(trim($stary));
    if ($n0 >= $MIN && $n0 <= $MAX) { continue; }
    $nazwa = $porzadek((string)($naz[$id][0] ?? ''));
    $pr = trim(preg_replace('/\s+(polska|w[lł]ochy|italy|poland)$/iu', '', (string)($prod[$id] ?? '')));
    if (stripos($pr, 'wyr') === 0) { $pr = ''; }
    if ($n0 < $MIN) {
        $t = $porzadek($stary);
        if ($pr !== '' && mb_stripos($t, $pr) === false && $len("$t – $pr") <= $MAX) { $t = "$t – $pr"; $how = 'producent (krotki)'; } else { $how = 'bez zmian'; }
    } else {
        $t = $czysc($stary); $how = 'czyszczenie';
        // tylko lagodne skroty (bez slowa "Hefra" na poczatku -> na koniec), nigdy ciecie w polowie
        if ($len($t) > $MAX && preg_match('/^hefra\s+(.+)$/iu', $t, $m) && $len($m[1] . ' – Hefra') <= $MAX) { $t = $m[1] . ' – Hefra'; }
        if ($len($t) > $MAX) { $t2 = preg_replace('/[\s,\-–]+\d+([.,]\d+)?\s*(gram|gr|g)\.?$/iu', '', $t); if ($len($t2) <= $MAX && $len($t2) >= $MIN) { $t = $t2; } }
        if ($len($t) > $MAX) { $pozostal++; }
    }
    if ($t === trim($stary) || $t === '') { $sposob['bez zmian']++; continue; }
    $klucz = mb_strtolower($t);
    if (isset($zajete[$klucz]) && $zajete[$klucz] != $id) { $sposob['bez zmian']++; $kolizje++; continue; }
    $zajete[$klucz] = $id;
    $sposob[$how]++;
    $wyniki[] = ['id' => $id, 'store' => $store, 'sku' => $s, 'stary' => $stary, 'nowy' => $t, 'jak' => $how];
}
$dl = array_map(function ($w) use ($len) { return $len($w['nowy']); }, $wyniki);
echo "Po zmianie dalej >$MAX zn: $pozostal (bez ciecia w polowie). Pominiete, bo powstalby powtorzony tytul: $kolizje\n";
echo "Do zmiany: " . count($wyniki) . " " . json_encode($sposob, JSON_UNESCAPED_UNICODE) . "\n";
if ($dl) { echo "Nowa dlugosc: min " . min($dl) . ", max " . max($dl) . ", srednio " . round(array_sum($dl) / count($dl)) . "\n"; }
$grupy = [];
foreach ($wyniki as $w) { $grupy[$w['jak']][] = $w; }
mt_srand(7);
foreach ($grupy as $jak => $l) {
    echo "\n== $jak (" . count($l) . ") ==\n";
    $ile = 14;
    $los = count($l) > $ile ? array_rand($l, $ile) : array_keys($l);
    foreach ((array)$los as $i) { $w = $l[$i]; echo "{$w['sku']}\n  bylo (" . $len(trim($w['stary'])) . "): " . trim($w['stary']) . "\n  bedzie (" . $len($w['nowy']) . "): {$w['nowy']}\n"; }
}
// powtorzenia po zmianie
$wszystkie = [];
$zm = []; foreach ($wyniki as $w) { $zm[$w['id']] = $w['nowy']; }
foreach ($tyt as $id => $v) { if ((int)($st[$id][0] ?? 1) == 1 && (int)($vis[$id][0] ?? 4) != 1) { $wszystkie[mb_strtolower($zm[$id] ?? trim((string)$v[0]))][] = 1; } }
echo "\nPowtorzone tytuly po zmianie: " . count(array_filter($wszystkie, function ($l) { return count($l) > 1; })) . "\n";
if (($argv[1] ?? '') !== 'tak') { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby zapisac.\n"; return; }
$plik = __DIR__ . '/tytuly-kopia-' . date('Ymd-His') . '.json';
file_put_contents($plik, json_encode(array_map(function ($w) { return ['id' => $w['id'], 'store' => $w['store'], 'stary' => $w['stary']]; }, $wyniki), JSON_UNESCAPED_UNICODE)); chmod($plik, 0600);
$u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE attribute_id=$aT AND store_id=? AND entity_id=?");
$p->beginTransaction(); foreach ($wyniki as $w) { $u->execute([$w['nowy'], $w['store'], $w['id']]); } $p->commit();
echo "Zapisano " . count($wyniki) . " tytulow. Kopia: $plik\nCofniecie: php ../private_html/tytuly-popraw.php cofnij $plik\n";
