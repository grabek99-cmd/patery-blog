<?php
// merchant-feed.php - patery: plik produktow dla Google Merchant Center, tworzony z aktualnych danych sklepu.
// Format jak dotychczasowe pliki CSV (TAB, te same kolumny, id = ID produktu w Magento), plus sale_price.
// Wlaczone i widoczne produkty sklepu PL; availability ze stanu; cena regularna i cena po promocji (indeks cen).
// google_product_category, brand i EAN - z dotychczasowych plikow CSV w pub/ (dla nowych produktow: wg kategorii).
//   php ../private_html/merchant-feed.php          -> podglad: statystyki + 3 przyklady (NIC NIE ZAPISUJE)
//   php ../private_html/merchant-feed.php tak      -> zapisuje pub/merchant-patery.txt (adres: https://www.patery.com.pl/pub/merchant-patery.txt)
$BAZA = 'https://www.patery.com.pl/'; $STORE = 1; $WEB = 1; $PLIK = 'pub/merchant-patery.txt'; $MIN = 1000;
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1)); $zapis = in_array('tak', $args, true);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k, $t = 4) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=$t")->fetchColumn();
$A = []; foreach (['name', 'status', 'visibility', 'description', 'short_description', 'image', 'price', 'url_key'] as $k) $A[$k] = $a($k);
$NC = $a('name', 3); $AC = $a('is_active', 3);
// 1) dane z dotychczasowych plikow CSV
$stare = []; $gpcKat = [];
foreach (glob('pub/*.csv') as $f) {
    $h = fopen($f, 'r'); $pl = fgets($h); rewind($h); $sep = substr_count($pl, "\t") > substr_count($pl, ',') ? "\t" : ',';
    $nag = array_map(fn($x) => strtolower(trim($x, "\xEF\xBB\xBF \"")), (array)fgetcsv($h, 0, $sep)); $ix = array_flip($nag);
    if (!isset($ix['id'])) { fclose($h); continue; }
    $t = filemtime($f);
    while (($r = fgetcsv($h, 0, $sep)) !== false) {
        $id = (int)($r[$ix['id']] ?? 0); if (!$id) continue;
        if (isset($stare[$id]) && $stare[$id]['t'] > $t) continue;
        $stare[$id] = ['t' => $t, 'gpc' => trim($r[$ix['google_product_category']] ?? ''), 'brand' => trim($r[$ix['brand']] ?? ''), 'ean' => trim($r[$ix['ean']] ?? ''), 'pt' => trim($r[$ix['product_type']] ?? '')];
    }
    fclose($h);
}
// 2) kategorie
$kn = []; foreach ($p->query("SELECT c.entity_id, c.path, c.level, v.value FROM catalog_category_entity c JOIN catalog_category_entity_varchar v ON v.entity_id=c.entity_id AND v.attribute_id=$NC AND v.store_id=0") as $r) $kn[$r['entity_id']] = $r;
$akt = []; foreach ($p->query("SELECT entity_id, value FROM catalog_category_entity_int WHERE attribute_id=$AC AND store_id=0") as $r) $akt[$r[0]] = (int)$r[1];
$sciezka = fn($k) => '> ' . implode(' > ', array_map(fn($i) => $kn[$i]['value'] ?? '', array_slice(explode('/', $kn[$k]['path']), 1)));
// najczestsza google_product_category w kazdej kategorii (z dotychczasowych plikow)
$kp = []; foreach ($p->query("SELECT product_id, category_id FROM catalog_category_product") as $r) $kp[$r[0]][] = (int)$r[1];
foreach ($stare as $id => $s) if ($s['gpc'] !== '') foreach ($kp[$id] ?? [] as $k) $gpcKat[$k][$s['gpc']] = ($gpcKat[$k][$s['gpc']] ?? 0) + 1;
// 3) produkty
$w = fn($kod, $typ, $st = true) => "(SELECT value FROM catalog_product_entity_$typ WHERE entity_id=e.entity_id AND attribute_id={$A[$kod]} AND store_id IN (0,$STORE) ORDER BY store_id DESC LIMIT 1)";
$sql = "SELECT e.entity_id, e.sku, e.created_at, " . $w('name', 'varchar') . " nazwa, " . $w('description', 'text') . " opis, " . $w('short_description', 'text') . " krotki, " . $w('image', 'varchar') . " img,
  (SELECT value FROM catalog_product_entity_decimal WHERE entity_id=e.entity_id AND attribute_id={$A['price']} AND store_id=0) cena,
  (SELECT MIN(final_price) FROM catalog_product_index_price WHERE entity_id=e.entity_id AND website_id=$WEB AND customer_group_id=0) koncowa,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan,
  (SELECT IF(use_config_backorders=0 AND backorders>0,1,0) FROM cataloginventory_stock_item si WHERE si.product_id=e.entity_id LIMIT 1) zamow,
  (SELECT request_path FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.store_id=$STORE AND u.redirect_type=0 AND u.metadata IS NULL LIMIT 1) url
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id={$A['status']} AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id={$A['visibility']} AND v.store_id=0 AND v.value>1
  WHERE e.type_id IN ('simple','virtual','configurable') ORDER BY e.entity_id";
