<?php
// tytuly-duble.php - rozroznia powtorzone tytuly meta (meta_title) widocznych produktow.
// Uruchamiane w public_html sklepu: php ../private_html/tytuly-duble.php [tak | cofnij PLIK_KOPII]
// Bez "tak": tylko podglad WSZYSTKICH grup. Z "tak": kopia starych wartosci (JSON), potem zapis.
// Sposob: do tytulu dopisujemy slowa z NAZWY produktu, ktorych nie ma w nazwach pozostalych produktow z grupy
// (np. wymiar, waga, "mlotkowany"). Gdy nazwy sa takie same - dopisujemy kod produktu (SKU).
// Jeden produkt w grupie bez roznicy zostaje bez zmian.
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$S = 1;
$at = function ($c) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code=" . $p->quote($c))->fetchColumn(); };
$aT = $at('meta_title'); $aN = $at('name'); $aSt = $at('status'); $aV = $at('visibility');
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
$low = function ($t) { return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string)$t)), 'UTF-8'); };
$slowa = function ($t) { return preg_split('/[\s,.;:()\/]+/u', trim((string)$t), -1, PREG_SPLIT_NO_EMPTY); };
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
$grupy = []; $zajete = [];
foreach ($tyt as $id => [$t, $store]) {
    if ((int)($st[$id][0] ?? 1) != 1 || (int)($vis[$id][0] ?? 4) == 1 || trim((string)$t) === '' || !isset($sku[$id])) { continue; }
    $grupy[$low($t)][] = $id; $zajete[$low($t)] = 1;
}
$grupy = array_filter($grupy, function ($l) { return count($l) > 1; });
$wyniki = []; $nrg = 0;
foreach ($grupy as $klucz => $ids) {
    $nrg++;
    $zbiory = [];
    foreach ($ids as $id) { $zbiory[$id] = array_map($low, $slowa($naz[$id][0] ?? '')); }
    $bezRoznicy = [];
    echo "\n[$nrg] \"" . trim($tyt[$ids[0]][0]) . "\"\n";
    foreach ($ids as $id) {
        $inne = []; foreach ($ids as $j) { if ($j != $id) { $inne = array_merge($inne, $zbiory[$j]); } }
        $tl = $low($tyt[$id][0]);
        $dop = [];
        foreach ($slowa($naz[$id][0] ?? '') as $w) {
            $wl = $low($w);
            if (!in_array($wl, $inne, true) && mb_strpos($tl, $wl) === false && !in_array($w, $dop, true)) { $dop[] = $w; }
        }
        $baza = $czysc((string)$tyt[$id][0]);
        // same liczby (np. "1", "2") nic nie mowia klientowi - wtedy kod produktu
        if ($dop && !preg_match('/\pL/u', implode('', $dop))) { $dop = []; }
        if ($dop) { $nowy = $baza . ' – ' . implode(' ', $dop); }
        else { $bezRoznicy[] = $id; continue; }
        $wyniki[$id] = ['id' => $id, 'store' => $tyt[$id][1], 'sku' => $sku[$id], 'stary' => $tyt[$id][0], 'nowy' => $nowy];
    }
    // bez roznicy w nazwie: pierwszy zostaje, pozostalym dopisujemy kod produktu
    foreach ($bezRoznicy as $i => $id) {
        $baza = $czysc((string)$tyt[$id][0]);
        $nowy = $i == 0 ? $baza : "$baza – {$sku[$id]}";
        // oczyszczony tytul taki sam jak produktu spoza grupy -> zostaw stary
        if ($i == 0 && isset($zajete[$low($nowy)]) && $low($nowy) !== $klucz) { continue; }
        if ($nowy === trim((string)$tyt[$id][0])) { continue; }
        $wyniki[$id] = ['id' => $id, 'store' => $tyt[$id][1], 'sku' => $sku[$id], 'stary' => $tyt[$id][0], 'nowy' => $nowy];
    }
    foreach ($ids as $id) {
        echo "  " . str_pad($sku[$id], 18) . (isset($wyniki[$id]) ? "-> " . $wyniki[$id]['nowy'] . " (" . mb_strlen($wyniki[$id]['nowy']) . ")" : "   bez zmian") . "\n";
    }
}
// kontrola: czy po zmianie nadal sa powtorzenia
$po = [];
foreach ($tyt as $id => [$t, $store]) {
    if ((int)($st[$id][0] ?? 1) != 1 || (int)($vis[$id][0] ?? 4) == 1 || trim((string)$t) === '' || !isset($sku[$id])) { continue; }
    $po[$low($wyniki[$id]['nowy'] ?? $t)][] = $id;
}
echo "\nGrup powtorzen: " . count($grupy) . " | tytulow do zmiany: " . count($wyniki) . " | powtorzen po zmianie: " . count(array_filter($po, function ($l) { return count($l) > 1; })) . "\n";
$zostalo = array_filter($po, function ($l) { return count($l) > 1; });
foreach ($zostalo as $t => $l) { echo "  NADAL POWTORZONY: \"$t\" (" . implode(', ', array_map(function ($i) use ($sku) { return $sku[$i]; }, $l)) . ")\n"; }
if (($argv[1] ?? '') !== 'tak') { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby zapisac.\n"; return; }
$plik = __DIR__ . '/tytuly-duble-kopia-' . date('Ymd-His') . '.json';
file_put_contents($plik, json_encode(array_values(array_map(function ($w) { return ['id' => $w['id'], 'store' => $w['store'], 'stary' => $w['stary']]; }, $wyniki)), JSON_UNESCAPED_UNICODE)); chmod($plik, 0600);
$u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE attribute_id=$aT AND store_id=? AND entity_id=?");
$p->beginTransaction(); foreach ($wyniki as $w) { $u->execute([$w['nowy'], $w['store'], $w['id']]); } $p->commit();
echo "Zapisano " . count($wyniki) . " tytulow. Kopia: $plik\nCofniecie: php ../private_html/tytuly-duble.php cofnij $plik\n";
