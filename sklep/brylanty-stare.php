<?php
// brylanty-stare.php - wyroby z brylantami NA STANIE w superpromocji, ktorych wpis w XML Rodium jest stary (ceny mogly sie nie zaktualizowac).
// Uruchamiane w public_html superpromocji: php ../private_html/brylanty-stare.php [data, domyslnie 2026-10-15]. NIC NIE ZMIENIA.
$OD = $argv[1] ?? '2026-10-15';
require 'app/code/Hurtownia/Rodium/Model/Feed/Parser.php';
$a = (new Hurtownia\Rodium\Model\Feed\Parser)->parse(file_get_contents('var/rodium/products.xml'));
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$sid = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='status'")->fetchColumn();
$q = $p->prepare("SELECT (SELECT value FROM catalog_product_entity_int s WHERE s.entity_id=e.entity_id AND s.attribute_id=$sid AND s.store_id=0) st,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) q FROM catalog_product_entity e WHERE e.sku=?");
$wyk = (string)@file_get_contents('var/rodium/wykluczone.txt');
$rows = [];
foreach ($a as $nr => $r) {
    $d = substr((string)($r['ostatnia_zmiana'] ?? ''), 0, 10);
    if ($d === '' || $d >= $OD) continue;
    $kat = (string)($r['kategoria'] ?? ''); $dil = trim((string)($r['diamenty_ilosc'] ?? ''));
    if ($dil === '' && stripos($kat, 'brylant') === false) continue;
    $sku = 'ROD-' . ($r['nr_kat'] ?? $nr);
    $q->execute([$sku]); $s = $q->fetch(PDO::FETCH_ASSOC);
    if (!$s || $s['q'] <= 0) continue;
    $m = (float)str_replace(',', '.', $r['masa'] ?? '0'); $cn = (float)str_replace(',', '.', $r['cena'] ?? '0'); $g = $m > 0 ? $cn / $m : 0;
    $rows[] = [$g, sprintf("%s | %s | %s | %s | stan %d | netto %.2f zl | %.2f g | %d zl/g netto | diamenty %s szt, %s ct | sklep %.0f zl%s\n",
        $sku, $r['symbol'] ?? '', $d, $s['st'] == 1 ? 'wlaczony' : 'wylaczony', $s['q'], $cn, $m, $g, $dil ?: '-', $r['diamenty_masa'] ?? '-',
        round($cn / 0.7 * 1.23), preg_match('/^' . $sku . '([^0-9]|$)/m', $wyk) ? ' | WYKLUCZONY' : '')];
}
usort($rows, fn($u, $v) => $u[0] <=> $v[0]);
$o = 'SKU | symbol | ostatnia zmiana w XML | status | stan | cena netto XML | masa | zl/g netto | diamenty | cena w sklepie' . "\n";
foreach ($rows as $r) $o .= $r[1];
file_put_contents('var/log/brylanty_stare.txt', $o);
echo "Wyroby z brylantami na stanie ze starym wpisem w XML (przed $OD): " . count($rows) . " (lista: var/log/brylanty_stare.txt)\n\n" . $o;