$gal = []; foreach ($p->query("SELECT t.entity_id, g.value FROM catalog_product_entity_media_gallery_value_to_entity t JOIN catalog_product_entity_media_gallery g ON g.value_id=t.value_id
   JOIN catalog_product_entity_media_gallery_value v ON v.value_id=g.value_id AND v.entity_id=t.entity_id AND v.store_id=0 WHERE COALESCE(v.disabled,0)=0 ORDER BY t.entity_id, v.position") as $r) $gal[$r[0]][] = $r[1];
$czysty = fn($h) => trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(preg_replace('~<(br|/p|/li|/h\d)[^>]*>~i', ' ', (string)$h)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$kol = ['id', 'title', 'description', 'link', 'image_link', 'additional_image_link', 'availability', 'availability_date', 'price', 'sale_price', 'google_product_category', 'product_type', 'brand', 'EAN', 'MPN', 'identifier_exists', 'condition'];
$wiersze = []; $stat = ['razem' => 0, 'na_stanie' => 0, 'promocja' => 0, 'bez_url' => 0, 'bez_zdjecia' => 0, 'bez_ceny' => 0, 'gpc_z_kategorii' => 0, 'gpc_brak' => 0, 'nowe' => 0, 'bez_marki' => 0, 'na_zamowienie' => 0];
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    $id = (int)$r['entity_id'];
    if (!$r['url']) { $stat['bez_url']++; continue; }
    if (!$r['img'] || $r['img'] === 'no_selection') { $stat['bez_zdjecia']++; continue; }
    $cena = (float)$r['cena']; $kon = $r['koncowa'] !== null ? (float)$r['koncowa'] : $cena;
    if ($cena <= 0) { $stat['bez_ceny']++; continue; }
    $s = $stare[$id] ?? null; if (!$s) $stat['nowe']++;
    $kats = array_values(array_filter($kp[$id] ?? [], fn($k) => ($akt[$k] ?? 1) === 1 && isset($kn[$k]) && (int)$kn[$k]['level'] >= 2));
    usort($kats, fn($x, $y) => (int)$kn[$y]['level'] <=> (int)$kn[$x]['level']);
    $gpc = $s['gpc'] ?? '';
    if ($gpc === '') { foreach ($kats as $k) if (!empty($gpcKat[$k])) { arsort($gpcKat[$k]); $gpc = array_key_first($gpcKat[$k]); $stat['gpc_z_kategorii']++; break; } }
    if ($gpc === '') $stat['gpc_brak']++;
    $nazwa = trim(preg_replace('~\s+~u', ' ', (string)$r['nazwa']));
    $opis = $czysty($r['opis']) ?: $czysty($r['krotki']) ?: $nazwa;
    $imgs = $gal[$id] ?? []; $glowne = $r['img']; $dod = array_values(array_unique(array_filter($imgs, fn($x) => $x !== $glowne)));
    $marka = $s['brand'] ?? '';
    $MARKI_SKU = ['6032-PDN' => 'Zaramella Argenti Włochy', '6191-PFL' => 'Zaramella Argenti Włochy', '6343-TRA' => 'Zaramella Argenti Włochy', '6343-PA' => 'Zaramella Argenti Włochy', '6342/OW' => 'Zaramella Argenti Włochy', '8001-1TR' => 'Zaramella Argenti Włochy', '00720-7CO' => 'Zaramella Argenti Włochy'];
    if ($marka === '' && isset($MARKI_SKU[$r['sku']])) $marka = $MARKI_SKU[$r['sku']];
    if ($marka === '') { if (preg_match('~zaramella~iu', $nazwa . ' ' . $opis)) $marka = 'Zaramella Argenti Włochy'; elseif (preg_match('~leader argenti~iu', $nazwa . ' ' . $opis)) $marka = 'Leader Argenti Włochy'; elseif (preg_match('~hefra~iu', $nazwa)) $marka = 'Hefra'; }
    $ean = $s['ean'] ?? ''; $ident = ($marka === '' && $ean === '') ? 'FALSE' : 'TRUE'; if ($marka === '') $stat['bez_marki']++;
    $naStanie = (float)$r['stan'] > 0; $stat['razem']++; if ($naStanie) $stat['na_stanie']++;
    $zam = !$naStanie && (int)$r['zamow'] === 1; if ($zam) $stat['na_zamowienie']++;
    if ($zam) { $stat['razem']--; continue; } // produkty na zamowienie (stan 0 + zamowienia oczekujace) NIE ida do Google
    $dost = $naStanie ? 'in stock' : 'out of stock'; $dData = '';
    $promo = $kon > 0 && $kon < $cena - 0.009; if ($promo) $stat['promocja']++;
    $wiersze[] = [$id, mb_substr($nazwa, 0, 150), mb_substr($opis, 0, 4900), $BAZA . $r['url'], $BAZA . 'pub/media/catalog/product' . $glowne,
        implode(',', array_map(fn($x) => $BAZA . 'pub/media/catalog/product' . $x, array_slice($dod, 0, 10))),
        $dost, $dData, number_format($cena, 2, '.', '') . ' PLN', $promo ? number_format($kon, 2, '.', '') . ' PLN' : '',
        $gpc, $kats ? $sciezka($kats[0]) : ($s['pt'] ?? ''), $marka, $ean, $r['sku'], $ident, 'new'];
}
echo "Produktow w pliku: {$stat['razem']} | na stanie: {$stat['na_stanie']} | z cena promocyjna: {$stat['promocja']} | nowych (nie bylo w starych CSV): {$stat['nowe']} | bez marki: {$stat['bez_marki']} | pominiete na zamowienie: {$stat['na_zamowienie']}\n";
echo "Pominiete: bez adresu {$stat['bez_url']}, bez zdjecia {$stat['bez_zdjecia']}, bez ceny {$stat['bez_ceny']} | kategoria Google: z kategorii sklepu {$stat['gpc_z_kategorii']}, brak {$stat['gpc_brak']}\n";
echo "Produktow w starych plikach CSV: " . count($stare) . " | z nich teraz w pliku: " . count(array_intersect(array_keys($stare), array_column($wiersze, 0))) . "\n";
if (!$zapis) { echo "\nPrzyklady:\n"; $tr = fn($t) => preg_replace('~[^\x20-\x7E]~', '', strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']));
  foreach (array_slice($wiersze, 0, 3) as $r) { foreach ($kol as $i => $k) echo "   $k: " . $tr(mb_substr((string)$r[$i], 0, 90)) . "\n"; echo "\n"; } }
if (!$zapis) exit("Podglad - nic nie zapisano. Zapis: dopisz tak\n");
if (count($wiersze) < $MIN) exit("ZA MALO produktow (" . count($wiersze) . " < $MIN) - plik NIE zostal nadpisany\n");
$tmp = "$PLIK.tmp"; $h = fopen($tmp, 'w'); fwrite($h, implode("\t", $kol) . "\n");
foreach ($wiersze as $r) fwrite($h, implode("\t", array_map(fn($x) => str_replace(["\t", "\r", "\n"], ' ', (string)$x), $r)) . "\n");
fclose($h); rename($tmp, $PLIK);
echo date('Y-m-d H:i') . " ZAPISANO $PLIK: " . count($wiersze) . " produktow -> {$BAZA}$PLIK\n";
