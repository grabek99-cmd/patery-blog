<?php
// feed-probka.php - TYLKO ODCZYT: kolumny i 2 przykladowe wiersze plikow CSV dla Merchant Center.
//   php ../private_html/feed-probka.php pub/szt1.csv pub/dzieci1.csv ...
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
foreach (array_slice($argv, 1) as $f) {
    if (!is_file($f)) { echo "BRAK $f\n"; continue; }
    $h = fopen($f, 'r'); $pierwsza = fgets($h); rewind($h);
    $sep = substr_count($pierwsza, "\t") > substr_count($pierwsza, ',') ? "\t" : ',';
    $nag = array_map(fn($x) => trim($x, "\xEF\xBB\xBF \""), fgetcsv($h, 0, $sep));
    $n = 0; $przyk = []; $ids = [];
    while (($r = fgetcsv($h, 0, $sep)) !== false) { $n++; if (count($przyk) < 2) $przyk[] = $r; $ids[] = $r[0] ?? ''; }
    fclose($h);
    echo "=== $f | separator: " . ($sep === "\t" ? 'TAB' : 'przecinek') . " | wierszy: $n | unikalnych id: " . count(array_unique($ids)) . "\n";
    foreach ($przyk as $i => $r) { echo "  -- wiersz " . ($i + 1) . ":\n"; foreach ($nag as $k => $col) if ($col !== '') echo "     $col: " . mb_substr(trim(preg_replace('~\s+~u', ' ', strip_tags((string)($r[$k] ?? '')))), 0, 110) . "\n"; }
}
