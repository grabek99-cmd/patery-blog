<?php
// feed-sprawdz.php - TYLKO ODCZYT: pliki produktow dla Merchant Center (CSV/XML w pub/ i pub/media) i ustawienia Magmodules Google Shopping.
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
echo "== Pliki w pub/ i pub/media (csv, txt, tsv, xml z 'feed', 'google', 'shopping', 'merchant', 'produkt'):\n";
$pliki = array_merge(glob('pub/*.{csv,txt,tsv,xml}', GLOB_BRACE) ?: [], glob('pub/media/*.{csv,txt,tsv,xml}', GLOB_BRACE) ?: [], glob('pub/media/*/*.{csv,txt,tsv,xml}', GLOB_BRACE) ?: []);
foreach ($pliki as $f) {
    if (preg_match('~/[0-9a-f]{32}\.txt$|robots|sitemap|gen_|\d{8}\.xml$~i', $f)) continue;
    $l = 0; $h = fopen($f, 'r'); $pierwsza = (string)fgets($h); while (!feof($h)) { fgets($h); $l++; } fclose($h);
    echo "  " . date('Y-m-d H:i', filemtime($f)) . " | " . round(filesize($f) / 1024) . " KB | $l linii | $f\n     naglowek: " . mb_substr(trim($pierwsza), 0, 160) . "\n";
}
echo "\n== Ustawienia Magmodules / feed w konfiguracji:\n";
foreach ($p->query("SELECT scope, scope_id, path, value FROM core_config_data WHERE path LIKE 'magmodules%' OR path LIKE '%googleshopping%' OR path LIKE '%feed%' ORDER BY path") as $r)
    echo "  {$r['scope']}/{$r['scope_id']} | {$r['path']} = " . mb_substr((string)$r['value'], 0, 80) . "\n";
echo "\n== Moduly Magmodules w app/etc/config.php:\n";
foreach ((include 'app/etc/config.php')['modules'] as $m => $on) if (stripos($m, 'magmodules') !== false || stripos($m, 'feed') !== false) echo "  $m = $on\n";
