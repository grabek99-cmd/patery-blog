<?php
// meta-sprawdz.php - dla listy adresow pobiera strone (z pominieciem pamieci) i pokazuje typ strony,
// dlugosc i tresc opisu meta. NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/meta-sprawdz.php PLIK_Z_ADRESAMI
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$ctx = stream_context_create(['http' => ['timeout' => 25, 'ignore_errors' => true, 'header' => "User-Agent: Mozilla/5.0 meta-sprawdz\r\n"]]);
$typ = $p->prepare("SELECT entity_type, entity_id FROM url_rewrite WHERE store_id=1 AND request_path=? LIMIT 1");
$stat = ['dobre (>=120)' => 0, 'krotkie (<120)' => 0, 'brak' => 0];
foreach (array_filter(array_map('trim', file($argv[1]))) as $u) {
    $path = ltrim(parse_url($u, PHP_URL_PATH), '/');
    $typ->execute([$path]); $t = $typ->fetch(PDO::FETCH_ASSOC);
    $rodzaj = $t ? $t['entity_type'] . ' ' . $t['entity_id'] : 'inne';
    $sep = strpos($u, '?') === false ? '?' : '&';
    $html = @file_get_contents($u . $sep . 't=' . mt_rand(), false, $ctx);
    $m = ($html && preg_match('/<meta\s+name="description"\s+content="([^"]*)"/i', $html, $x)) ? html_entity_decode($x[1], ENT_QUOTES, 'UTF-8') : null;
    $n = $m === null ? 0 : mb_strlen($m);
    $k = $m === null ? 'brak' : ($n >= 120 ? 'dobre (>=120)' : 'krotkie (<120)'); $stat[$k]++;
    echo str_pad("[$rodzaj]", 20) . str_pad("($n)", 6) . "/$path  " . ($m === null ? 'BRAK OPISU' : mb_substr($m, 0, 90)) . "\n";
}
echo "\n" . json_encode($stat, JSON_UNESCAPED_UNICODE) . "\n";
