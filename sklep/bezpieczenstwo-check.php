<?php
// bezpieczenstwo-check.php - kontrola po alertach Malware Protection (SessionReaper CVE-2025-54236 i podobne). NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/bezpieczenstwo-check.php
$root = getcwd();
$e = include "$root/app/etc/env.php";
echo "=== Sklep: $root\n";
// 1. wersja Magento
$lock = json_decode(@file_get_contents("$root/composer.lock"), true); $ver = '?';
foreach (($lock['packages'] ?? []) as $pk) { if (in_array($pk['name'], ['magento/product-community-edition', 'magento/magento2-base'], true)) { $ver = $pk['version']; break; } }
echo "Wersja Magento: $ver  (bezpieczne od: 2.4.8-p3 / 2.4.7-p8 lub z latka VULN-32437)\n";
echo "Latka VULN-32437 w katalogu: " . (glob("$root/{VULN-32437*,patches/*32437*,m2-hotfixes/*32437*}", GLOB_BRACE) ? 'TAK' : 'nie znaleziono pliku latki') . "\n";
// 2. sesje
$s = $e['session']['save'] ?? 'files';
echo "Zapis sesji: $s" . ($s === 'files' ? "  <- PLIKI (atak SessionReaper wymaga sesji w plikach)" : '') . "\n";
// 3. katalog wgrywania adresow klientow
$dir = "$root/pub/media/customer_address"; $n = 0; $podejrz = [];
if (is_dir($dir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { $n++; $c = @file_get_contents($f->getPathname(), false, null, 0, 4096);
        if (preg_match('/<\?php|<\?=|eval\s*\(|base64_decode|O:\d+:"/i', (string)$c) || preg_match('/^sess_|\.(php|phtml|phar|inc)$/i', $f->getFilename())) { $podejrz[] = substr($f->getPathname(), strlen($root) + 1) . '  (' . date('Y-m-d H:i', $f->getMTime()) . ')'; } }
}
sort($podejrz); echo "pub/media/customer_address: " . (is_dir($dir) ? "$n plikow, podejrzane: " . count($podejrz) . " (pokazuje 5 przykladowych)" : 'brak katalogu') . "\n"; $podejrz = array_reverse($podejrz);
foreach (array_slice($podejrz, 0, 5) as $x) { echo "   ! $x\n"; }
// 4. znane pliki-wskazniki (Sansec)
foreach (['pub/rootz.php', 'pub/6376bad677a8.php', 'sysapi.php', 'pub/sysapi.php', 'gsfa1faewf.txt', 'pub/gsfa1faewf.txt'] as $x) { if (file_exists("$root/$x")) { echo "   ! ZNALEZIONO wskaznik ataku: $x\n"; } }
$e404 = "$root/pub/errors/404.php"; $o404 = "$root/vendor/magento/magento2-base/pub/errors/404.php";
if (file_exists($e404)) { echo "pub/errors/404.php zmieniony: " . date('Y-m-d H:i', filemtime($e404)) . (file_exists($o404) ? (md5_file($e404) === md5_file($o404) ? "  - TRESC ZGODNA z oryginalem Magento (OK)" : "  - ! TRESC INNA niz oryginal Magento - do sprawdzenia") : '') . "\n"; }
// pliki wgrane przez opcje produktow (custom_options) - drugi znany kanal
$co = "$root/pub/media/custom_options"; $nco = 0; $pco = [];
if (is_dir($co)) { foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($co, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD) as $f) { $nco++; $c = @file_get_contents($f->getPathname(), false, null, 0, 4096);
    if (preg_match('/<\?php|<\?=|eval\s*\(|base64_decode/i', (string)$c) || preg_match('/\.(php|phtml|phar|inc)$/i', $f->getFilename())) { $pco[] = substr($f->getPathname(), strlen($root) + 1) . '  (' . date('Y-m-d H:i', $f->getMTime()) . ')'; } } }
echo "pub/media/custom_options: $nco plikow, podejrzane: " . count($pco) . "\n"; foreach (array_slice($pco, 0, 20) as $x) { echo "   ! $x\n"; }
// 5. pliki PHP zmienione w ostatnich 45 dniach poza vendor/generated/var (pub, app/code, katalog glowny)
$granica = time() - 45 * 86400; $zm = [];
foreach (['pub', 'app/code', 'app/design', 'app/etc', ''] as $sub) {
    $base = rtrim("$root/$sub", '/'); if (!is_dir($base)) continue;
    $it = $sub === '' ? new ArrayIterator(array_map(function ($f) { return new SplFileInfo($f); }, glob("$base/*.{php,phtml,inc,phar}", GLOB_BRACE)))
        : new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS), function ($f) { return !in_array($f->getFilename(), ['static', 'cache', 'catalog', 'wysiwyg', 'captcha', 'media_backup'], true); }), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);
    foreach ($it as $f) { if (preg_match('/\.(php|phtml|inc|phar)$/i', $f->getFilename()) && $f->getMTime() > $granica) { $zm[] = date('Y-m-d H:i', $f->getMTime()) . '  ' . substr($f->getPathname(), strlen($root) + 1); } }
}
sort($zm); echo "Pliki PHP zmienione w ostatnich 45 dniach (poza vendor/generated/var): " . count($zm) . "\n";
foreach (array_slice($zm, -40) as $x) { echo "   $x\n"; }
// 6. konta administratorow
$d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$pre = $d['table_prefix'] ?? ($e['db']['table_prefix'] ?? '');
echo "Administratorzy:\n";
foreach ($p->query("SELECT username, created, logdate, is_active FROM {$pre}admin_user ORDER BY created") as $r) { echo "   {$r['username']}  utworzony {$r['created']}, ostatnie logowanie {$r['logdate']}, " . ($r['is_active'] ? 'aktywny' : 'nieaktywny') . "\n"; }
echo "Integracje API: "; foreach ($p->query("SELECT name, created_at FROM {$pre}integration") as $r) { echo "{$r['name']} ({$r['created_at']}); "; } echo "\n";
