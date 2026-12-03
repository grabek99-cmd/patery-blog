<?php
// indexnow-url.php - zglasza do IndexNow (Bing, Yandex, Seznam) podane adresy, np. nowe wpisy bloga.
// Uruchamiane w public_html sklepu: php ../private_html/indexnow-url.php ADRES1 ADRES2 ...  (albo PLIK z adresami, po jednym w linii)
// Uzywa tego samego klucza co indexnow.php (private_html/indexnow.key).
$host = 'www.patery.com.pl';
$key = trim((string)@file_get_contents(__DIR__ . '/indexnow.key'));
if (!preg_match('/^[a-f0-9]{32}$/', $key)) { echo "BLAD: brak klucza indexnow.key\n"; exit(1); }
$we = [];
foreach (array_slice($argv, 1) as $a) { $we = array_merge($we, is_file($a) ? array_map('trim', file($a)) : [$a]); }
$urls = array_values(array_filter(array_unique($we), function ($u) use ($host) { return strpos($u, "https://$host/") === 0; }));
if (!$urls) { echo "Podaj adresy zaczynajace sie od https://$host/\n"; exit(1); }
$body = json_encode(['host' => $host, 'key' => $key, 'keyLocation' => "https://$host/$key.txt", 'urlList' => $urls], JSON_UNESCAPED_SLASHES);
$ch = curl_init('https://api.indexnow.org/indexnow');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8']]);
$res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
$t = 'reczne: wyslano ' . count($urls) . " adresow -> HTTP $code " . substr(trim((string)$res), 0, 120);
file_put_contents(__DIR__ . '/indexnow.log', gmdate('Y-m-d H:i:s') . " UTC $t\n", FILE_APPEND);
echo "$t\n";
