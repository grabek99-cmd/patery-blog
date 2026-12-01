<?php
// mapa-en.php - dla adresow sklepu linkowanych we wpisach bloga podaje adres w wersji angielskiej (/en/...) i stan w zrodle "polski".
// Uruchamiane w public_html sklepu: php ../private_html/mapa-en.php ../private_html/sciezki-wpisow.txt
// Wynik: na ekranie (tabela) + plik ../private_html/mapa-en.json. NIC NIE ZMIENIA.
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$sciezki = array_filter(array_map('trim', file($argv[1])));
$q1 = $p->prepare("SELECT entity_type, entity_id, target_path, redirect_type FROM url_rewrite WHERE store_id=1 AND request_path=? LIMIT 1");
$q4 = $p->prepare("SELECT request_path FROM url_rewrite WHERE store_id=4 AND entity_type=? AND entity_id=? AND redirect_type=0 ORDER BY (metadata IS NULL) DESC, LENGTH(request_path) LIMIT 1");
$qs = $p->prepare("SELECT s.quantity, s.status FROM catalog_product_entity e JOIN inventory_source_item s ON s.sku=e.sku AND s.source_code='polski' WHERE e.entity_id=?");
$wynik = []; $brak = 0; $zero = 0;
foreach ($sciezki as $s) {
    $rp = ltrim($s, '/'); $en = ''; $stan = '';
    if ($rp === '') { $en = '/en/'; }
    else {
        $q1->execute([$rp]); $r = $q1->fetch(PDO::FETCH_ASSOC);
        // stary adres z przekierowaniem - idz do celu
        if ($r && (int)$r['redirect_type'] > 0) { $q1->execute([$r['target_path']]); $r = $q1->fetch(PDO::FETCH_ASSOC) ?: $r; }
        if ($r && in_array($r['entity_type'], ['product', 'category', 'cms-page'], true)) {
            $q4->execute([$r['entity_type'], $r['entity_id']]); $x = $q4->fetchColumn();
            if ($x) { $en = '/en/' . $x; }
            if ($r['entity_type'] === 'product') { $qs->execute([$r['entity_id']]); $st = $qs->fetch(PDO::FETCH_NUM); $stan = $st ? (float)$st[0] . ' szt' : 'brak w polski'; if (!$st || (float)$st[0] < 1) { $zero++; } }
            else { $stan = $r['entity_type']; }
        }
    }
    if ($en === '') { $brak++; }
    $wynik[$s] = ['en' => $en, 'stan' => $stan];
    echo str_pad($s, 70) . ' -> ' . ($en ?: 'BRAK') . "  [$stan]\n";
}
file_put_contents(dirname(__DIR__) . '/private_html/' . basename($argv[1], '.txt') . '-mapa.json', json_encode($wynik, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
echo "\nAdresow: " . count($wynik) . " | bez wersji EN: $brak | produkty z 0 szt w polski: $zero\n";
