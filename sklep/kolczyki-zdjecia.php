<?php
// kolczyki-zdjecia.php - dodaje te same zdjecia na KONIEC galerii produktow z wybranych kategorii:
//   zolte (i kazde inne niz biale) zloto: 3 zdjecia (dedykacje na zlotej tabliczce, tabliczka, pudelko)
//   biale zloto (atrybut kolor_zlota, gdy pusty - nazwa): 1 zdjecie (dedykacje na bialej tabliczce)
// Pliki trafiaja do pub/media/catalog/product raz (wspolne), kazdy produkt dostaje wlasny wpis galerii z wlasnym ALT (nazwa produktu).
// Uruchamiane w public_html sklepu (pliki zdjec w ../private_html/zdjecia-kolczyki/):
//   php ../private_html/kolczyki-zdjecia.php                 -> lista kategorii z "kolczyk" w nazwie (NIC NIE ZMIENIA)
//   php ../private_html/kolczyki-zdjecia.php 12,34            -> podglad dla kategorii 12 i 34 (z podkategoriami) (NIC NIE ZMIENIA)
//   php ../private_html/kolczyki-zdjecia.php 12,34 tak        -> zapis (lista dodanych wpisow w private_html)
//   php ../private_html/kolczyki-zdjecia.php cofnij           -> usuwa wpisy galerii dodane ostatnim zapisem
//   zamiast ID kategorii: wszystkie -> wszystkie produkty sklepu; srebro (nazwa ze "srebr", bez "zlot") dostaje wersje biala
$ZDJ = [ // kolejnosc = kolejnosc w galerii
    ['plik' => 'dedykacje-do-grawerowania-zlota-tabliczka.jpg', 'alt' => '%s – przykładowe dedykacje do grawerowania na tabliczce'],
    ['plik' => 'zlota-tabliczka-z-grawerem-dedykacji.jpg',      'alt' => '%s – złota tabliczka z grawerowaną dedykacją'],
    ['plik' => 'czerwone-pudelko-prezentowe-z-grawerem.jpg',     'alt' => '%s – czerwone pudełko prezentowe z grawerem'],
];
$ZDJ_BIALE = [
    ['plik' => 'dedykacje-do-grawerowania-biale-zloto-tabliczka.jpg', 'alt' => '%s – przykładowe dedykacje do grawerowania na tabliczce'],
];
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html'; $src = "$priv/zdjecia-kolczyki"; $media = getcwd() . '/pub/media/catalog/product';
$a1 = $argv[1] ?? ''; $a2 = $argv[2] ?? ''; $zOpisu = in_array('opisy', $argv, true); if ($a2 === 'opisy') $a2 = $argv[3] ?? '';
$typ = function ($kod) use ($p, $x) { $s = $p->prepare("SELECT entity_type_id FROM {$x}eav_entity_type WHERE entity_type_code=?"); $s->execute([$kod]); return (int)$s->fetchColumn(); };
$attr = function ($kod, $t) use ($p, $x) { $s = $p->prepare("SELECT attribute_id FROM {$x}eav_attribute WHERE attribute_code=? AND entity_type_id=?"); $s->execute([$kod, $t]); return (int)$s->fetchColumn(); };
$tP = $typ('catalog_product'); $tC = $typ('catalog_category');
$aGal = $attr('media_gallery', $tP); $aNameP = $attr('name', $tP); $aNameC = $attr('name', $tC);
$kol = $p->query("SHOW COLUMNS FROM {$x}catalog_product_entity_media_gallery_value LIKE 'row_id'")->fetch() ? 'row_id' : 'entity_id';
$rel = $kol === 'row_id' ? 'row_id' : 'entity_id'; // kolumna laczaca z catalog_product_entity

