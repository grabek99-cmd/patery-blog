<?php
// hefra-raport.php - TYLKO ODCZYT: produkty Hefra (nazwa, opis krotki, producent lub kategoria z "Hefra"),
// stan, oraz proponowane miejsce przekierowania 301 dla tych bez stanu:
// najglebsza kategoria produktu, w ktorej sa jeszcze produkty NIE-Hefra na stanie.
// Wynik: ekran + ../private_html/hefra-plan.csv
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$a = fn($k, $t = 4) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=$t")->fetchColumn();
$NM = $a('name'); $ST = $a('status'); $SD = $a('short_description'); $MF = $a('manufacturer'); $NC = $a('name', 3); $AC = $a('is_active', 3);
// kategorie z "Hefra" w nazwie
$katHefra = $p->query("SELECT entity_id FROM catalog_category_entity_varchar WHERE attribute_id=$NC AND store_id=0 AND value LIKE '%hefra%'")->fetchAll(PDO::FETCH_COLUMN);
$kn = []; foreach ($p->query("SELECT c.entity_id, c.level, c.path, v.value FROM catalog_category_entity c JOIN catalog_category_entity_varchar v ON v.entity_id=c.entity_id AND v.attribute_id=$NC AND v.store_id=0") as $r) $kn[$r['entity_id']] = $r;
$akt = []; foreach ($p->query("SELECT entity_id, value FROM catalog_category_entity_int WHERE attribute_id=$AC AND store_id=0") as $r) $akt[$r[0]] = (int)$r[1];
$mfH = $MF ? $p->query("SELECT o.option_id FROM eav_attribute_option o JOIN eav_attribute_option_value v ON v.option_id=o.option_id WHERE o.attribute_id=$MF AND v.value LIKE '%hefra%'")->fetchAll(PDO::FETCH_COLUMN) : [];
$prod = $p->query("SELECT e.entity_id, e.sku,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) nazwa,
  (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$ST AND store_id=0) st,
  (SELECT value FROM catalog_product_entity_text WHERE entity_id=e.entity_id AND attribute_id=$SD AND store_id=0) krotki,
  " . ($MF ? "(SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$MF AND store_id=0)" : "NULL") . " prod,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan,
  (SELECT GROUP_CONCAT(category_id) FROM catalog_category_product WHERE product_id=e.entity_id) kat
  FROM catalog_product_entity e")->fetchAll(PDO::FETCH_ASSOC);
$isH = function ($r) use ($katHefra, $mfH) {
    if (preg_match('~hefra~iu', $r['nazwa'] . ' ' . $r['krotki'])) return true;
    if ($r['prod'] && in_array($r['prod'], $mfH)) return true;
    foreach (explode(',', (string)$r['kat']) as $k) if (in_array($k, $katHefra)) return true;
    return false;
};
$hef = []; $inne = [];
foreach ($prod as $r) { if ($isH($r)) $hef[] = $r; else $inne[] = $r; }
// kategorie z produktami NIE-Hefra wlaczonymi na stanie
$zywe = [];
foreach ($inne as $r) if ((int)$r['st'] === 1 && (float)$r['stan'] > 0) foreach (explode(',', (string)$r['kat']) as $k) if ($k !== '') $zywe[$k] = ($zywe[$k] ?? 0) + 1;
$wl = array_filter($hef, fn($r) => (int)$r['st'] === 1);
$naStanie = array_filter($wl, fn($r) => (float)$r['stan'] > 0); $bez = array_filter($wl, fn($r) => (float)$r['stan'] <= 0);
echo "Produkty Hefra: " . count($hef) . " | wlaczone: " . count($wl) . " | wlaczone NA STANIE: " . count($naStanie) . " | wlaczone BEZ STANU: " . count($bez) . " | wylaczone: " . (count($hef) - count($wl)) . "\n";
echo "Kategorie z 'Hefra' w nazwie: " . implode(', ', array_map(fn($k) => "$k " . ($kn[$k]['value'] ?? ''), $katHefra)) . "\n\n";
$cel = []; $csv = [['sku', 'nazwa', 'cel_kategoria_id', 'cel_kategoria']];
foreach ($bez as $r) {
    $best = null;
    foreach (explode(',', (string)$r['kat']) as $k) {
        if ($k === '' || empty($zywe[$k]) || in_array($k, $katHefra) || ($akt[$k] ?? 1) !== 1 || (int)($kn[$k]['level'] ?? 0) < 2) continue;
        if (!$best || $kn[$k]['level'] > $kn[$best]['level']) $best = $k;
    }
    $t = $best ? "$best " . $kn[$best]['value'] : '(brak - strona glowna lub recznie)';
    $cel[$t] = ($cel[$t] ?? 0) + 1; $csv[] = [$r['sku'], $r['nazwa'], $best, $best ? $kn[$best]['value'] : ''];
}
arsort($cel);
echo "== Proponowane przekierowania 301 dla " . count($bez) . " produktow Hefra bez stanu (kategoria docelowa -> ile produktow):\n";
foreach ($cel as $t => $n) echo "  " . str_pad($n, 5) . "-> $t\n";
echo "\n== Przyklady Hefra NA STANIE (zostaja bez zmian):\n"; foreach (array_slice($naStanie, 0, 8) as $r) echo "  {$r['sku']} | stan {$r['stan']} | " . mb_substr((string)$r['nazwa'], 0, 55) . "\n";
echo "\n== Przyklady Hefra BEZ STANU:\n"; foreach (array_slice($bez, 0, 12) as $r) echo "  {$r['sku']} | " . mb_substr((string)$r['nazwa'], 0, 60) . "\n";
// drzewo kategorii: produkty NIE-Hefra na stanie / Hefra bez stanu
if (in_array('kategorie', $argv)) {
    $hb = []; foreach ($bez as $r) foreach (explode(',', (string)$r['kat']) as $k) if ($k !== '') $hb[$k] = ($hb[$k] ?? 0) + 1;
    echo "\n== Kategorie (aktywne): ID | NIE-Hefra na stanie | Hefra bez stanu | sciezka\n";
    $sc = fn($k) => implode(' > ', array_map(fn($i) => $kn[$i]['value'] ?? $i, array_slice(explode('/', $kn[$k]['path']), 2)));
    uasort($kn, fn($x, $y) => strcmp($x['path'], $y['path']));
    foreach ($kn as $k => $r) { if ((int)$r['level'] < 2 || ($akt[$k] ?? 1) !== 1) continue; if (empty($zywe[$k]) && empty($hb[$k])) continue;
        echo str_pad($k, 5) . "| " . str_pad($zywe[$k] ?? 0, 5) . "| " . str_pad($hb[$k] ?? 0, 5) . "| " . $sc($k) . "\n"; }
}
$f = fopen(dirname(__FILE__) . '/hefra-plan.csv', 'w'); fwrite($f, "\xEF\xBB\xBF"); foreach ($csv as $r) fputcsv($f, $r, ';'); fclose($f);
echo "\nPelna lista: ../private_html/hefra-plan.csv\n";
