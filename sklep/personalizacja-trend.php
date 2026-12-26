<?php
// personalizacja-trend.php - TYLKO ODCZYT. Jak rosnie udzial personalizacji (grawer/tabliczka/dedykacja)
// od chwili wprowadzenia tej opcji. Same liczby zbiorcze, BEZ tresci dedykacji i danych klientow.
//   php ../private_html/personalizacja-trend.php
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','–'=>'-']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$RE = '~tabliczk|grawer|dedyk~iu';

// 1. Produkty, ktore maja opcje personalizacji (opcja klienta z tytulem grawer/tabliczka/dedykacja)
$opt = $p->query("SELECT o.product_id, t.title FROM catalog_product_option o JOIN catalog_product_option_title t ON t.option_id = o.option_id AND t.store_id = 0")->fetchAll(PDO::FETCH_ASSOC);
$zOpcja = []; foreach ($opt as $o) if (preg_match($RE, $o['title'])) $zOpcja[(int)$o['product_id']] = 1;
echo "Produkty z opcja personalizacji w katalogu: " . count($zOpcja) . "\n";

// 2. Pozycje zamowien (bez anulowanych), od 2022
$poz = $p->query("SELECT i.order_id, i.product_id, i.product_options o, s.created_at
  FROM sales_order_item i JOIN sales_order s ON s.entity_id = i.order_id
  WHERE i.parent_item_id IS NULL AND s.state NOT IN ('canceled','closed') AND s.base_grand_total > 0 AND s.created_at >= '2022-01-01'")->fetchAll(PDO::FETCH_ASSOC);

$kw = []; $pierwsza = null; $zam = []; $zamPers = []; $pozOpc = []; $pozOpcPers = [];
foreach ($poz as $x) {
    $t = strtotime($x['created_at'] . ' UTC'); $q = date('Y', $t) . '-Q' . ceil(date('n', $t) / 3);
    $zam[$q][$x['order_id']] = 1;
    $o = json_decode((string)$x['o'], true) ?: @unserialize((string)$x['o']) ?: [];
    $pers = false;
    foreach (($o['options'] ?? []) as $op) {
        if (!preg_match($RE, ($op['label'] ?? '') . ' ' . ($op['option_type'] ?? ''))) continue;
        $v = mb_strtolower(trim((string)($op['value'] ?? $op['print_value'] ?? '')));
        if ($v === '' || preg_match('~^(nie|brak|bez)~u', $v)) continue;
        $pers = true;
    }
    if ($pers) { $zamPers[$q][$x['order_id']] = 1; if ($pierwsza === null || $t < $pierwsza) $pierwsza = $t; }
    if (isset($zOpcja[(int)$x['product_id']])) { $pozOpc[$q] = ($pozOpc[$q] ?? 0) + 1; if ($pers) $pozOpcPers[$q] = ($pozOpcPers[$q] ?? 0) + 1; }
}
if ($pierwsza === null) exit("Brak zamowien z personalizacja.\n");
$pct = fn($a, $b) => $b ? round(100 * $a / $b, 1) . '%' : '-';
echo "Pierwsze zamowienie z personalizacja: " . date('Y-m', $pierwsza) . "\n\n";
echo "Kwartal | zam. z personalizacja / wszystkie zam. | produkty z opcja: ile razy wybrano personalizacje\n";
ksort($zam);
$od = date('Y', $pierwsza) . '-Q' . ceil(date('n', $pierwsza) / 3);
$sZ = $sP = $sO = $sOP = 0;
foreach ($zam as $q => $v) {
    if ($q < $od) continue;
    $a = count($zamPers[$q] ?? []); $b = count($v); $c1 = $pozOpcPers[$q] ?? 0; $d = $pozOpc[$q] ?? 0;
    $sZ += $b; $sP += $a; $sO += $d; $sOP += $c1;
    echo "  $q | " . $pct($a, $b) . " | " . $pct($c1, $d) . "\n";
}
echo "\nRAZEM od wprowadzenia opcji (" . date('Y-m', $pierwsza) . "): zamowienia z personalizacja " . $pct($sP, $sZ) . " | gdy produkt ma opcje: " . $pct($sOP, $sO) . "\n";
// ostatnie 12 miesiecy
$gr = strtotime('-12 months'); $a = $b = $c1 = $d = 0; $seen = []; $seenP = [];
foreach ($poz as $x) { $t = strtotime($x['created_at'] . ' UTC'); if ($t < $gr) continue;
    $seen[$x['order_id']] = 1;
    $o = json_decode((string)$x['o'], true) ?: @unserialize((string)$x['o']) ?: []; $pers = false;
    foreach (($o['options'] ?? []) as $op) { if (!preg_match($RE, ($op['label'] ?? '') . ' ' . ($op['option_type'] ?? ''))) continue;
        $v = mb_strtolower(trim((string)($op['value'] ?? $op['print_value'] ?? ''))); if ($v === '' || preg_match('~^(nie|brak|bez)~u', $v)) continue; $pers = true; }
    if ($pers) $seenP[$x['order_id']] = 1;
    if (isset($zOpcja[(int)$x['product_id']])) { $d++; if ($pers) $c1++; } }
echo "OSTATNIE 12 MIESIECY: zamowienia z personalizacja " . $pct(count($seenP), count($seen)) . " | gdy produkt ma opcje: " . $pct($c1, $d) . "\n";