if ($a1 === 'cofnij') {
    $k = glob("$priv/kolczyki-zdjecia-dodane-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $ids = json_decode(file_get_contents($f), true); $n = 0;
    foreach (array_chunk($ids, 500) as $ch) { $n += $p->exec("DELETE FROM {$x}catalog_product_entity_media_gallery WHERE value_id IN (" . implode(',', array_map('intval', $ch)) . ")"); }
    rename($f, $f . '.cofniete'); exit("Usunieto wpisow galerii: $n (z $f). Pliki zdjec zostaja w pub/media.\n");
}

if ($a1 === '') {
    $s = $p->prepare("SELECT c.entity_id, c.path, v.value AS nazwa, (SELECT COUNT(*) FROM {$x}catalog_category_product cp WHERE cp.category_id=c.entity_id) AS ile
        FROM {$x}catalog_category_entity c JOIN {$x}catalog_category_entity_varchar v ON v.entity_id=c.entity_id AND v.attribute_id=? AND v.store_id=0
        WHERE v.value LIKE '%kolczyk%' ORDER BY c.path");
    $s->execute([$aNameC]);
    echo "Kategorie z 'kolczyk' w nazwie (ID | produktow bezposrednio | nazwa | sciezka):\n";
    foreach ($s as $r) echo str_pad($r['entity_id'], 6) . "| " . str_pad($r['ile'], 5) . "| {$r['nazwa']} | {$r['path']}\n";
    exit("\nWybierz ID i uruchom: php ../private_html/kolczyki-zdjecia.php ID1,ID2\n");
}

// pliki zrodlowe
foreach (array_merge($ZDJ, $ZDJ_BIALE) as $z) if (!is_file("$src/{$z['plik']}")) exit("BRAK pliku $src/{$z['plik']} - najpierw pobierz zdjecia\n");
$kat = $a1 === 'wszystkie' ? [] : array_filter(array_map('intval', explode(',', $a1)));
$wszystkie = [];
foreach ($kat as $k) {
    $s = $p->prepare("SELECT entity_id FROM {$x}catalog_category_entity WHERE entity_id=? OR path LIKE ?"); $s->execute([$k, "%/$k/%"]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) $wszystkie[$id] = 1;
}
$in = implode(',', array_keys($wszystkie)) ?: '0';
echo $a1 === 'wszystkie' ? "Zakres: WSZYSTKIE produkty sklepu\n" : "Kategorie (z podkategoriami): $in\n";
$prod = $a1 === 'wszystkie'
    ? $p->query("SELECT e.entity_id, e.$rel AS rid, e.sku FROM {$x}catalog_product_entity e ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC)
    : $p->query("SELECT DISTINCT e.entity_id, e.$rel AS rid, e.sku FROM {$x}catalog_category_product cp JOIN {$x}catalog_product_entity e ON e.entity_id=cp.product_id WHERE cp.category_id IN ($in) ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$sN = $p->prepare("SELECT value FROM {$x}catalog_product_entity_varchar WHERE $rel=? AND attribute_id=? AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1");
$sJest = $p->prepare("SELECT COUNT(*) FROM {$x}catalog_product_entity_media_gallery g JOIN {$x}catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id WHERE t.$kol=? AND g.value=?");
$sMax = $p->prepare("SELECT COALESCE(MAX(v.position),0) AS mx, COUNT(DISTINCT v.value_id) AS ile FROM {$x}catalog_product_entity_media_gallery_value v JOIN {$x}catalog_product_entity_media_gallery g ON g.value_id=v.value_id WHERE v.$kol=? AND g.media_type='image' AND g.value NOT IN ('/d/e/dedykacje-do-grawerowania-zlota-tabliczka.jpg','/z/l/zlota-tabliczka-z-grawerem-dedykacji.jpg','/c/z/czerwone-pudelko-prezentowe-z-grawerem.jpg','/d/e/dedykacje-do-grawerowania-biale-zloto-tabliczka.jpg')");
// kolor zlota: atrybut kolor_zlota (select lub multiselect) -> etykiety opcji
$sAK = $p->prepare("SELECT attribute_id, backend_type FROM {$x}eav_attribute WHERE attribute_code='kolor_zlota' AND entity_type_id=?"); $sAK->execute([$tP]); $ak = $sAK->fetch(PDO::FETCH_ASSOC);
$opcje = [];
if ($ak) { foreach ($p->query("SELECT o.option_id, v.value FROM {$x}eav_attribute_option o JOIN {$x}eav_attribute_option_value v ON v.option_id=o.option_id AND v.store_id=0 WHERE o.attribute_id=" . (int)$ak['attribute_id']) as $o) $opcje[$o['option_id']] = $o['value']; }
$sKol = $ak ? $p->prepare("SELECT value FROM {$x}catalog_product_entity_" . ($ak['backend_type'] === 'varchar' ? 'varchar' : 'int') . " WHERE $rel=? AND attribute_id=? AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1") : null;
$kolor = function ($rid) use ($sKol, $ak, $opcje) {
    if (!$sKol) return ''; $sKol->execute([$rid, $ak['attribute_id']]); $v = (string)$sKol->fetchColumn(); if ($v === '') return '';
    return implode(' + ', array_map(function ($id) use ($opcje) { return $opcje[trim($id)] ?? ('opcja ' . trim($id)); }, explode(',', $v)));
};
$aOpis = $attr('description', $tP); $aKrotki = $attr('short_description', $tP);
$sOp = $p->prepare("SELECT GROUP_CONCAT(value SEPARATOR ' ') FROM {$x}catalog_product_entity_text WHERE $rel=? AND attribute_id IN (?,?) AND store_id IN (0,1)");
$opisBiale = function ($rid) use ($sOp, $aOpis, $aKrotki) {
    $sOp->execute([$rid, $aOpis, $aKrotki]); $o = html_entity_decode(strip_tags((string)$sOp->fetchColumn()), ENT_QUOTES, 'UTF-8');
    if (!preg_match('~.{0,60}bia[łl]\w*\s+z[łl]o\w*.{0,40}~isu', $o, $m)) return '';
    if (preg_match('~(żółt|zolt)\w*\s+z[łl]o~iu', $o)) return '';   // opis wspomina oba kolory - zostaje zolte
    return trim(preg_replace('~\s+~', ' ', $m[0]));
};
$czyBiale = function ($kol, $nazwa) {
    $inne = '~(żółt|zolt|różow|rozow|czerwon|dwukolor|dwu-kolor|trójkolor|trzykolor|tricolor|bicolor)~iu';
    if ($kol !== '') return (bool)preg_match('~bia[łl]~iu', $kol) && !preg_match($inne, $kol);
    return (bool)preg_match('~bia[łl]\w*\s+z[łl]o~iu', $nazwa) && !preg_match($inne, $nazwa);
};
$sciezka = function ($plik) { return '/' . $plik[0] . '/' . $plik[1] . '/' . $plik; };
$zapis = $a2 === 'tak';
if ($zapis) {
    foreach (array_merge($ZDJ, $ZDJ_BIALE) as $z) { $cel = $media . $sciezka($z['plik']); if (!is_dir(dirname($cel))) mkdir(dirname($cel), 0775, true); if (!is_file($cel)) copy("$src/{$z['plik']}", $cel); }
    $insG = $p->prepare("INSERT INTO {$x}catalog_product_entity_media_gallery (attribute_id, value, media_type, disabled) VALUES (?,?, 'image', 0)");
    $insV = $p->prepare("INSERT INTO {$x}catalog_product_entity_media_gallery_value (value_id, store_id, $kol, label, position, disabled) VALUES (?,0,?,?,?,0)");
    $insT = $p->prepare("INSERT INTO {$x}catalog_product_entity_media_gallery_value_to_entity (value_id, $kol) VALUES (?,?)");
}
$dodane = []; $ile = 0; $pom = 0; $bez = 0; $bezPokaz = 0; $nZ = 0; $nB = 0; $nBnazwa = 0; $nOpis = 0; $nOpisPok = 0; $nBopis = 0; $nSreb = 0; $nZeg = 0; $przSreb = []; $przZ = []; $pokZ = 0; $pokB = 0; $rozklad = [];
foreach ($prod as $r) {
    $sN->execute([$r['rid'], $aNameP]); $nazwa = trim(preg_replace('~\s+~', ' ', (string)$sN->fetchColumn())); if ($nazwa === '') $nazwa = 'Złote kolczyki ' . $r['sku'];
    if (preg_match('~zegar~iu', $nazwa)) { $nZeg++; continue; } // zegarki pomijamy (maja wlasne pudelko)
    $sMax->execute([$r['rid']]); $mm = $sMax->fetch(PDO::FETCH_ASSOC); $maZdjec = (int)$mm['ile'];
    if ($maZdjec === 0) { $bez++; if ($bezPokaz++ < 5) echo "  POMIJAM {$r['sku']} - produkt nie ma wlasnych zdjec\n"; continue; }
    $pos = max((int)$mm['mx'], $maZdjec); // za wszystkimi istniejacymi, takze gdy maja pozycje 0/puste
    $kl = $kolor($r['rid']); $biale = $czyBiale($kl, $nazwa);
    $srebro = !$biale && (bool)preg_match('~srebr~iu', $nazwa) && !preg_match('~z[łl]ot~iu', $nazwa);
    if ($srebro) { $biale = true; $nSreb++; if (count($przSreb) < 6) $przSreb[] = $nazwa; }
    if (!$biale && $kl === '') { $fr = $opisBiale($r['rid']); if ($fr !== '') { $nOpis++; if ($nOpisPok++ < 25) echo "  OPIS-BIALE {$r['sku']} | $nazwa | ...$fr...\n"; if ($zOpisu) { $biale = true; $nBopis++; } } } $rozklad[$kl === '' ? '(brak - decyduje nazwa)' : $kl] = ($rozklad[$kl === '' ? '(brak - decyduje nazwa)' : $kl] ?? 0) + 1;
    if ($biale) { $nB++; if ($kl === '' && !$srebro) $nBnazwa++; } else { $nZ++; if (mt_rand(1, 100) <= 3 && count($przZ) < 12) $przZ[] = $nazwa; }
    $zestaw = $biale ? $ZDJ_BIALE : $ZDJ; $pokaz = $biale ? $pokB : $pokZ;
    $nowe = 0;
    foreach ($zestaw as $z) {
        $plik = $sciezka($z['plik']);
        $sJest->execute([$r['rid'], $plik]); if ($sJest->fetchColumn()) { continue; }
        $alt = mb_substr(sprintf($z['alt'], $nazwa), 0, 250); $pos++; $nowe++;
        if ($pokaz < 3) { echo "  " . ($biale ? 'BIALE' : 'ZOLTE') . " {$r['sku']} [kolor: " . ($kl ?: '-') . "] (ma $maZdjec zdj.) | poz. $pos | $plik | ALT: $alt\n"; }
        if ($zapis) {
            $p->beginTransaction();
            $insG->execute([$aGal, $plik]); $vid = (int)$p->lastInsertId();
            $insV->execute([$vid, $r['rid'], $alt, $pos]); $insT->execute([$vid, $r['rid']]);
            $p->commit(); $dodane[] = $vid;
        }
    }
    if ($nowe) { $ile++; if ($biale) $pokB++; else $pokZ++; } else { $pom++; }
}
if ($zapis && $dodane) { $f = "$priv/kolczyki-zdjecia-dodane-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($dodane)); echo "\nZapisano. Lista dodanych wpisow: $f\n"; }
arsort($rozklad); echo "\nKolor zlota (atrybut) -> liczba produktow:\n"; foreach ($rozklad as $k => $n) echo "  $k: $n\n";
echo "\nZolte i inne (3 zdjecia): $nZ | Biale (1 zdjecie): $nB" . (($nBnazwa - $nBopis) ? " (w tym " . ($nBnazwa - $nBopis) . " rozpoznanych po nazwie)" : '') . ($nBopis ? " (w tym $nBopis rozpoznanych po opisie)" : '') . "\n";
echo "W tym srebro (1 zdjecie, jak biale): $nSreb" . ($przSreb ? "  np. " . implode(' | ', $przSreb) : '') . "\n";
echo "Losowe przyklady ZOLTE (3 zdjecia): " . implode(' | ', $przZ) . "\n";
echo "Zolte wg nazwy, ale opis mowi o bialym zlocie: $nOpis" . ($zOpisu ? " (z opcja 'opisy' licza sie jako BIALE)" : " (licza sie jako ZOLTE; aby liczyc je jako BIALE dopisz: opisy)") . "\n";
echo "Pominiete zegarki: $nZeg\n";
echo "Produktow w kategoriach: " . count($prod) . " | do uzupelnienia: $ile | juz maja te zdjecia: $pom | pominiete (bez wlasnych zdjec): $bez" . ($zapis ? '' : "\nPodglad - nic nie zmieniono. Zapis: dopisz tak") . "\n";
