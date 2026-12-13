<?php
// tytuly-dlugie.php - skraca meta title dluzsze niz 65 znakow (Google obcina koncowke).
// Usuwa: "EAN: 590...", "Sklep Jubilerski Renata Poznan", "| Superpromocja.pl", zbedne kropki i spacje.
// Potem dodaje " | Superpromocja.pl", jesli zmiesci sie w 65 znakach. Tytulow, ktorych nie da sie tak skrocic, nie rusza (pokazuje je).
// Dotyczy wlaczonych, widocznych produktow na stanie.
//   php ../private_html/tytuly-dlugie.php          -> podglad (nic nie zmienia)
//   php ../private_html/tytuly-dlugie.php tak      -> zapis
//   php ../private_html/tytuly-dlugie.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$MT = $id('meta_title'); $dir = dirname(__FILE__); $MAX = 65; $KON = ' | Superpromocja.pl';

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/tytuly-dlugie-*.json"); sort($pl);
    if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=$MT AND store_id=?"); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) { $u->execute([$r['stara'], $r['id'], $r['store']]); $n++; }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n tytulow z " . basename($f) . "\n");
}

$rows = $p->query("SELECT e.entity_id, e.sku, mt.store_id, mt.value
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id=" . $id('visibility') . " AND v.store_id=0 AND v.value>1
  JOIN catalog_product_entity_varchar mt ON mt.entity_id=e.entity_id AND mt.attribute_id=$MT AND CHAR_LENGTH(mt.value)>$MAX
  WHERE EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)", PDO::FETCH_ASSOC)->fetchAll();
$zmiany = []; $zostaja = [];
foreach ($rows as $r) {
    $t = $r['value'];
    $n = preg_replace(['~[.,]?\s*(Symbol\s*)?EAN\s*:?\s*\d{8,14}~iu', '~[-|,.]?\s*Sklep\s+Jubilerski(\s+Renata)?(\s+Pozna[nń])?~iu', '~[-|,]?\s*Renata\s+(Sklep\s+)?Pozna[nń]~iu', '~\s*\|?\s*Superpromocja\.pl~iu'], '', $t);
    $n = trim(preg_replace('~\s{2,}~u', ' ', $n), " .,-|");
    if (in_array($r['sku'], ['ROD-61194', 'ROD-61195', 'ROD-61196'])) $n = 'Złota przywieszka z turkusową emalią i masą perłową ' . $r['sku'];
    if (mb_strlen($n) > $MAX) { $zostaja[] = "{$r['sku']}: $t"; continue; }
    if (mb_strlen($n . $KON) <= $MAX) $n .= $KON;
    if ($n !== $t) $zmiany[] = ['id' => (int)$r['entity_id'], 'sku' => $r['sku'], 'store' => (int)$r['store_id'], 'stara' => $t, 'nowa' => $n];
}
echo "Tytulow dluzszych niz $MAX znakow: " . count($rows) . " | do skrocenia: " . count($zmiany) . " | nie da sie automatycznie: " . count($zostaja) . "\n\nPrzyklady:\n";
foreach (array_slice($zmiany, 0, 20) as $z) echo "   {$z['sku']}: {$z['stara']}\n      -> {$z['nowa']}  (" . mb_strlen($z['nowa']) . " zn.)\n";
if ($zostaja) { echo "\nZostaja bez zmian (do recznej poprawy):\n"; foreach (array_slice($zostaja, 0, 30) as $z) echo "   $z\n"; if (count($zostaja) > 30) echo "   ... i " . (count($zostaja) - 30) . " wiecej\n"; }
if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
$u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=$MT AND store_id=?");
$p->beginTransaction(); foreach ($zmiany as $z) $u->execute([$z['nowa'], $z['id'], $z['store']]); $p->commit();
$f = "$dir/tytuly-dlugie-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "\nZAPISANO: " . count($zmiany) . " tytulow. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu (23:10).\n";
