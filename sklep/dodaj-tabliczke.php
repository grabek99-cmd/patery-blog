<?php
// dodaj-tabliczke.php - dodaje do produktow opcje niestandardowa (Customizable Option) typu Obszar:
//   "Tabliczka do wygrawerowania", niewymagana, bez doplaty, max 200 znakow.
// Pomija produkty, ktore juz maja opcje z "tabliczk" w tytule, oraz typy bez opcji (grouped, bundle, giftcard...).
// Uruchamiane w public_html sklepu:
//   php ../private_html/dodaj-tabliczke.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/dodaj-tabliczke.php tak      -> zapis (lista w private_html)
//   php ../private_html/dodaj-tabliczke.php cofnij   -> usuwa opcje dodane ostatnim zapisem
$TYTUL = 'Tabliczka do wygrawerowania'; $TYP = 'area'; $MAX = 200; $TYPY = ['simple', 'virtual', 'configurable', 'downloadable'];
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html'; $tryb = $argv[1] ?? '';
$rel = $p->query("SHOW COLUMNS FROM {$x}catalog_product_entity LIKE 'row_id'")->fetch() ? 'row_id' : 'entity_id';

if ($tryb === 'cofnij') {
    $k = glob("$priv/tabliczka-dodane-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $j = json_decode(file_get_contents($f), true); $n = 0;
    foreach (array_chunk($j['opcje'], 500) as $ch) $n += $p->exec("DELETE FROM {$x}catalog_product_option WHERE option_id IN (" . implode(',', array_map('intval', $ch)) . ")");
    foreach (array_chunk($j['has_options_0'], 500) as $ch) $p->exec("UPDATE {$x}catalog_product_entity SET has_options=0 WHERE $rel IN (" . implode(',', array_map('intval', $ch)) . ") AND $rel NOT IN (SELECT product_id FROM {$x}catalog_product_option)");
    rename($f, "$f.cofniete"); exit("Usunieto opcji: $n, przywrocono has_options=0 dla " . count($j['has_options_0']) . " produktow (z $f)\n");
}

$wszystkie = $p->query("SELECT type_id, COUNT(*) FROM {$x}catalog_product_entity GROUP BY type_id")->fetchAll(PDO::FETCH_KEY_PAIR);
echo "Produkty w sklepie wg typu: " . json_encode($wszystkie) . "\n";
$inTyp = implode(',', array_map([$p, 'quote'], $TYPY));
$prod = $p->query("SELECT e.$rel AS rid, e.sku, e.has_options,
    (SELECT COUNT(*) FROM {$x}catalog_product_option o JOIN {$x}catalog_product_option_title t ON t.option_id=o.option_id AND t.store_id=0 WHERE o.product_id=e.$rel AND t.title LIKE '%tabliczk%') AS ma,
    (SELECT COALESCE(MAX(sort_order),0) FROM {$x}catalog_product_option o WHERE o.product_id=e.$rel) AS so
    FROM {$x}catalog_product_entity e WHERE e.type_id IN ($inTyp) ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$doDodania = array_values(array_filter($prod, fn($r) => !$r['ma'])); $juz = count($prod) - count($doDodania);
$innych = (int)$p->query("SELECT COUNT(DISTINCT product_id) FROM {$x}catalog_product_option")->fetchColumn();
echo "Produktow z typem obslugujacym opcje: " . count($prod) . " | juz maja opcje z 'tabliczk': $juz | do dodania: " . count($doDodania) . "\n";
echo "(produktow z jakimikolwiek opcjami przed zmiana: $innych - nowa opcja dojdzie na koniec ich listy opcji)\n";
foreach (array_slice($doDodania, 0, 3) as $r) echo "  np. {$r['sku']}: + \"$TYTUL\" (Obszar, niewymagane, 0 zl, max $MAX znakow)\n";
if ($tryb !== 'tak') exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
if (!$doDodania) exit(date('Y-m-d H:i') . " Brak nowych produktow - nic do dodania\n");

$insO = $p->prepare("INSERT INTO {$x}catalog_product_option (product_id, type, is_require, sku, max_characters, file_extension, image_size_x, image_size_y, sort_order) VALUES (?,?,0,NULL,?,NULL,0,0,?)");
$insT = $p->prepare("INSERT INTO {$x}catalog_product_option_title (option_id, store_id, title) VALUES (?,0,?)");
$insP = $p->prepare("INSERT INTO {$x}catalog_product_option_price (option_id, store_id, price, price_type) VALUES (?,0,0,'fixed')");
$updH = $p->prepare("UPDATE {$x}catalog_product_entity SET has_options=1 WHERE $rel=?");
$opcje = []; $hasZero = [];
foreach (array_chunk($doDodania, 200) as $ch) {
    $p->beginTransaction();
    foreach ($ch as $r) {
        $insO->execute([$r['rid'], $TYP, $MAX, (int)$r['so'] + 1]); $oid = (int)$p->lastInsertId();
        $insT->execute([$oid, $TYTUL]); $insP->execute([$oid]); $opcje[] = $oid;
        if (!(int)$r['has_options']) { $updH->execute([$r['rid']]); $hasZero[] = $r['rid']; }
    }
    $p->commit();
}
$f = "$priv/tabliczka-dodane-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode(['opcje' => $opcje, 'has_options_0' => $hasZero]));
echo "\n" . date('Y-m-d H:i') . " Zapisano: dodano opcji " . count($opcje) . ". Lista do cofniecia: $f\n";
