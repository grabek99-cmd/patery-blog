<?php
// patery-tabliczka.php - SREBRNE produkty (bez posrebrzanych): dodaje pole "Tabliczka na opakowaniu/czcionka" (kopia istniejacej opcji: typ, limit znakow, cena,
// tytuly PL i EN) do WLACZONYCH produktow, ktore nie maja zadnej opcji z "tabliczk", "grawer" lub "czcion" w tytule.
// + obrazek z wzorami tekstow tabliczki na koniec galerii (ALT PL i EN) + zakladka EN z tymi samymi kategoriami co PL.
//   php ../private_html/patery-tabliczka.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/patery-tabliczka.php tak      -> zapis
//   php ../private_html/patery-tabliczka.php cofnij   -> usuwa opcje dodane ostatnim zapisem
$WZOR = 'Tabliczka na opakowaniu/czcionka';
$OBRAZ = 'wzory-tekstow-grawerowanej-tabliczki.jpg'; $ALT_PL = '%s – wzory tekstów na grawerowaną tabliczkę'; $ALT_EN = '%s – sample texts for the engraved plaque'; $EN = 4; $TYPY = ['simple', 'virtual', 'configurable'];
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1)); $tryb = $args[0] ?? '';
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html';
if ($tryb === 'cofnij') {
    $k = glob("$priv/patery-tabliczka-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $j = json_decode(file_get_contents($f), true); $n = 0;
    foreach (array_chunk($j['opcje'], 500) as $ch) $n += $p->exec("DELETE FROM catalog_product_option WHERE option_id IN (" . implode(',', array_map('intval', $ch)) . ")");
    foreach (array_chunk($j['has0'], 500) as $ch) $p->exec("UPDATE catalog_product_entity SET has_options=0 WHERE entity_id IN (" . implode(',', array_map('intval', $ch)) . ") AND entity_id NOT IN (SELECT product_id FROM catalog_product_option)");
    $g = 0; foreach (array_chunk($j['galeria'] ?? [], 500) as $ch) $g += $p->exec("DELETE FROM catalog_product_entity_media_gallery WHERE value_id IN (" . implode(',', array_map('intval', $ch)) . ")");
    if (!empty($j['zakladka_en'])) $p->prepare("UPDATE swissup_easytabs_entity SET conditions_serialized=? WHERE tab_id=35")->execute([$j['zakladka_en']]);
    rename($f, "$f.cofniete"); exit("Usunieto opcji: $n, zdjec: $g, zakladka EN przywrocona\n");
}
// zakladka
echo "== Zakladki Easytabs 'Tabliczka' (bez tresci):\n";
foreach ($p->query("SELECT * FROM swissup_easytabs_entity WHERE alias IN ('Tabliczka','grawer','grawer2')")->fetchAll(PDO::FETCH_ASSOC) as $r) {
    unset($r['widget_content']); $st = $p->query("SELECT GROUP_CONCAT(store_id) FROM swissup_easytabs_store WHERE tab_id={$r['tab_id']}")->fetchColumn();
    echo "  " . json_encode($r, JSON_UNESCAPED_UNICODE) . " | sklepy: $st\n";
}
$plC = json_decode($p->query("SELECT conditions_serialized FROM swissup_easytabs_entity WHERE tab_id=18")->fetchColumn(), true)['conditions'][0]['value'] ?? '';
$enRaw = $p->query("SELECT conditions_serialized FROM swissup_easytabs_entity WHERE tab_id=35")->fetchColumn(); $enJ = json_decode($enRaw, true); $enC = $enJ['conditions'][0]['value'] ?? '';
$brak = array_diff(explode(',', $plC), explode(',', $enC));
echo "\nZakladka EN (35) - brakujace kategorie wzgledem PL (18): " . ($brak ? implode(',', $brak) : 'brak roznic') . "\n";
// wzor opcji
$w = $p->query("SELECT o.* FROM catalog_product_option o JOIN catalog_product_option_title t ON t.option_id=o.option_id AND t.store_id=0 WHERE t.title=" . $p->quote($WZOR) . " ORDER BY o.option_id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$w) exit("Nie znaleziono wzoru opcji '$WZOR'\n");
$wt = $p->query("SELECT store_id, title FROM catalog_product_option_title WHERE option_id={$w['option_id']}")->fetchAll(PDO::FETCH_KEY_PAIR);
$wp = $p->query("SELECT store_id, price, price_type FROM catalog_product_option_price WHERE option_id={$w['option_id']}")->fetchAll(PDO::FETCH_ASSOC);
echo "\n== Wzor opcji (z produktu ID {$w['product_id']}): typ {$w['type']}, wymagana {$w['is_require']}, max znakow {$w['max_characters']}, tytuly " . json_encode($wt, JSON_UNESCAPED_UNICODE) . ", cena " . json_encode($wp) . "\n";
$ST = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='status'")->fetchColumn();
$NM = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='name'")->fetchColumn();
$inTyp = implode(',', array_map([$p, 'quote'], $TYPY));
$prod = $p->query("SELECT e.entity_id, e.sku, e.has_options, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) nazwa,
    (SELECT COALESCE(MAX(sort_order),0) FROM catalog_product_option o WHERE o.product_id=e.entity_id) so
  FROM catalog_product_entity e JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=$ST AND s.store_id=0 AND s.value=1
  WHERE e.type_id IN ($inTyp) AND NOT EXISTS (SELECT 1 FROM catalog_product_option o JOIN catalog_product_option_title t ON t.option_id=o.option_id
     WHERE o.product_id=e.entity_id AND (t.title LIKE '%abliczk%' OR t.title LIKE '%rawer%' OR t.title LIKE '%czcion%'))
  ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$wszystkie = count($prod);
$pominiete = array_values(array_filter($prod, fn($r) => !preg_match('~srebr|925~iu', (string)$r['nazwa']) || preg_match('~posrebrz|platerow|silver.?plated~iu', (string)$r['nazwa'])));
$prod = array_values(array_filter($prod, fn($r) => preg_match('~srebr|925~iu', (string)$r['nazwa']) && !preg_match('~posrebrz|platerow|silver.?plated~iu', (string)$r['nazwa'])));
echo "\nWlaczonych produktow bez pola tabliczki/graweru: $wszystkie | SREBRNE (dostana pole i obrazek): " . count($prod) . " | pominiete (posrebrzane lub bez 'srebr'/'925' w nazwie): " . count($pominiete) . "\n";
echo "Przyklady pominietych:\n"; foreach (array_slice($pominiete, 0, 12) as $r) echo "  - {$r['sku']} | " . mb_substr((string)$r['nazwa'], 0, 60) . "\n";
echo "Przyklady srebrnych:\n";
foreach (array_slice($prod, 0, 15) as $r) echo "  {$r['sku']} | " . mb_substr((string)$r['nazwa'], 0, 60) . "\n";
if ($tryb !== 'tak') exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
$iO = $p->prepare("INSERT INTO catalog_product_option (product_id, type, is_require, sku, max_characters, file_extension, image_size_x, image_size_y, sort_order) VALUES (?,?,?,NULL,?,NULL,0,0,?)");
$iT = $p->prepare("INSERT INTO catalog_product_option_title (option_id, store_id, title) VALUES (?,?,?)");
$iP = $p->prepare("INSERT INTO catalog_product_option_price (option_id, store_id, price, price_type) VALUES (?,?,?,?)");
$uH = $p->prepare("UPDATE catalog_product_entity SET has_options=1 WHERE entity_id=?");
$opcje = []; $has0 = [];
foreach (array_chunk($prod, 200) as $ch) {
    $p->beginTransaction();
    foreach ($ch as $r) {
        $iO->execute([$r['entity_id'], $w['type'], $w['is_require'], $w['max_characters'], (int)$r['so'] + 1]); $oid = (int)$p->lastInsertId();
        foreach ($wt as $s => $t) $iT->execute([$oid, $s, $t]);
        foreach ($wp as $x) $iP->execute([$oid, $x['store_id'], $x['price'], $x['price_type']]);
        $opcje[] = $oid; if (!(int)$r['has_options']) { $uH->execute([$r['entity_id']]); $has0[] = (int)$r['entity_id']; }
    }
    $p->commit();
}
// obrazek na koniec galerii
$src = "$priv/zdjecia-ramki/$OBRAZ"; $plik = '/' . $OBRAZ[0] . '/' . $OBRAZ[1] . '/' . $OBRAZ; $cel = getcwd() . '/pub/media/catalog/product' . $plik;
$galeria = [];
if (is_file($src)) {
    if (!is_dir(dirname($cel))) mkdir(dirname($cel), 0775, true); if (!is_file($cel)) copy($src, $cel);
    $aGal = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='media_gallery'")->fetchColumn();
    $sN = $p->prepare("SELECT value FROM catalog_product_entity_varchar WHERE entity_id=? AND attribute_id=$NM AND store_id=?");
    $sJ = $p->prepare("SELECT COUNT(*) FROM catalog_product_entity_media_gallery g JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id WHERE t.entity_id=? AND g.value=?");
    $sM = $p->prepare("SELECT COALESCE(MAX(position),0) mx, COUNT(*) ile FROM catalog_product_entity_media_gallery_value WHERE entity_id=? AND store_id=0");
    $iG = $p->prepare("INSERT INTO catalog_product_entity_media_gallery (attribute_id, value, media_type, disabled) VALUES ($aGal, ?, 'image', 0)");
    $iV = $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value (value_id, store_id, entity_id, label, position, disabled) VALUES (?,?,?,?,?,0)");
    $iE = $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value_to_entity (value_id, entity_id) VALUES (?,?)");
    foreach ($prod as $r) {
        $sJ->execute([$r['entity_id'], $plik]); if ($sJ->fetchColumn()) continue;
        $sM->execute([$r['entity_id']]); $mm = $sM->fetch(PDO::FETCH_ASSOC); if (!(int)$mm['ile']) continue; // bez wlasnych zdjec - pomijamy
        $pos = max((int)$mm['mx'], (int)$mm['ile']) + 1;
        $sN->execute([$r['entity_id'], 0]); $pl = trim(preg_replace('~\s+~u', ' ', (string)$sN->fetchColumn()));
        $sN->execute([$r['entity_id'], $EN]); $en = trim(preg_replace('~\s+~u', ' ', (string)$sN->fetchColumn()));
        $p->beginTransaction();
        $iG->execute([$plik]); $vid = (int)$p->lastInsertId();
        $iV->execute([$vid, 0, $r['entity_id'], mb_substr(sprintf($ALT_PL, $pl), 0, 250), $pos]);
        if ($en !== '') $iV->execute([$vid, $EN, $r['entity_id'], mb_substr(sprintf($ALT_EN, $en), 0, 250), $pos]);
        $iE->execute([$vid, $r['entity_id']]); $p->commit(); $galeria[] = $vid;
    }
} else echo "UWAGA: brak pliku $src - obrazek pominiety\n";
// zakladka EN - te same kategorie co PL
if ($brak) { $enJ['conditions'][0]['value'] = $plC; $p->prepare("UPDATE swissup_easytabs_entity SET conditions_serialized=? WHERE tab_id=35")->execute([json_encode($enJ, JSON_UNESCAPED_SLASHES)]); echo "Zakladka EN: dodano kategorie " . implode(',', $brak) . "\n"; }
$f = "$priv/patery-tabliczka-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode(['opcje' => $opcje, 'has0' => $has0, 'galeria' => $galeria, 'zakladka_en' => $enRaw]));
echo "Obrazek ze wzorami dodany w " . count($galeria) . " produktach.\n";
echo "\nZapisano: dodano pole w " . count($opcje) . " produktach. Kopia: " . basename($f) . "\n";
