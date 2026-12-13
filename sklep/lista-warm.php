<?php
// lista-warm.php - lista adresow do szybkiego rozgrzania Varnisha (TYLKO ODCZYT bazy).
// Kolejnosc: strony CMS, kategorie, produkty na stanie (najpierw adresy bez kategorii w sciezce).
// Uruchamiane w public_html sklepu:  php ../private_html/lista-warm.php
// Wynik: ../private_html/warm_urls.txt
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$baza = $argv[1] ?? (string)$p->query("SELECT value FROM core_config_data WHERE path='web/secure/base_url' AND scope='default' LIMIT 1")->fetchColumn(); // mozna podac adres: php lista-warm.php https://www.superpromocja.pl/
if (strpos($baza, '{{') !== false || $baza === '') exit("Nie znam adresu sklepu (web/secure/base_url)\n");
$baza = rtrim($baza, '/') . '/';
$sql = "SELECT r.request_path FROM swissup_cachewarmer_requestentry r
  LEFT JOIN cataloginventory_stock_status st ON st.product_id=r.entity_id AND st.website_id=0
  WHERE r.entity_type<>'product' OR st.stock_status=1
  ORDER BY FIELD(r.entity_type,'cms-page','category','product'), (r.request_path LIKE '%/%'), r.requestentry_id";
$out = []; $byly = [];
foreach ($p->query($sql, PDO::FETCH_COLUMN, 0) as $u) { if (isset($byly[$u])) continue; $byly[$u] = 1; $out[] = $baza . ltrim($u, '/'); }
array_unshift($out, $baza);
file_put_contents(dirname(__FILE__) . '/warm_urls.txt', implode("\n", $out) . "\n");
echo "Adresow: " . count($out) . " -> ../private_html/warm_urls.txt\nPierwszy: {$out[0]}\n";
