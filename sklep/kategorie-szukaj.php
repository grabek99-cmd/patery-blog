<?php
// kategorie-szukaj.php - lista adresow kategorii (widok 1) zawierajacych podane slowa. NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/kategorie-szukaj.php slowo1 slowo2 ...
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$q = $p->prepare("SELECT request_path, entity_id FROM url_rewrite WHERE store_id=1 AND entity_type='category' AND redirect_type=0 AND request_path LIKE ? ORDER BY LENGTH(request_path)");
foreach (array_slice($argv, 1) as $s) { echo "=== $s\n"; $q->execute(['%' . $s . '%']); foreach ($q as $r) { echo "  /{$r['request_path']}  (kategoria {$r['entity_id']})\n"; } }
