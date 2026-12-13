<?php
// ramki-zdjecia.php - patery: dodaje 3 przykladowe zdjecia grawerowanych tabliczek na KONIEC galerii produktow z kategorii ramek.
// Pliki raz w pub/media/catalog/product (wspolne), kazdy produkt dostaje wlasne wpisy galerii z wlasnym ALT:
//   widok 0 (PL): "Nazwa produktu – ...", widok angielski (gdy produkt ma angielska nazwe): "English name – ...".
// Uruchamiane w public_html patery (zdjecia w ../private_html/zdjecia-ramki/):
//   php ../private_html/ramki-zdjecia.php              -> lista kategorii z "ramk" w nazwie (NIC NIE ZMIENIA)
//   php ../private_html/ramki-zdjecia.php 12           -> podglad dla kategorii 12 z podkategoriami (NIC NIE ZMIENIA)
//   php ../private_html/ramki-zdjecia.php 12 tak       -> zapis (lista dodanych wpisow w private_html)
//   php ../private_html/ramki-zdjecia.php cofnij       -> usuwa wpisy galerii dodane ostatnim zapisem
$ZDJ = [
  ['plik' => 'grawerowana-tabliczka-z-cytatem-tyl-ramki.jpg',   'pl' => '%s – grawerowana tabliczka z cytatem na tyle ramki', 'en' => '%s – engraved plaque with a quote on the back of the frame'],
  ['plik' => 'grawerowana-tabliczka-z-zyczeniami-na-ramce.jpg',  'pl' => '%s – przykładowa tabliczka z życzeniami do grawerowania', 'en' => '%s – example engraved plaque with birthday wishes'],
  ['plik' => 'tabliczka-z-dedykacja-srebrne-gody-ramka.jpg',     'pl' => '%s – tabliczka z dedykacją na srebrne gody', 'en' => '%s – engraved dedication plaque for a silver wedding anniversary'],
];
$EN = 4; // widok sklepu angielskiego
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$priv = dirname(getcwd()) . '/private_html'; $src = "$priv/zdjecia-ramki"; $media = getcwd() . '/pub/media/catalog/product';
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$a1 = $args[0] ?? ''; $zapis = in_array('tak', $args, true);
$aid = fn($k, $t) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=$t")->fetchColumn();
$aGal = $aid('media_gallery', 4); $aName = $aid('name', 4); $aNameC = $aid('name', 3);

