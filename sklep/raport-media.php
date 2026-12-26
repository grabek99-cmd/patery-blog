<?php
// raport-media.php - TYLKO ODCZYT. Zbiorcze statystyki zamowien do informacji prasowej (BEZ danych osobowych:
// zadnych imion, adresow, maili, tresci dedykacji - tylko liczby i udzialy).
//   php ../private_html/raport-media.php            -> od 2024-01-01
//   php ../private_html/raport-media.php od=2023-01-01
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$raw = implode(' ', array_slice($argv, 1)); $od = preg_match('~od=(\d{4}-\d{2}-\d{2})~', $raw, $m) ? $m[1] : '2024-01-01';
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$zam = $p->query("SELECT entity_id, created_at, base_grand_total t FROM sales_order WHERE created_at >= " . $p->quote($od) . " AND state NOT IN ('canceled','closed') AND base_grand_total > 0")->fetchAll(PDO::FETCH_ASSOC);
$n = count($zam); if ($n < 30) exit("Za malo zamowien ($n) od $od\n");
$ids = implode(',', array_column($zam, 'entity_id'));
$poz = $p->query("SELECT order_id, name, qty_ordered q, base_row_total r, product_options o FROM sales_order_item WHERE parent_item_id IS NULL AND order_id IN ($ids)")->fetchAll(PDO::FETCH_ASSOC);
$KAT = ['łyżeczki dla dzieci' => '~łyżecz|łyżk|lyzecz|lyzk~iu', 'kubki dla dzieci' => '~kub(ek|ecz)~iu', 'grzechotki' => '~grzechot~iu', 'ramki na zdjęcia' => '~ramk~iu',
        'kieliszki i karafki' => '~kielisz|karafk~iu', 'świeczniki' => '~świeczni|swieczni|lichtarz~iu', 'sztućce i komplety' => '~sztuć|sztucc|komplet|zestaw|widel|nóż|noz~iu',
        'tace, patery i misy' => '~tac[ay]|pater|mis[ay]|półmis|polmis|cukiernic~iu', 'judaica' => '~chanuk|menor|kidusz|kiddush|mezuz|seder|eliasza~iu'];
$kat = []; $ded = 0; $dedZam = []; $slowa = ['chrzest' => 0, 'komuni' => 0, 'urodzin' => 0, 'ślub' => 0, 'rocznic' => 0, 'babci' => 0, 'dziad' => 0, 'chrzestn' => 0, 'pamiątk' => 0, 'kocham' => 0];
foreach ($poz as $x) {
    $k = 'inne'; foreach ($KAT as $nk => $re) if (preg_match($re, $x['name'])) { $k = $nk; break; }
    $kat[$k]['szt'] = ($kat[$k]['szt'] ?? 0) + $x['q']; $kat[$k]['zl'] = ($kat[$k]['zl'] ?? 0) + $x['r']; $kat[$k]['zam'][$x['order_id']] = 1;
    $o = json_decode((string)$x['o'], true) ?: @unserialize((string)$x['o']) ?: [];
    foreach (($o['options'] ?? []) as $op) {
        if (preg_match('~tabliczk|grawer|dedyk~iu', ($op['label'] ?? '') . ' ' . ($op['option_type'] ?? ''))) {
            $v = mb_strtolower((string)($op['value'] ?? $op['print_value'] ?? ''));
            if (trim($v) === '' || preg_match('~^(nie|brak|bez)~u', $v)) continue;
            $dedZam[$x['order_id']] = 1; foreach ($slowa as $s => $_) if (mb_strpos($v, $s) !== false) $slowa[$s]++;
        }
    }
}
$suma = array_sum(array_column($zam, 't'));
$mies = []; $dni = []; $godz = []; $lata = [];
foreach ($zam as $z) { $t = strtotime($z['created_at'] . ' UTC'); $mies[(int)date('n', $t)] = ($mies[(int)date('n', $t)] ?? 0) + 1; $dni[(int)date('N', $t)] = ($dni[(int)date('N', $t)] ?? 0) + 1;
    $g = (int)(new DateTime('@' . $t))->setTimezone(new DateTimeZone('Europe/Warsaw'))->format('G'); $godz[$g] = ($godz[$g] ?? 0) + 1; $y = date('Y', $t); $lata[$y]['n'] = ($lata[$y]['n'] ?? 0) + 1; $lata[$y]['zl'] = ($lata[$y]['zl'] ?? 0) + $z['t']; }
$wart = array_column($zam, 't'); sort($wart); $med = $wart[intdiv(count($wart), 2)];
$pct = fn($a, $b) => $b ? round(100 * $a / $b, 1) . '%' : '-';
echo "=== RAPORT DO MEDIOW (od $od, tylko liczby zbiorcze) ===\n";
echo "Zamowien: $n | srednia wartosc: " . round($suma / $n) . " zl | mediana: " . round($med) . " zl\n";
foreach ($lata as $y => $v) echo "  $y: zamowien {$v['n']}, srednio " . round($v['zl'] / $v['n']) . " zl\n";
echo "\nKategorie (udzial w zamowieniach | sztuk | sredni wydatek na pozycje):\n";
uasort($kat, fn($a, $b) => count($b['zam']) <=> count($a['zam']));
foreach ($kat as $k => $v) echo "  $k: " . $pct(count($v['zam']), $n) . " | " . round($v['szt']) . " szt | " . round($v['zl'] / max(1, count($v['zam']))) . " zl\n";
echo "\nZamowienia z grawerem/tabliczka/dedykacja: " . count($dedZam) . " (" . $pct(count($dedZam), $n) . ")\n";
echo "Slowa w dedykacjach (liczba dedykacji zawierajacych slowo, BEZ tresci):\n"; arsort($slowa); foreach ($slowa as $s => $v) if ($v) echo "  $s: $v\n";
$MN = [1=>'sty','lut','mar','kwi','maj','cze','lip','sie','wrz','paz','lis','gru']; echo "\nMiesiace (udzial zamowien): "; ksort($mies); foreach ($mies as $k => $v) echo $MN[$k] . ' ' . $pct($v, $n) . '  '; echo "\n";
$DN = [1=>'pon','wt','sr','czw','pt','sob','ndz']; echo "Dni tygodnia: "; ksort($dni); foreach ($dni as $k => $v) echo $DN[$k] . ' ' . $pct($v, $n) . '  '; echo "\n";
$pory = ['noc 0-6' => [0,6], 'rano 6-12' => [6,12], 'popoludnie 12-18' => [12,18], 'wieczor 18-24' => [18,24]]; echo "Pora zakupu: ";
foreach ($pory as $nz => [$a, $b]) { $s = 0; for ($h = $a; $h < $b; $h++) $s += $godz[$h] ?? 0; echo "$nz " . $pct($s, $n) . "  "; } echo "\n";
