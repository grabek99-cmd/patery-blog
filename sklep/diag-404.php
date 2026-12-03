<?php
// diag-404.php - dla adresow z raportu Bing (bledy 4xx) pokazuje: czy adres istnieje, gdzie jest linkowany
// i podobne produkty (kandydaci do przekierowania 301) ze stanem w zrodle "polski". NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/diag-404.php adres1.html adres2.html ...
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$st = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='status'")->fetchColumn();
$nm = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='name'")->fetchColumn();
$stop = ['srebrna', 'srebrny', 'srebrne', 'ramka', 'wzor', 'html', 'dla', 'na', 'do', 'z'];
foreach (array_slice($argv, 1) as $a) {
    $path = ltrim(preg_replace('#^https?://[^/]+#', '', $a), '/');
    echo "\n=== /$path\n";
    $q = $p->prepare("SELECT store_id, entity_type, entity_id, target_path, redirect_type FROM url_rewrite WHERE request_path=?"); $q->execute([$path]);
    $r = $q->fetchAll(PDO::FETCH_ASSOC);
    echo $r ? "  w url_rewrite: " . json_encode($r) . "\n" : "  BRAK w url_rewrite (404)\n";
    $base = preg_replace('/\.html$/', '', $path);
    $like = '%' . $base . '%'; $n = 0;
    foreach (['cms_block' => 'content', 'cms_page' => 'content', 'catalog_category_entity_text' => 'value', 'catalog_product_entity_text' => 'value'] as $t => $c) {
        $q = $p->prepare("SELECT COUNT(*) FROM $t WHERE $c LIKE ?"); $q->execute([$like]); $k = (int)$q->fetchColumn();
        if ($k) { echo "  linkowany w $t: $k\n"; $n += $k; }
    }
    if (!$n) { echo "  nie linkowany w tresciach sklepu (Bing zna go ze starej mapy lub z zewnatrz)\n"; }
    // kandydaci: produkty z widoku PL, ktorych adres zawiera najwazniejsze slowa ze starego adresu
    $slowa = array_values(array_filter(explode('-', preg_replace('/-\d+$/', '', $base)), function ($w) use ($stop) { return strlen($w) > 2 && !in_array($w, $stop, true) && !ctype_digit($w); }));
    if (!$slowa) { continue; }
    $w = implode(' AND ', array_fill(0, count($slowa), 'u.request_path LIKE ?'));
    $q = $p->prepare("SELECT DISTINCT u.entity_id, u.request_path, e.sku, s.quantity,
        (SELECT value FROM catalog_product_entity_int i WHERE i.entity_id=u.entity_id AND i.attribute_id=$st AND i.store_id=0) status,
        (SELECT value FROM catalog_product_entity_varchar v WHERE v.entity_id=u.entity_id AND v.attribute_id=$nm AND v.store_id=0) nazwa
        FROM url_rewrite u JOIN catalog_product_entity e ON e.entity_id=u.entity_id
        LEFT JOIN inventory_source_item s ON s.sku=e.sku AND s.source_code='polski'
        WHERE u.store_id=1 AND u.entity_type='product' AND u.redirect_type=0 AND u.metadata IS NULL AND $w ORDER BY s.quantity DESC LIMIT 8");
    $q->execute(array_map(function ($x) { return "%$x%"; }, $slowa));
    $k = $q->fetchAll(PDO::FETCH_ASSOC);
    echo "  kandydaci (slowa: " . implode(', ', $slowa) . "):\n";
    foreach ($k as $c) { echo "    /{$c['request_path']}  [{$c['sku']}, " . (float)$c['quantity'] . " szt, " . ($c['status'] == 1 ? 'wl.' : 'WYL.') . "] {$c['nazwa']}\n"; }
    if (!$k) { echo "    brak - przekierowanie na kategorie\n"; }
}
