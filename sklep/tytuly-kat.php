<?php
// tytuly-kat.php - dla adresow stron kategorii (takze ?p=2) pokazuje tytul strony na zywo i meta_title kategorii z bazy. NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/tytuly-kat.php ADRES1 ADRES2 ...
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$mt = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=3 AND attribute_code='meta_title'")->fetchColumn();
$nm = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=3 AND attribute_code='name'")->fetchColumn();
$ctx = stream_context_create(['http' => ['timeout' => 25, 'ignore_errors' => true, 'header' => "User-Agent: Mozilla/5.0 tytuly-kat\r\n"]]);
$q = $p->prepare("SELECT entity_id FROM url_rewrite WHERE store_id=1 AND entity_type='category' AND request_path=? LIMIT 1");
$v = function ($a, $id) use ($p) { $r = $p->query("SELECT value FROM catalog_category_entity_varchar WHERE attribute_id=$a AND entity_id=$id AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1")->fetchColumn(); return $r === false ? '' : (string)$r; };
foreach (array_slice($argv, 1) as $u) {
    $path = ltrim(parse_url($u, PHP_URL_PATH), '/');
    $q->execute([$path]); $id = (int)$q->fetchColumn();
    $sep = strpos($u, '?') === false ? '?' : '&';
    $html = @file_get_contents($u . $sep . 't=' . mt_rand(), false, $ctx);
    $t = ($html && preg_match('#<title>(.*?)</title>#s', $html, $m)) ? trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')) : '(brak)';
    echo "\n$u\n  na stronie (" . mb_strlen($t) . "): $t\n";
    if ($id) { $m = $v($mt, $id); echo "  kategoria $id: meta_title (" . mb_strlen($m) . "): " . ($m ?: '(pusty -> nazwa)') . " | nazwa: " . $v($nm, $id) . "\n"; }
}
