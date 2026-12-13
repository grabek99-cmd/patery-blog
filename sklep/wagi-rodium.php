<?php
// wagi-rodium.php - poprawia wage produktow ROD- na stanie, ktora w sklepie jest MNIEJSZA niz w XML Rodium (>10%).
// Uruchamiane w public_html superpromocji:
//   php ../private_html/wagi-rodium.php                  -> podglad (nic nie zmienia)
//   php ../private_html/wagi-rodium.php tak              -> zapis (tylko wyroby BEZ kamieni w nazwie)
//   php ../private_html/wagi-rodium.php tak kamienie     -> zapis takze wyrobow z brylantami/kamieniami
//   php ../private_html/wagi-rodium.php cofnij           -> przywraca wagi z ostatniego zapisu
// Dodatkowe SKU podane w poleceniu (np. ROD-35296) sa pomijane.
// Pomija SKU z var/rodium/wykluczone.txt. Kopia starych wag: ../private_html/wagi-rodium-zmiany-*.json
$arg = array_slice($argv, 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = function ($k) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(); };
$W = $id('weight');
$dir = dirname(__FILE__);

if (in_array('cofnij', $arg)) {
    $pliki = glob("$dir/wagi-rodium-zmiany-*.json"); sort($pliki);
    if (!$pliki) exit("Brak pliku z kopia - nie ma czego cofac.\n");
    $f = end($pliki); $n = 0;
    $u = $p->prepare("UPDATE catalog_product_entity_decimal SET value=? WHERE entity_id=? AND attribute_id=$W AND store_id=?");
    foreach (json_decode(file_get_contents($f), true) as $r) { $u->execute([$r['stara'], $r['id'], $r['store']]); $n++; }
    rename($f, $f . '.cofniete');
    exit("Przywrocono $n wag z pliku " . basename($f) . "\n");
}

$xml = []; $wyk = (string)@file_get_contents('var/rodium/wykluczone.txt');
require 'app/code/Hurtownia/Rodium/Model/Feed/Parser.php';
foreach ((new Hurtownia\Rodium\Model\Feed\Parser)->parse(file_get_contents('var/rodium/products.xml')) as $nr => $r) $xml['ROD-' . ($r['nr_kat'] ?? $nr)] = $r;
$num = fn($v) => (float)str_replace(',', '.', (string)$v);

$sql = "SELECT e.entity_id, e.sku,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=" . $id('name') . " AND store_id=0) nazwa,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=" . $id('price') . " AND store_id=0) cena,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=$W AND store_id=0) waga,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan
  FROM catalog_product_entity e WHERE e.sku LIKE 'ROD-%'";
$zwykle = []; $kamienie = [];
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    $x = $xml[$r['sku']] ?? null; if (!$x) continue;
    if (preg_match('/^' . preg_quote($r['sku'], '/') . '([^0-9]|$)/m', $wyk) || in_array($r['sku'], $arg)) continue;
    $waga = (float)$r['waga']; $mx = $num($x['masa'] ?? 0); $stan = (float)$r['stan'];
    if ($stan <= 0 || $mx <= 0 || $waga <= 0 || $waga >= $mx || ($mx - $waga) / $mx <= 0.1) continue;
    $r['mx'] = $mx;
    $kam = preg_match('~brylant|diament|cyrkon|kamie|szafir|rubin|szmaragd|perl|topaz|ametyst|onyks|kryszta~iu', (string)$r['nazwa'])
        || $num($x['diamenty_ilosc'] ?? 0) > 0 || $num($x['diamenty_masa'] ?? 0) > 0;
    if ($kam) $kamienie[] = $r; else $zwykle[] = $r;
}
$pokaz = function ($lista, $tyt) {
    echo "== $tyt: " . count($lista) . "\n";
    foreach ($lista as $r) {
        $c = (float)$r['cena'];
        printf("   %-10s %-42s %5.2f g -> %5.2f g | %4d -> %4d zl/g\n", $r['sku'], mb_substr((string)$r['nazwa'], 0, 42), $r['waga'], $r['mx'], round($c / $r['waga']), round($c / $r['mx']));
    }
};
$pokaz($zwykle, 'Bez kamieni (zmieniane przy "tak")');
$pokaz($kamienie, 'Z kamieniami - waga w Rodium moze byc z kamieniami (zmieniane tylko przy "tak kamienie")');

if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
$do = in_array('kamienie', $arg) ? array_merge($zwykle, $kamienie) : $zwykle;
if (!$do) exit("\nNic do zmiany.\n");
$kopia = []; $u = $p->prepare("UPDATE catalog_product_entity_decimal SET value=? WHERE entity_id=? AND attribute_id=$W AND store_id=?");
$p->beginTransaction();
foreach ($do as $r) {
    foreach ($p->query("SELECT store_id, value FROM catalog_product_entity_decimal WHERE entity_id={$r['entity_id']} AND attribute_id=$W", PDO::FETCH_ASSOC) as $s) {
        $kopia[] = ['id' => (int)$r['entity_id'], 'sku' => $r['sku'], 'store' => (int)$s['store_id'], 'stara' => $s['value']];
        $u->execute([$r['mx'], $r['entity_id'], $s['store_id']]);
    }
}
$p->commit();
$f = "$dir/wagi-rodium-zmiany-" . date('Ymd-His') . '.json';
file_put_contents($f, json_encode($kopia, JSON_PRETTY_PRINT));
echo "\nZAPISANO: " . count($do) . " produktow. Kopia starych wag: " . basename($f) . "\nNa stronie widoczne po nocnym odswiezeniu (23:10).\n";
