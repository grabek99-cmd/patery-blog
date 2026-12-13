<?php
// kategorie-rodium.php - przypisuje kategorie produktom ROD- na stanie, ktore nie maja zadnej kategorii.
// Kategorie dobiera "z nauki": patrzy, gdzie sa juz przypisane inne produkty ROD- z ta sama kategoria w XML Rodium,
// i daje ten sam (najczestszy) zestaw kategorii.
// Uruchamiane w public_html:
//   php ../private_html/kategorie-rodium.php          -> podglad (nic nie zmienia)
//   php ../private_html/kategorie-rodium.php tak      -> przypisuje
//   php ../private_html/kategorie-rodium.php tak "Obraczki"  -> przypisuje, pomijajac grupe (kilka po przecinku)
//   php ../private_html/kategorie-rodium.php cofnij   -> usuwa przypisania z ostatniego zapisu
$arg = array_slice($argv, 1);
// wynik bez polskich znakow (terminal je psuje)
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$pomin = array_map('trim', explode(',', implode(' ', array_filter($arg, fn($a) => !in_array($a, ['tak', 'cofnij'])))));
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dir = dirname(__FILE__);

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/kategorie-rodium-*.json"); sort($pl);
    if (!$pl) exit("Brak pliku z kopia - nie ma czego cofac.\n");
    $f = end($pl); $n = 0; $d = $p->prepare("DELETE FROM catalog_category_product WHERE category_id=? AND product_id=?");
    foreach (json_decode(file_get_contents($f), true) as $r) { $d->execute([$r[0], $r[1]]); $n += $d->rowCount(); }
    rename($f, $f . '.cofniete');
    exit("Usunieto $n przypisan z " . basename($f) . "\n");
}

$aid = fn($k, $t) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=$t AND attribute_code='$k'")->fetchColumn();
// nazwy kategorii (sciezka bez Root i Default Category)
$nazwy = []; foreach ($p->query("SELECT entity_id, value FROM catalog_category_entity_varchar WHERE attribute_id=" . $aid('name', 3) . " AND store_id=0") as $r) $nazwy[$r[0]] = $r[1];
$sciezki = []; foreach ($p->query("SELECT entity_id, path, level FROM catalog_category_entity") as $r) {
    $czesci = array_slice(explode('/', $r['path']), 2); $sciezki[$r['entity_id']] = implode(' > ', array_map(fn($i) => $nazwy[$i] ?? $i, $czesci));
}

require 'app/code/Hurtownia/Rodium/Model/Feed/Parser.php';
$xml = []; foreach ((new Hurtownia\Rodium\Model\Feed\Parser)->parse(file_get_contents('var/rodium/products.xml')) as $nr => $r) $xml['ROD-' . ($r['nr_kat'] ?? $nr)] = trim((string)($r['kategoria'] ?? ''));

$kat = []; foreach ($p->query("SELECT product_id, category_id FROM catalog_category_product") as $r) $kat[$r[0]][] = (int)$r[1];
$S = $aid('status', 4);
$wzory = []; $bez = [];
foreach ($p->query("SELECT e.entity_id, e.sku,
    (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=" . $aid('name', 4) . " AND store_id=0) nazwa,
    (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$S AND store_id=0) status,
    (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan
    FROM catalog_product_entity e WHERE e.sku LIKE 'ROD-%'", PDO::FETCH_ASSOC) as $r) {
    $k = $xml[$r['sku']] ?? ''; if ($k === '') continue;
    if (!empty($kat[$r['entity_id']])) { $z = $kat[$r['entity_id']]; sort($z); $klucz = implode(',', $z); $wzory[$k][$klucz] = ($wzory[$k][$klucz] ?? 0) + 1; }
    elseif ((int)$r['status'] === 1 && (float)$r['stan'] > 0) $bez[$k][] = $r;
}
$plan = []; $brakWzoru = [];
ksort($bez);
foreach ($bez as $k => $lista) {
    if (empty($wzory[$k])) { $brakWzoru[$k] = count($lista); continue; }
    arsort($wzory[$k]); $naj = array_key_first($wzory[$k]); $ile = $wzory[$k][$naj]; $razem = array_sum($wzory[$k]);
    $ascii = strtr($k, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ł'=>'L','Ś'=>'S','Ż'=>'Z']);
    if ($ile / $razem < 0.6) { $brakWzoru[$k . ' (niepewne: tylko ' . $ile . ' z ' . $razem . ')'] = count($lista); continue; }
    if (in_array($ascii, $pomin) || in_array($k, $pomin)) { $brakWzoru[$k . ' (pominiete na zyczenie)'] = count($lista); continue; }
    $ids = array_map('intval', explode(',', $naj));
    echo "== Rodium: \"$k\" - " . count($lista) . " produktow bez kategorii\n";
    echo "   proponowane kategorie (tak ma $ile z $razem innych produktow tej grupy):\n";
    foreach ($ids as $i) echo "      - " . ($sciezki[$i] ?? $i) . "\n";
    foreach (array_slice($lista, 0, 3) as $r) echo "   np. {$r['sku']} | " . mb_substr((string)$r['nazwa'], 0, 55) . "\n";
    echo "\n";
    foreach ($lista as $r) foreach ($ids as $i) $plan[] = [$i, (int)$r['entity_id']];
}
if ($brakWzoru) { echo "== POMINIETE (brak wzoru, wzor niepewny lub na zyczenie):\n"; foreach ($brakWzoru as $k => $n) echo "   \"$k\": $n\n"; }
$prod = count(array_unique(array_column($plan, 1)));
echo "\nRazem do przypisania: $prod produktow (" . count($plan) . " przypisan)\n";

if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
if (!$plan) exit("Nic do zmiany.\n");
$ins = $p->prepare("INSERT IGNORE INTO catalog_category_product (category_id, product_id, position) VALUES (?, ?, 0)");
$zrobione = []; $p->beginTransaction();
foreach ($plan as $r) { $ins->execute($r); if ($ins->rowCount()) $zrobione[] = $r; }
$p->commit();
$f = "$dir/kategorie-rodium-" . date('Ymd-His') . '.json';
file_put_contents($f, json_encode($zrobione));
echo "\nPRZYPISANO: " . count($zrobione) . " przypisan dla $prod produktow. Kopia: " . basename($f) . "\nNa stronie widoczne po nocnym odswiezeniu (23:10).\n";
