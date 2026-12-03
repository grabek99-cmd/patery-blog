<?php
// kwarantanna-uploadow.php - porzadki po probach ataku (SessionReaper itp.) w katalogach wgrywania plikow:
//   pub/media/customer_address i pub/media/custom_options
// Uruchamiane w public_html sklepu:
//   php ../private_html/kwarantanna-uploadow.php            - podglad (nic nie zmienia)
//   php ../private_html/kwarantanna-uploadow.php tak        - przenosi podejrzane pliki do ~/private_html/kwarantanna-DATA (nie kasuje)
//   php ../private_html/kwarantanna-uploadow.php zablokuj   - odbiera prawo zapisu tym katalogom (nowe pliki nie dadza sie wgrac)
//   php ../private_html/kwarantanna-uploadow.php odblokuj   - przywraca prawo zapisu
$root = getcwd(); $priv = dirname($root) . '/private_html';
$dirs = ["$root/pub/media/customer_address", "$root/pub/media/custom_options"];
$tryb = $argv[1] ?? '';
$pliki = []; $podejrz = []; $typy = [];
foreach ($dirs as $d) {
    if (!is_dir($d)) { echo "brak katalogu " . substr($d, strlen($root) + 1) . "\n"; continue; }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD) as $f) {
        $path = $f->getPathname(); $rel = substr($path, strlen($root) + 1); $pliki[] = $rel;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)); $typy[$ext ?: '(bez rozszerzenia)'] = ($typy[$ext ?: '(bez rozszerzenia)'] ?? 0) + 1;
        $c = (string)@file_get_contents($path, false, null, 0, 8192);
        if ($f->getFilename() === '.htaccess') {
            // .htaccess Magento (Deny from all / Require all denied) chroni katalog - zostaje; podejrzany tylko z dyrektywami wlaczajacymi PHP
            $zly = (bool)preg_match('/AddType|AddHandler|SetHandler|php_value|php_flag|auto_prepend|auto_append/i', $c);
            echo "   .htaccess " . substr($rel, 0, -10) . ": " . ($zly ? 'PODEJRZANY' : 'ochronny (zostaje)') . " - " . trim(preg_replace('/\s+/', ' ', substr($c, 0, 80))) . "\n";
        } else {
        $zly = preg_match('/^sess_/i', $f->getFilename()) || preg_match('/\.(php\d?|phtml|phar|inc|user\.ini)$/i', $f->getFilename())
            || preg_match('/<\?php|<\?=|eval\s*\(|base64_decode|gzinflate|O:\d+:"|system\s*\(|shell_exec/i', $c);
        }
        if ($zly) { $podejrz[] = $rel; }
    }
}
echo "Plikow w katalogach wgrywania: " . count($pliki) . " | podejrzanych: " . count($podejrz) . "\nRodzaje wszystkich plikow: " . json_encode($typy) . "\n";
$ok = array_diff($pliki, $podejrz);
echo "Pliki NIEpodejrzane (zostaja): " . count($ok) . "\n"; foreach (array_slice($ok, 0, 15) as $x) { echo "   $x  (" . date('Y-m-d', filemtime("$root/$x")) . ", " . filesize("$root/$x") . " B)\n"; }
if ($tryb === 'tak') {
    $kw = "$priv/kwarantanna-" . date('Ymd-His'); mkdir($kw, 0700, true); $n = 0;
    foreach ($podejrz as $rel) { $cel = "$kw/" . str_replace('/', '__', $rel); if (@rename("$root/$rel", $cel)) { chmod($cel, 0400); $n++; } else { echo "   NIE udalo sie przeniesc: $rel\n"; } }
    echo "Przeniesiono do kwarantanny: $n plikow -> $kw (pliki tylko do odczytu, nie sa wykonywane)\n";
} elseif ($tryb === 'zablokuj' || $tryb === 'odblokuj') {
    $m = $tryb === 'zablokuj' ? 0555 : 0775; $n = 0;
    foreach ($dirs as $d) { if (!is_dir($d)) continue; @chmod($d, $m); $n++;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST, RecursiveIteratorIterator::CATCH_GET_CHILD) as $f) { if ($f->isDir()) { @chmod($f->getPathname(), $m); $n++; } } }
    clearstatcache(); echo ($tryb === 'zablokuj' ? 'Zablokowano zapis' : 'Odblokowano zapis') . " w $n katalogach. customer_address: " . substr(sprintf('%o', fileperms($dirs[0])), -4) . "\n";
} else { echo "Podejrzane (pierwsze 10):\n"; foreach (array_slice($podejrz, 0, 10) as $x) { echo "   ! $x\n"; } echo "Podglad - nic nie zmieniono. 'tak' = kwarantanna, 'zablokuj' = blokada zapisu.\n"; }
