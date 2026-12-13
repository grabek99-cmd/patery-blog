<?php
// prezent-chrzest.php - patery, kategoria "Prezent dla dziecka" (43) z podkategoriami, tylko WLACZONE SREBRNE produkty
// (bez posrebrzanych, bez Rogu obfitosci i Bucika):
//  1) dodaje 3 zdjecia na chrzest na koniec galerii, ALT PL i EN z nazwa produktu
//  2) ukrywa w galerii ogolna grafike "wzory-tekstow-grawerowanej-tabliczki.jpg" (zastapiona wzorami na chrzest)
//   php ../private_html/prezent-chrzest.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/prezent-chrzest.php tak      -> zapis
//   php ../private_html/prezent-chrzest.php kat=122,162 [dodaj=SKU1,SKU2] [tak]  -> tylko wybrane kategorie, dodatkowe SKU jako srebrne
//   php ../private_html/prezent-chrzest.php cofnij   -> cofa ostatni zapis
$KAT = 43; $EN = 4;
$ZDJ = [
  ['plik' => 'srebrna-lyzeczka-na-chrzest-pudelko-z-grawerowana-tabliczka.jpg', 'pl' => '%s – pudełko prezentowe z grawerowaną tabliczką na chrzest', 'en' => '%s – gift box with an engraved christening plaque'],
  ['plik' => 'pudelko-z-tabliczka-i-certyfikatem-na-chrzest.jpg',              'pl' => '%s – pudełko z tabliczką z dedykacją i certyfikatem',        'en' => '%s – gift box with a dedication plaque and certificate'],
  ['plik' => 'wzory-tekstow-tabliczki-na-chrzest.jpg',                          'pl' => '%s – wzory tekstów na tabliczkę na chrzest',                  'en' => '%s – sample christening plaque texts'],
];
$OGOLNA = '/w/z/wzory-tekstow-grawerowanej-tabliczki.jpg';
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1)); $tryb = in_array('cofnij', $args, true) ? 'cofnij' : (in_array('tak', $args, true) ? 'tak' : '');
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html'; $src = "$priv/zdjecia-chrzest"; $media = getcwd() . '/pub/media/catalog/product';
$aid = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$NM = $aid('name'); $ST = $aid('status'); $aGal = $aid('media_gallery');
if ($tryb === 'cofnij') {
    $k = glob("$priv/prezent-chrzest-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $j = json_decode(file_get_contents($f), true); $n = 0;
    foreach (array_chunk($j['dodane'], 500) as $ch) $n += $p->exec("DELETE FROM catalog_product_entity_media_gallery WHERE value_id IN (" . implode(',', array_map('intval', $ch)) . ")");
    foreach (array_chunk($j['ukryte'], 500) as $ch) $p->exec("UPDATE catalog_product_entity_media_gallery_value SET disabled=0 WHERE record_id IN (" . implode(',', array_map('intval', $ch)) . ")");
    rename($f, "$f.cofniete"); exit("Usunieto zdjec: $n, przywrocono ogolna grafike: " . count($j['ukryte']) . "\n");
}
foreach ($ZDJ as $z) if (!is_file("$src/{$z['plik']}")) exit("BRAK pliku $src/{$z['plik']} - najpierw pobierz zdjecia\n");
$kk = [$KAT]; $plus = []; foreach ($args as $a) { if (preg_match('~^kat=([0-9,]+)$~', $a, $m)) $kk = array_filter(array_map('intval', explode(',', $m[1]))); if (preg_match('~^dodaj=(.+)$~', $a, $m)) $plus = explode(',', strtoupper($m[1])); }
$kat = []; foreach ($kk as $K) foreach ($p->query("SELECT entity_id FROM catalog_category_entity WHERE entity_id=$K OR path LIKE '%/$K/%'")->fetchAll(PDO::FETCH_COLUMN) as $x) $kat[$x] = $x;
$prod = $p->query("SELECT DISTINCT e.entity_id, e.sku, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) pl,
   (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=$EN) en
  FROM catalog_category_product cp JOIN catalog_product_entity e ON e.entity_id=cp.product_id
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=$ST AND s.store_id=0 AND s.value=1
  WHERE cp.category_id IN (" . implode(',', $kat) . ") ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$srebrne = []; $pom = [];
foreach ($prod as $r) {
    $n = (string)$r['pl'];
    if (in_array(strtoupper($r['sku']), $plus, true) || (preg_match('~srebr|925~iu', $n) && !preg_match('~posrebrz|platerow|silver.?plated|róg obfito|rog obfito|bucik~iu', $n))) $srebrne[] = $r; else $pom[] = $r;
}
echo "Kategorie: " . implode(',', $kk) . " (z podkategoriami) | wlaczonych: " . count($prod) . " | SREBRNE: " . count($srebrne) . " | pominiete: " . count($pom) . "\n";
$niePosr = array_filter($pom, fn($r) => !preg_match('~posrebrz|platerow~iu', (string)$r['pl']));
echo "Pominiete NIE-posrebrzane (sprawdz, czy to nie srebro - mozna dodac: dodaj=SKU1,SKU2): " . count($niePosr) . "\n";
foreach ($niePosr as $r) echo "  ? {$r['sku']} | " . mb_substr((string)$r['pl'], 0, 70) . "\n";
$sl = []; foreach ($srebrne as $r) if (preg_match('~komuni|wieczerz|rodzina|macierzy|bierzmow|slub|ślub~iu', (string)$r['pl'])) $sl[] = $r;
echo "Srebrne, ale NIE na chrzest (komunia, Ostatnia Wieczerza, Swieta Rodzina...): " . count($sl) . "\n"; foreach (array_slice($sl, 0, 15) as $r) echo "  ! {$r['sku']} | " . mb_substr((string)$r['pl'], 0, 70) . "\n";
$sc = fn($f) => '/' . $f[0] . '/' . $f[1] . '/' . $f;
$sJ = $p->prepare("SELECT COUNT(*) FROM catalog_product_entity_media_gallery g JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id WHERE t.entity_id=? AND g.value=?");
$sM = $p->prepare("SELECT COALESCE(MAX(v.position),0) mx, COUNT(*) ile FROM catalog_product_entity_media_gallery_value v JOIN catalog_product_entity_media_gallery g ON g.value_id=v.value_id WHERE v.entity_id=? AND v.store_id=0 AND g.value NOT LIKE '%wzory-tekstow%' AND g.value NOT LIKE '%chrzest%'");
$sO = $p->prepare("SELECT v.record_id FROM catalog_product_entity_media_gallery_value v JOIN catalog_product_entity_media_gallery g ON g.value_id=v.value_id WHERE v.entity_id=? AND g.value=? AND v.disabled=0");
$zapis = $tryb === 'tak';
if ($zapis) {
    foreach ($ZDJ as $z) { $cel = $media . $sc($z['plik']); if (!is_dir(dirname($cel))) mkdir(dirname($cel), 0775, true); if (!is_file($cel)) copy("$src/{$z['plik']}", $cel); }
    $iG = $p->prepare("INSERT INTO catalog_product_entity_media_gallery (attribute_id, value, media_type, disabled) VALUES ($aGal, ?, 'image', 0)");
    $iV = $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value (value_id, store_id, entity_id, label, position, disabled) VALUES (?,?,?,?,?,0)");
    $iT = $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value_to_entity (value_id, entity_id) VALUES (?,?)");
    $uD = $p->prepare("UPDATE catalog_product_entity_media_gallery_value SET disabled=1 WHERE record_id=?");
}
$dodane = []; $ukryte = []; $ileP = 0; $bez = 0; $pok = 0; $ileOg = 0;
foreach ($srebrne as $r) {
    $sM->execute([$r['entity_id']]); $mm = $sM->fetch(PDO::FETCH_ASSOC);
    if (!(int)$mm['ile']) { $bez++; continue; }
    $pos = max((int)$mm['mx'], (int)$mm['ile']); $pl = trim(preg_replace('~\s+~u', ' ', (string)$r['pl'])); $en = trim(preg_replace('~\s+~u', ' ', (string)$r['en'])); $nowe = 0;
    if ($zapis) $p->beginTransaction();
    foreach ($ZDJ as $z) {
        $plik = $sc($z['plik']); $sJ->execute([$r['entity_id'], $plik]); if ($sJ->fetchColumn()) continue;
        $pos++; $nowe++; $aP = mb_substr(sprintf($z['pl'], $pl), 0, 250); $aE = $en !== '' ? mb_substr(sprintf($z['en'], $en), 0, 250) : null;
        if ($pok < 6) { echo "  {$r['sku']} | poz. $pos | $plik\n     PL: $aP\n     EN: " . ($aE ?? '(brak)') . "\n"; $pok++; }
        if ($zapis) { $iG->execute([$plik]); $vid = (int)$p->lastInsertId(); $iV->execute([$vid, 0, $r['entity_id'], $aP, $pos]); if ($aE) $iV->execute([$vid, $EN, $r['entity_id'], $aE, $pos]); $iT->execute([$vid, $r['entity_id']]); $dodane[] = $vid; }
    }
    $sO->execute([$r['entity_id'], $OGOLNA]); $rec = $sO->fetchAll(PDO::FETCH_COLUMN);
    if ($rec) { $ileOg++; if ($zapis) foreach ($rec as $x) { $uD->execute([$x]); $ukryte[] = (int)$x; } }
    if ($zapis) $p->commit();
    if ($nowe) $ileP++;
}
if ($zapis) { $f = "$priv/prezent-chrzest-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode(['dodane' => $dodane, 'ukryte' => $ukryte])); echo "\nZapisano: " . count($dodane) . " zdjec, ukryto ogolna grafike w $ileOg produktach. Kopia: " . basename($f) . "\n"; }
echo "\nSrebrnych: " . count($srebrne) . " | dostana zdjecia: $ileP | bez wlasnych zdjec (pominiete): $bez | ogolna grafika do ukrycia w: $ileOg" . ($zapis ? '' : "\nPodglad - nic nie zmieniono. Zapis: dopisz tak") . "\n";
