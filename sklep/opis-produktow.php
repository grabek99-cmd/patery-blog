<?php
// opis-produktow.php - wypisuje nazwe, producenta, krotki opis i opis (bez HTML) produktow z podanych adresow (sklep PL).
// Uruchamiane w public_html sklepu: php ../private_html/opis-produktow.php ../private_html/adresy.txt   (jeden adres w linii)
// NIC NIE ZMIENIA.
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$t = $p->query("SELECT entity_type_id FROM {$x}eav_entity_type WHERE entity_type_code='catalog_product'")->fetchColumn();
$attr = function ($kod) use ($p, $x, $t) { $s = $p->prepare("SELECT attribute_id, backend_type FROM {$x}eav_attribute WHERE attribute_code=? AND entity_type_id=?"); $s->execute([$kod, $t]); return $s->fetch(PDO::FETCH_ASSOC); };
$val = function ($id, $kod) use ($p, $x, $attr) {
    $a = $attr($kod); if (!$a || $a['backend_type'] === 'static') return '';
    $s = $p->prepare("SELECT value FROM {$x}catalog_product_entity_{$a['backend_type']} WHERE entity_id=? AND attribute_id=? AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1");
    $s->execute([$id, $a['attribute_id']]); $v = $s->fetchColumn();
    if ($v !== false && $a['backend_type'] === 'int' && $kod === 'manufacturer') {
        $o = $p->prepare("SELECT value FROM {$x}eav_attribute_option_value WHERE option_id=? AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1"); $o->execute([$v]); $v = $o->fetchColumn();
    }
    return $v === false ? '' : (string)$v;
};
$czysc = function ($h) { $h = preg_replace('~<(br|/p|/li|/tr|/h\d)[^>]*>~i', "\n", $h); $h = html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8'); $h = preg_replace("~[ \t]+~", ' ', $h); return trim(preg_replace("~\n\s*\n+~", "\n", $h)); };
$q = $p->prepare("SELECT entity_id, target_path, redirect_type FROM {$x}url_rewrite WHERE store_id=1 AND request_path=? LIMIT 1");
foreach (array_filter(array_map('trim', file($argv[1]))) as $u) {
    $rp = ltrim(parse_url($u, PHP_URL_PATH), '/');
    $q->execute([$rp]); $r = $q->fetch(PDO::FETCH_ASSOC);
    echo "\n==================== $u\n";
    if (!$r) { echo "BRAK ADRESU\n"; continue; }
    $id = $r['entity_id'];
    echo "NAZWA: " . $val($id, 'name') . "\nPRODUCENT: " . $val($id, 'manufacturer') . "\n";
    $k = $czysc($val($id, 'short_description')); if ($k) echo "KROTKI OPIS:\n" . mb_substr($k, 0, 1200) . "\n";
    $o = $czysc($val($id, 'description')); echo "OPIS:\n" . mb_substr($o, 0, 2500) . "\n";
}
