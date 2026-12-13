<?php
// tytuly-duplikaty.php - meta title powtarzajacy sie w kilku produktach -> dopisuje kod produktu (SKU), zeby kazdy byl inny.
// Dotyczy wlaczonych, widocznych produktow na stanie. Tytul max 65 znakow: jesli z kodem bylby za dlugi, usuwa koncowke "| Superpromocja.pl".
//   php ../private_html/tytuly-duplikaty.php          -> podglad (nic nie zmienia)
//   php ../private_html/tytuly-duplikaty.php tak      -> zapis
//   php ../private_html/tytuly-duplikaty.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$MT = $id('meta_title'); $dir = dirname(__FILE__); $MAX = 65;

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/tytuly-duplikaty-*.json"); sort($pl);
    if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=$MT AND store_id=?"); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) { $u->execute([$r['stara'], $r['id'], $r['store']]); $n++; }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n tytulow z " . basename($f) . "\n");
}

$sufiksSklepu = (string)$p->query("SELECT value FROM core_config_data WHERE path='design/head/title_suffix' ORDER BY scope_id DESC LIMIT 1")->fetchColumn();
echo "Koncowka dopisywana przez sklep do kazdego tytulu: " . ($sufiksSklepu !== '' ? "\"$sufiksSklepu\"" : '(brak)') . "\n\n";

$rows = $p->query("SELECT e.entity_id, e.sku, mt.store_id, mt.value
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id=" . $id('visibility') . " AND v.store_id=0 AND v.value>1
  JOIN catalog_product_entity_varchar mt ON mt.entity_id=e.entity_id AND mt.attribute_id=$MT AND mt.value<>''
  WHERE EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)", PDO::FETCH_ASSOC)->fetchAll();
// tytul obowiazujacy = z widoku sklepu, jesli jest; liczymy powtorzenia
$obow = []; foreach ($rows as $r) if (!isset($obow[$r['entity_id']]) || $r['store_id'] > 0) $obow[$r['entity_id']] = mb_strtolower(trim($r['value']));
$ile = array_count_values($obow);
$zmiany = []; $grupy = [];
foreach ($rows as $r) {
    $t = trim($r['value']); if ($ile[$obow[$r['entity_id']]] < 2) continue;
    $nr = preg_replace('~\D~', '', $r['sku']);
    if ($nr !== '' && strpos($t, $nr) !== false) continue; // juz ma swoj numer
    $kon = ''; $baza = $t;
    if (preg_match('~^(.*?)\s*\|\s*(Superpromocja\.pl)\s*$~iu', $t, $m)) { $baza = $m[1]; $kon = ' | ' . $m[2]; }
    $nowy = $baza . ' ' . $r['sku'] . $kon;
    if (mb_strlen($nowy) > $MAX) $nowy = $baza . ' ' . $r['sku'];
    $zmiany[] = ['id' => (int)$r['entity_id'], 'sku' => $r['sku'], 'store' => (int)$r['store_id'], 'stara' => $r['value'], 'nowa' => $nowy];
    $grupy[$t] = ($grupy[$t] ?? 0) + 1;
}
arsort($grupy);
echo "Powtarzajace sie tytuly: " . count($grupy) . " | produktow do zmiany: " . count($zmiany) . "\n\nNajczestsze:\n";
foreach (array_slice($grupy, 0, 10, true) as $t => $n) echo "   {$n}x  $t\n";
echo "\nPrzyklady zmian:\n";
foreach (array_slice($zmiany, 0, 15) as $z) echo "   {$z['sku']}: {$z['stara']}\n      -> {$z['nowa']}  (" . mb_strlen($z['nowa']) . " zn.)\n";
$dlugie = count(array_filter($zmiany, fn($z) => mb_strlen($z['nowa']) > $MAX));
echo "\nNowych tytulow dluzszych niz $MAX znakow (dlugi opis bazowy): $dlugie\n";
if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
$u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=$MT AND store_id=?");
$p->beginTransaction(); foreach ($zmiany as $z) $u->execute([$z['nowa'], $z['id'], $z['store']]); $p->commit();
$f = "$dir/tytuly-duplikaty-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "\nZAPISANO: " . count($zmiany) . " tytulow. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu (23:10).\n";
