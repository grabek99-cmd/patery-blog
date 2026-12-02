<?php
// robots-mapa-en.php - w robots.txt (design/search_engine_robots/custom_instructions, wszystkie poziomy)
// zamienia nieaktualna mape .../pub/sitemap_en.xml na aktualna .../pub/gen_en.xml.
// Uruchamiane w public_html sklepu: php ../private_html/robots-mapa-en.php [tak | cofnij PLIK_KOPII]
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if (($argv[1] ?? '') === 'cofnij') {
    $u = $p->prepare("UPDATE core_config_data SET value=? WHERE config_id=?");
    foreach (json_decode(file_get_contents($argv[2]), true) as $id => $v) { $u->execute([$v, $id]); }
    echo "Cofnieto.\n"; return;
}
$rows = $p->query("SELECT config_id, scope, scope_id, value FROM core_config_data WHERE path='design/search_engine_robots/custom_instructions' AND value LIKE '%sitemap_en.xml%'")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    preg_match_all('/^Sitemap:.*$/mi', $r['value'], $m);
    echo "{$r['scope']}/{$r['scope_id']}:\n  " . implode("\n  ", $m[0]) . "\n";
}
if (!$rows) { echo "Brak sitemap_en.xml - nic do zmiany.\n"; return; }
if (($argv[1] ?? '') !== 'tak') { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby zamienic sitemap_en.xml na gen_en.xml.\n"; return; }
$kopia = []; $u = $p->prepare("UPDATE core_config_data SET value=? WHERE config_id=?");
foreach ($rows as $r) { $kopia[$r['config_id']] = $r['value']; $u->execute([str_replace('/pub/sitemap_en.xml', '/pub/gen_en.xml', $r['value']), $r['config_id']]); }
$plik = __DIR__ . '/robots-kopia-' . date('Ymd-His') . '.json'; file_put_contents($plik, json_encode($kopia, JSON_UNESCAPED_UNICODE)); chmod($plik, 0600);
echo "Zamieniono w " . count($rows) . " miejscach. Kopia: $plik\nCofniecie: php ../private_html/robots-mapa-en.php cofnij $plik\n";