if ($a1 === 'cofnij') {
    $k = glob("$priv/ramki-zdjecia-dodane-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $ids = json_decode(file_get_contents($f), true); $n = 0;
    foreach (array_chunk($ids, 500) as $ch) $n += $p->exec("DELETE FROM catalog_product_entity_media_gallery WHERE value_id IN (" . implode(',', array_map('intval', $ch)) . ")");
    rename($f, $f . '.cofniete'); exit("Usunieto wpisow galerii: $n. Pliki zdjec zostaja w pub/media.\n");
}
if ($a1 === '') {
    $s = $p->query("SELECT c.entity_id, c.path, v.value nazwa, (SELECT COUNT(*) FROM catalog_category_product cp WHERE cp.category_id=c.entity_id) ile
        FROM catalog_category_entity c JOIN catalog_category_entity_varchar v ON v.entity_id=c.entity_id AND v.attribute_id=$aNameC AND v.store_id=0
        WHERE v.value LIKE '%ramk%' ORDER BY c.path");
    echo "Kategorie z 'ramk' w nazwie (ID | produktow | nazwa | sciezka):\n";
    foreach ($s as $r) echo str_pad($r['entity_id'], 6) . "| " . str_pad($r['ile'], 5) . "| {$r['nazwa']} | {$r['path']}\n";
    exit("\nWybierz ID i uruchom: php ../private_html/ramki-zdjecia.php ID\n");
}
foreach ($ZDJ as $z) if (!is_file("$src/{$z['plik']}")) exit("BRAK pliku $src/{$z['plik']} - najpierw pobierz zdjecia\n");
$kat = []; foreach (array_filter(array_map('intval', explode(',', $a1))) as $k) {
    $s = $p->prepare("SELECT entity_id FROM catalog_category_entity WHERE entity_id=? OR path LIKE ?"); $s->execute([$k, "%/$k/%"]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $i) $kat[$i] = 1;
}
$in = implode(',', array_keys($kat)) ?: '0';
$prod = $p->query("SELECT DISTINCT e.entity_id, e.sku FROM catalog_category_product cp JOIN catalog_product_entity e ON e.entity_id=cp.product_id WHERE cp.category_id IN ($in) ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$sN = $p->prepare("SELECT value FROM catalog_product_entity_varchar WHERE entity_id=? AND attribute_id=$aName AND store_id=?");
$sJest = $p->prepare("SELECT COUNT(*) FROM catalog_product_entity_media_gallery g JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id WHERE t.entity_id=? AND g.value=?");
$sMax = $p->prepare("SELECT COALESCE(MAX(v.position),0) mx, COUNT(DISTINCT v.value_id) ile FROM catalog_product_entity_media_gallery_value v JOIN catalog_product_entity_media_gallery g ON g.value_id=v.value_id WHERE v.entity_id=? AND v.store_id=0 AND g.value NOT LIKE '%tabliczk%'");
$sc = fn($f) => '/' . $f[0] . '/' . $f[1] . '/' . $f;
if ($zapis) {
    foreach ($ZDJ as $z) { $cel = $media . $sc($z['plik']); if (!is_dir(dirname($cel))) mkdir(dirname($cel), 0775, true); if (!is_file($cel)) copy("$src/{$z['plik']}", $cel); }
    $iG = $p->prepare("INSERT INTO catalog_product_entity_media_gallery (attribute_id, value, media_type, disabled) VALUES ($aGal, ?, 'image', 0)");
    $iV = $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value (value_id, store_id, entity_id, label, position, disabled) VALUES (?,?,?,?,?,0)");
    $iT = $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value_to_entity (value_id, entity_id) VALUES (?,?)");
}
$dodane = []; $ile = 0; $juz = 0; $bez = 0; $pok = 0;
foreach ($prod as $r) {
    $sN->execute([$r['entity_id'], 0]); $pl = trim(preg_replace('~\s+~u', ' ', (string)$sN->fetchColumn()));
    $sN->execute([$r['entity_id'], $EN]); $en = trim(preg_replace('~\s+~u', ' ', (string)$sN->fetchColumn()));
    $sMax->execute([$r['entity_id']]); $mm = $sMax->fetch(PDO::FETCH_ASSOC);
    if (!(int)$mm['ile']) { $bez++; echo "  POMIJAM {$r['sku']} - brak wlasnych zdjec\n"; continue; }
    $pos = max((int)$mm['mx'], (int)$mm['ile']); $nowe = 0;
    foreach ($ZDJ as $z) {
        $plik = $sc($z['plik']); $sJest->execute([$r['entity_id'], $plik]); if ($sJest->fetchColumn()) continue;
        $pos++; $nowe++; $altPl = mb_substr(sprintf($z['pl'], $pl), 0, 250); $altEn = $en !== '' ? mb_substr(sprintf($z['en'], $en), 0, 250) : null;
        if ($pok < 6) { echo "  {$r['sku']} | poz. $pos | $plik\n     PL: $altPl\n     EN: " . ($altEn ?? '(brak angielskiej nazwy - EN pokaze PL)') . "\n"; $pok++; }
        if ($zapis) {
            $p->beginTransaction();
            $iG->execute([$plik]); $vid = (int)$p->lastInsertId();
            $iV->execute([$vid, 0, $r['entity_id'], $altPl, $pos]);
            if ($altEn) $iV->execute([$vid, $EN, $r['entity_id'], $altEn, $pos]);
            $iT->execute([$vid, $r['entity_id']]);
            $p->commit(); $dodane[] = $vid;
        }
    }
    if ($nowe) $ile++; else $juz++;
}
if ($zapis && $dodane) { $f = "$priv/ramki-zdjecia-dodane-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($dodane)); echo "\nZapisano: " . count($dodane) . " wpisow. Lista: " . basename($f) . "\n"; }
echo "\nProduktow w kategorii: " . count($prod) . " | dostana zdjecia: $ile | juz maja: $juz | pominiete (bez zdjec): $bez" . ($zapis ? '' : "\nPodglad - nic nie zmieniono. Zapis: dopisz tak") . "\n";
