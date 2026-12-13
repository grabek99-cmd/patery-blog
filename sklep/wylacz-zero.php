<?php
// wylacz-zero.php - wylacza wlaczone produkty z cena 0 zl, ktorych NIE MA na stanie.
// Tylko produkty proste/wirtualne (konfigurowalne i zestawy nie maja wlasnej ceny - sa pomijane).
// Pomija produkty bedace wariantami konfigurowalnych.
// Uruchamiane w public_html:
//   php ../private_html/wylacz-zero.php          -> podglad (nic nie zmienia)
//   php ../private_html/wylacz-zero.php tak      -> wylacza
//   php ../private_html/wylacz-zero.php cofnij   -> wlacza z powrotem (ostatni zapis)
$arg = array_slice($argv, 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = function ($k) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(); };
$S = $id('status'); $dir = dirname(__FILE__);
$u = $p->prepare("UPDATE catalog_product_entity_int SET value=? WHERE entity_id=? AND attribute_id=$S AND store_id=?");

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/wylacz-zero-*.json"); sort($pl);
    if (!$pl) exit("Brak pliku z kopia - nie ma czego cofac.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) { $u->execute([$r['stary'], $r['id'], $r['store']]); $n++; }
    rename($f, $f . '.cofniete');
    exit("Przywrocono $n wpisow statusu z " . basename($f) . "\n");
}

$sql = "SELECT e.entity_id, e.sku, e.type_id,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=" . $id('name') . " AND store_id=0) nazwa,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id=" . $id('price') . " AND store_id=0) cena,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan,
  (SELECT COUNT(*) FROM catalog_product_super_link l WHERE l.product_id=e.entity_id) wariant
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int st ON st.entity_id=e.entity_id AND st.attribute_id=$S AND st.store_id=0 AND st.value=1";
$do = []; $pom = ['konfigurowalne/zestawy (bez wlasnej ceny)' => 0, 'warianty konfigurowalnych' => 0, 'na stanie' => 0]; $grupy = [];
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    if ((float)$r['cena'] > 0) continue;
    if (!in_array($r['type_id'], ['simple', 'virtual'])) { $pom['konfigurowalne/zestawy (bez wlasnej ceny)']++; continue; }
    if ((int)$r['wariant'] > 0) { $pom['warianty konfigurowalnych']++; continue; }
    if ((float)$r['stan'] > 0) { $pom['na stanie']++; continue; }
    $do[] = $r;
    $g = preg_replace('~[-_ ]?\d.*$~', '', $r['sku']) ?: $r['sku']; $grupy[$g] = ($grupy[$g] ?? 0) + 1;
}
arsort($grupy);
echo "Do wylaczenia: " . count($do) . " produktow\n\nWedlug poczatku SKU:\n";
foreach (array_slice($grupy, 0, 25, true) as $g => $n) printf("   %-25s %d\n", $g, $n);
echo "\nPrzyklady:\n";
foreach (array_slice($do, 0, 15) as $r) echo "   {$r['sku']} | " . mb_substr((string)$r['nazwa'], 0, 60) . "\n";
echo "\nPominiete (zostaja wlaczone):\n"; foreach ($pom as $k => $n) echo "   $k: $n\n";

if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
if (!$do) exit("\nNic do zmiany.\n");
$kopia = []; $p->beginTransaction();
foreach ($do as $r) {
    foreach ($p->query("SELECT store_id, value FROM catalog_product_entity_int WHERE entity_id={$r['entity_id']} AND attribute_id=$S", PDO::FETCH_ASSOC) as $s) {
        if ((int)$s['value'] === 2) continue;
        $kopia[] = ['id' => (int)$r['entity_id'], 'sku' => $r['sku'], 'store' => (int)$s['store_id'], 'stary' => (int)$s['value']];
        $u->execute([2, $r['entity_id'], $s['store_id']]);
    }
}
$p->commit();
$f = "$dir/wylacz-zero-" . date('Ymd-His') . '.json';
file_put_contents($f, json_encode($kopia, JSON_PRETTY_PRINT));
echo "\nWYLACZONO: " . count($do) . " produktow. Kopia: " . basename($f) . "\n";
