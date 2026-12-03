<?php
// kat-link-zamien.php - w opisach kategorii zamienia linki do starych adresow na nowe.
// Widok EN (store 4) dostaje angielski adres (/en/...) tego samego produktu.
// Uruchamiane w public_html sklepu: php ../private_html/kat-link-zamien.php stary1.html=nowy1.html ... [tak]
// albo: php ../private_html/kat-link-zamien.php cofnij PLIK_KOPII
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$args = array_slice($argv, 1);
if (($args[0] ?? '') === 'cofnij') {
    $u = $p->prepare("UPDATE catalog_category_entity_text SET value=? WHERE value_id=?");
    $k = json_decode(file_get_contents($args[1]), true); foreach ($k as $id => $v) { $u->execute([$v, $id]); }
    echo "Cofnieto " . count($k) . " opisow.\n"; return;
}
$BASE = rtrim((string)$p->query("SELECT value FROM core_config_data WHERE path='web/secure/base_url' AND scope='default'")->fetchColumn(), '/');
$DOM = preg_replace('#^https?://(www\.)?#', '', $BASE);
$aid = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=3 AND attribute_code='description'")->fetchColumn();
$tak = in_array('tak', $args, true); $pary = [];
foreach ($args as $a) { if ($a === 'tak' || strpos($a, '=') === false) continue; [$s, $n] = explode('=', $a, 2); $pary[ltrim($s, '/')] = ltrim($n, '/'); }
$enAdres = function ($pl) use ($p) {
    $q = $p->prepare("SELECT entity_type, entity_id FROM url_rewrite WHERE store_id=1 AND request_path=? AND redirect_type=0"); $q->execute([$pl]); $r = $q->fetch(PDO::FETCH_ASSOC);
    if (!$r) return null;
    $q = $p->prepare("SELECT request_path FROM url_rewrite WHERE store_id=4 AND entity_type=? AND entity_id=? AND redirect_type=0 ORDER BY (metadata IS NULL) DESC, LENGTH(request_path) LIMIT 1");
    $q->execute([$r['entity_type'], $r['entity_id']]); $x = $q->fetchColumn(); return $x ?: null;
};
$zm = []; $kopia = [];
$rows = $p->query("SELECT value_id, entity_id, store_id, value FROM catalog_category_entity_text WHERE attribute_id=$aid")->fetchAll(PDO::FETCH_ASSOC);
foreach ($pary as $s => $n) {
    $en = $enAdres($n);
    echo "/$s -> PL /$n | EN " . ($en ? "/en/$en" : '(brak wersji EN - zostaje adres PL)') . "\n";
    foreach ($rows as &$r) {
        if (strpos($r['value'], $s) === false) continue;
        $cel = ($r['store_id'] == 4 && $en) ? "$BASE/en/$en" : "$BASE/$n";
        $nowa = preg_replace('#https?://(www\.)?' . preg_quote($DOM, '#') . '/' . preg_quote($s, '#') . '(?=["\'&\s])#', $cel, $r['value']);
        if ($nowa !== $r['value']) {
            if (!isset($kopia[$r['value_id']])) { $kopia[$r['value_id']] = $r['value']; }
            $r['value'] = $nowa; $zm[$r['value_id']] = $r; echo "   kategoria {$r['entity_id']}, widok {$r['store_id']}: zamiana\n";
        }
    }
    unset($r);
}
if (!$zm) { echo "Nic do zmiany.\n"; return; }
if (!$tak) { echo "Podglad - nic nie zmieniono. Dopisz 'tak' na koncu, aby zapisac.\n"; return; }
$u = $p->prepare("UPDATE catalog_category_entity_text SET value=? WHERE value_id=?");
foreach ($zm as $id => $r) { $u->execute([$r['value'], $id]); }
$plik = __DIR__ . '/kat-link-kopia-' . date('Ymd-His') . '.json'; file_put_contents($plik, json_encode($kopia, JSON_UNESCAPED_UNICODE)); chmod($plik, 0600);
echo "Zapisano " . count($zm) . " opisow. Cofniecie: php ../private_html/kat-link-zamien.php cofnij $plik\n";
