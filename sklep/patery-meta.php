<?php
// patery-meta.php - automatyczne poprawki SEO w patery (wlaczone, widoczne produkty na stanie; widoki 0 i 1 = PL, EN nie ruszane):
//  T1: meta title = nazwa produktu -> "nazwa | Patery.com.pl" (jesli zmiesci sie w 65 znakach)
//  T2: meta title > 70 znakow -> usuwa "Patery.com.pl", nazwe sklepu, porzadkuje "(6 szt)." / "Srebro 0.925"; gdy nadal za dlugi, usuwa marke z konca
//  D:  meta description > 160 -> usuwa telefon, "Sklep Renata Poznan", "| Patery.com.pl |" itp., skraca do pelnych zdan
//  A:  zdjecie glowne bez ALT -> ALT = nazwa produktu (tylko widok PL)
//   php ../private_html/patery-meta.php          -> podglad
//   php ../private_html/patery-meta.php tak      -> zapis
//   php ../private_html/patery-meta.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$MT = $id('meta_title'); $MD = $id('meta_description'); $NM = $id('name'); $IMG = $id('image'); $dir = dirname(__FILE__);
$KON = ' | Patery.com.pl'; $MAXT = 65; $MAXT2 = 70; $MAXD = 160; // dlugie nazwy srebra: limit 70 (Google pokazuje ok. 60-70 znakow)

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/patery-meta-*.json"); sort($pl); if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) {
        if ($r['typ'] === 'A') { if (!empty($r['nowy_rec'])) $p->prepare("DELETE FROM catalog_product_entity_media_gallery_value WHERE record_id=?")->execute([$r['nowy_rec']]); elseif ($r['rec']) $p->prepare("UPDATE catalog_product_entity_media_gallery_value SET label=? WHERE record_id=?")->execute([$r['stara'], $r['rec']]); }
        else $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$r['stara'], $r['id'], $r['attr'], $r['store']]);
        $n++;
    }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n wartosci z " . basename($f) . "\n");
}

$baza = "FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id=" . $id('visibility') . " AND v.store_id=0 AND v.value>1
  WHERE EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)";
$nazwy = []; foreach ($p->query("SELECT e.entity_id, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1) n $baza") as $r) $nazwy[$r[0]] = trim(preg_replace('~\s+~u', ' ', (string)$r[1]));
$ids = implode(',', array_keys($nazwy) ?: [0]);
$zm = [];
$porzadek = fn($t) => trim(preg_replace(['~\s{2,}~u', '~\s+([.,])~u'], [' ', '$1'], $t), " ,.-–|");

// T1 i T2
foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$MT AND store_id IN (0,1) AND entity_id IN ($ids)", PDO::FETCH_ASSOC) as $r) {
    $nz = $nazwy[$r['entity_id']]; $t = trim(preg_replace('~\s+~u', ' ', (string)$r['value'])); $n = null; $typ = '';
    if ($nz !== '' && mb_strtolower($t) === mb_strtolower($nz)) {
        $typ = 'T1'; $n = $porzadek($nz); if (mb_strlen($n . $KON) <= $MAXT) $n .= $KON; else $n = null;
    } elseif (mb_strlen($t) > $MAXT2) {
        $typ = 'T2';
        $n = preg_replace(['~[,|–-]?\s*(Sklep\s+)?Patery\.com\.pl~iu', '~[,|–-]?\s*Sklep\s+(Jubilerski\s+)?(Renata\s+)?Pozna[nń]~iu', '~\((\d+)\s*szt\)\.?~u', '~Srebro\s+0[.,]925~u', '~\.\s*(Wzór)~u', '~\b(\w+) \1\b~iu'], ['', '', '$1 szt.', 'srebro 925', ', wzór', '$1'], $t);
        $n = $porzadek($n);
        $kroki = [fn($n) => preg_replace('~[,|–-]?\s*(Zaramella\s+Argenti|Hefra|Danese|Leader\s+Argenti|Flok)(\s*[–-]\s*[A-Z0-9-]+)?\s*$~u', '', $n),
            fn($n) => preg_replace('~^Hefra\s+~u', '', $n),
            fn($n) => preg_match('~srebrn|posrebrz~iu', preg_replace('~,?\s*srebro 925~u', '', $n)) ? preg_replace('~[,.]?\s*srebro 925~u', '', $n) : $n,
            fn($n) => preg_replace('~\s*\.\s*Wyroby srebrne włoskie~u', '', $n)];
        foreach ($kroki as $k) { if (mb_strlen($n) <= $MAXT2) break; $n = $porzadek($k($n)); }
        if (mb_strlen($n) > $MAXT2) { $zm[] = ['typ' => 'T2!', 'id' => (int)$r['entity_id'], 'stara' => $t]; continue; }
        if (mb_strlen($n . $KON) <= $MAXT) $n .= $KON;
    }
    if ($n !== null && $n !== $r['value']) $zm[] = ['typ' => $typ, 'id' => (int)$r['entity_id'], 'attr' => $MT, 'store' => (int)$r['store_id'], 'stara' => $r['value'], 'nowa' => $n];
}
// D
$smieci = ['~\s*\|?\s*Tel\.?\s*:?\s*505\s*138\s*090\.?~iu', '~\s*(Sklep|FH)\s+(FH\s+)?(Jubilerski\s+)?(Renata\s+)?Pozna[nń](\s+Renata)?\.?~iu', '~\s*Sklep\s+Renata\s+Pozna[nń]\.?~iu', '~\s*Sklep\s+Patery\.com\.pl\.?~iu',
    '~\s*\|\s*(Hefra\s*\|\s*)?Patery\.com\.pl\s*\|?~iu', '~\s*\|\s*Pozna[nń]~iu', '~\s*FH\s+Renata\s+Pozna[nń]\.?~iu'];
foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$MD AND store_id IN (0,1) AND entity_id IN ($ids) AND CHAR_LENGTH(value)>$MAXD", PDO::FETCH_ASSOC) as $r) {
    $t = trim(preg_replace('~\s+~u', ' ', preg_replace($smieci, '', $r['value'])), ' |');
    if (mb_strlen($t) > $MAXD) {
        $n = ''; foreach (preg_split('~(?<=[.!?])\s+~u', $t) as $z) { if (mb_strlen(trim("$n $z")) > $MAXD) break; $n = trim("$n $z"); }
        if (mb_strlen($n) < 70) { $n = mb_substr($t, 0, $MAXD - 2); $n = preg_replace('~[\s,;:–-]+\S*$~u', '', $n) . '…'; }
        $t = $n;
    }
    $t = preg_replace('~(?<=[.!?])\s+\S{1,15}$~u', '', rtrim($t, ' ,;:|'));
    $t = mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
    if ($t !== $r['value']) $zm[] = ['typ' => 'D', 'id' => (int)$r['entity_id'], 'attr' => $MD, 'store' => (int)$r['store_id'], 'stara' => $r['value'], 'nowa' => $t];
}
// A - ALT tylko dla PL (widok 1), zeby angielska wersja dalej brala angielska nazwe; pomija zdjecia, ktore maja ALT w widoku 0 lub 1
foreach ($p->query("SELECT e.entity_id, g.value_id, g0.position, g0.disabled, g1.record_id rec1 FROM catalog_product_entity e
    JOIN catalog_product_entity_varchar im ON im.entity_id=e.entity_id AND im.attribute_id=$IMG AND im.store_id=0
    JOIN catalog_product_entity_media_gallery g ON g.value=im.value
    JOIN catalog_product_entity_media_gallery_value g0 ON g0.value_id=g.value_id AND g0.entity_id=e.entity_id AND g0.store_id=0
    LEFT JOIN catalog_product_entity_media_gallery_value g1 ON g1.value_id=g.value_id AND g1.entity_id=e.entity_id AND g1.store_id=1
    WHERE e.entity_id IN ($ids) AND COALESCE(g0.label,'')='' AND COALESCE(g1.label,'')=''", PDO::FETCH_ASSOC) as $r)
    $zm[] = ['typ' => 'A', 'id' => (int)$r['entity_id'], 'vid' => (int)$r['value_id'], 'rec' => $r['rec1'] ? (int)$r['rec1'] : null, 'poz' => $r['position'], 'dis' => (int)$r['disabled'], 'stara' => null, 'nowa' => $nazwy[$r['entity_id']]];

$ile = array_count_values(array_column($zm, 'typ'));
echo "Tytul = nazwa, dodane \"$KON\": " . ($ile['T1'] ?? 0) . "\nTytuly za dlugie, skrocone: " . ($ile['T2'] ?? 0) . " | nie da sie automatycznie: " . ($ile['T2!'] ?? 0)
   . "\nMeta opisy skrocone: " . ($ile['D'] ?? 0) . "\nALT zdjecia glownego uzupelniony: " . ($ile['A'] ?? 0) . "\n";
foreach (['T1' => 4, 'T2' => 20, 'D' => 12, 'A' => 9] as $t => $m) {
    $l = array_slice(array_values(array_filter($zm, fn($z) => $z['typ'] === $t)), 0, $m); if (!$l) continue;
    echo "\n-- $t:\n"; foreach ($l as $z) echo "   " . ($z['stara'] ?? '(brak)') . "\n      -> {$z['nowa']}  (" . mb_strlen($z['nowa']) . ")\n";
}
$reczne = array_filter($zm, fn($z) => $z['typ'] === 'T2!');
if ($reczne) { echo "\n-- do recznej poprawy (tytul nadal > $MAXT2):\n"; foreach ($reczne as $z) echo "   {$z['stara']}\n"; }
$zm = array_values(array_filter($zm, fn($z) => $z['typ'] !== 'T2!'));
if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
$p->beginTransaction();
foreach ($zm as &$z) {
    if ($z['typ'] === 'A') {
        if ($z['rec']) $p->prepare("UPDATE catalog_product_entity_media_gallery_value SET label=? WHERE record_id=?")->execute([$z['nowa'], $z['rec']]);
        else { $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value (value_id, store_id, entity_id, label, position, disabled) VALUES (?,1,?,?,?,?)")->execute([$z['vid'], $z['id'], $z['nowa'], $z['poz'], $z['dis']]); $z['nowy_rec'] = (int)$p->lastInsertId(); }
    } else $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$z['nowa'], $z['id'], $z['attr'], $z['store']]);
}
unset($z);
$p->commit();
$f = "$dir/patery-meta-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zm, JSON_UNESCAPED_UNICODE));
echo "\nZAPISANO: " . count($zm) . " zmian. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu.\n";
