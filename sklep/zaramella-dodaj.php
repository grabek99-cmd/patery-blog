<?php
// zaramella-dodaj.php - patery: dodaje nowe produkty Zaramella (srebro 925/800) z pliku zaramella-nowe.json.
// Nazwa PL, opis, krotki opis, meta title/description, URL, zdjecia z ALT, cena (EUR x 4.48, marza 30% od ceny, VAT 23%),
// waga, dostepnosc "na zamowienie" (stan 0 + zamowienia oczekujace), kategorie jak podobne produkty Zaramelli w sklepie, wersja EN (store 4).
//   php -d memory_limit=2G ../private_html/zaramella-dodaj.php                 -> podglad (NIC NIE ZMIENIA)
//   php -d memory_limit=2G ../private_html/zaramella-dodaj.php tak             -> dodaje 20 kolejnych produktow (proba)
//   php -d memory_limit=2G ../private_html/zaramella-dodaj.php tak ile=200     -> dodaje 200 kolejnych
//   php -d memory_limit=2G ../private_html/zaramella-dodaj.php cofnij          -> usuwa produkty dodane w OSTATNIM uruchomieniu
// Produkty juz istniejace (ten sam SKU) sa pomijane - mozna uruchamiac wielokrotnie, az wszystko zostanie dodane.
$URL_DANE = 'https://raw.githubusercontent.com/grabek99-cmd/patery-blog/a390071/sklep/zaramella-nowe.json';
$JUDAICA = 166; $STORE_EN = 4;
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true); $ile = 20;
foreach ($args as $x) if (strpos($x, 'ile=') === 0) $ile = max(1, (int)substr($x, 4));
$kat = __DIR__;
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

function om() { static $om; if (!$om) { require getcwd() . '/app/bootstrap.php'; $om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
    $om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml'); $om->get(\Magento\Store\Model\StoreManagerInterface::class)->setCurrentStore(0); } return $om; }

if ($cofnij) {
    $pl = glob("$kat/zaramella-dodaj-*.json"); rsort($pl); if (!$pl) exit("Brak zapisu - nic do cofniecia\n");
    $ids = json_decode(file_get_contents($pl[0]), true); $om = om();
    $om->get(\Magento\Framework\Registry::class)->register('isSecureArea', true);
    $repo = $om->get(\Magento\Catalog\Api\ProductRepositoryInterface::class); $n = 0;
    foreach ($ids as $id) { try { $repo->deleteById($repo->getById((int)$id)->getSku()); $n++; } catch (\Throwable $e) { echo "  $id: " . $e->getMessage() . "\n"; } }
    rename($pl[0], $pl[0] . '.cofniete'); exit("Usunieto $n produktow (z pliku " . basename($pl[0]) . ")\n");
}

$lok = "$kat/zaramella-nowe-" . substr(md5($URL_DANE), 0, 8) . ".json";
if (!is_file($lok) || filesize($lok) < 1000) { $d = @file_get_contents($URL_DANE); if (!$d) exit("Nie moge pobrac danych z GitHub\n"); file_put_contents($lok, $d); }
$dane = json_decode(file_get_contents($lok), true); $prod = $dane['produkty'];
$ist = array_flip($p->query("SELECT TRIM(sku) FROM catalog_product_entity")->fetchAll(PDO::FETCH_COLUMN));
$uk = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='url_key' AND entity_type_id=4")->fetchColumn();
$zajete = array_flip($p->query("SELECT value FROM catalog_product_entity_varchar WHERE attribute_id=$uk")->fetchAll(PDO::FETCH_COLUMN));
$do = array_values(array_filter($prod, fn($x) => !isset($ist[$x['sku']])));
echo "W pliku: " . count($prod) . " | juz w sklepie: " . (count($prod) - count($do)) . " | do dodania: " . count($do) . "\n";

// --- kategorie z podobnych produktow ---
$katNazwa = []; $na = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=3")->fetchColumn();
foreach ($p->query("SELECT entity_id, value FROM catalog_category_entity_varchar WHERE attribute_id=$na AND store_id=0") as $r) $katNazwa[$r[0]] = $r[1];
$aktywne = []; $ia = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='is_active' AND entity_type_id=3")->fetchColumn();
foreach ($p->query("SELECT e.entity_id FROM catalog_category_entity e JOIN catalog_category_entity_int i ON i.entity_id=e.entity_id AND i.attribute_id=$ia AND i.store_id=0 AND i.value=1 WHERE e.level>=2") as $r) $aktywne[$r[0]] = 1;
$kp = function (array $ids) use ($p, $aktywne) {
    $ids = array_filter(array_map('intval', $ids)); if (!$ids) return [];
    $l = []; foreach ($p->query("SELECT product_id, category_id FROM catalog_category_product WHERE product_id IN (" . implode(',', $ids) . ")") as $r) if (isset($aktywne[$r[1]])) $l[$r[1]][$r[0]] = 1;
    $n = count($ids); $w = []; foreach ($l as $k => $pr) { $ile = count($pr); if ($ile >= max(1, 0.4 * $n)) $w[$k] = $ile; }
    if (!$w && $l) { uasort($l, fn($a, $b) => count($b) <=> count($a)); $w[array_key_first($l)] = 1; }
    unset($w[166]); return array_keys($w);
};
$planKat = function ($x) use ($kp, $dane, $JUDAICA) {
    $k = $kp($x['rodzina']); if (!$k) $k = $kp($x['prefiks']); if (!$k) $k = $kp($dane['dzial_ids'][$x['dzial']] ?? []);
    if ($x['judaica']) $k[] = $JUDAICA;
    return array_values(array_unique($k));
};
// --- wzorzec: zestaw atrybutow, VAT, strony, jednostka wagi ---
$wz = $dane['dzial_ids']['Flatware'] ?? reset($dane['dzial_ids']);
$sib = implode(',', array_map('intval', array_slice($wz, 0, 50)));
$attrSet = (int)$p->query("SELECT attribute_set_id FROM catalog_product_entity WHERE entity_id IN ($sib) GROUP BY attribute_set_id ORDER BY COUNT(*) DESC LIMIT 1")->fetchColumn();
$tc = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='tax_class_id' AND entity_type_id=4")->fetchColumn();
$tax = (int)$p->query("SELECT value FROM catalog_product_entity_int WHERE attribute_id=$tc AND store_id=0 AND entity_id IN ($sib) GROUP BY value ORDER BY COUNT(*) DESC LIMIT 1")->fetchColumn();
$webs = $p->query("SELECT DISTINCT website_id FROM catalog_product_website WHERE product_id IN ($sib)")->fetchAll(PDO::FETCH_COLUMN);
$wa = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='weight' AND entity_type_id=4")->fetchColumn();
$wagi = $p->query("SELECT value FROM catalog_product_entity_decimal WHERE attribute_id=$wa AND store_id=0 AND value>0 AND entity_id IN ($sib) ORDER BY value")->fetchAll(PDO::FETCH_COLUMN);
$wMed = $wagi ? (float)$wagi[intdiv(count($wagi), 2)] : 1; $gramy = $wMed > 5;
echo "Zestaw atrybutow: $attrSet | klasa VAT: $tax | strony: " . implode(',', $webs) . " | waga w " . ($gramy ? 'gramach' : 'kg') . " (mediana podobnych: $wMed)\n\n";

$teraz = array_slice($do, 0, $tak ? $ile : 10);
foreach ($teraz as $i => $x) {
    if ($i < 10) {
        $k = $planKat($x);
        printf("  %-16s %-60s %9s zl | %d zdj. | kat: %s\n", $x['sku'], mb_substr($x['nazwa'], 0, 60), number_format($x['cena'], 0, ',', ' '), count($x['zdjecia']),
            implode(', ', array_map(fn($k) => ($katNazwa[$k] ?? $k), $k)));
    }
}
$bezKat = 0; foreach ($do as $x) if (!$planKat($x)) $bezKat++;
echo "\nProduktow bez kategorii: $bezKat\n";
if (!$tak) exit("\nPodglad - nic nie zmieniono. Proba (20 szt.): dopisz tak | wiecej: tak ile=200\n");

// --- zapis ---
$om = om();
$fac = $om->get(\Magento\Catalog\Api\Data\ProductInterfaceFactory::class);
$repo = $om->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
$act = $om->get(\Magento\Catalog\Model\Product\Action::class);
$katalog = getcwd() . '/pub/media/import/zaramella'; @mkdir($katalog, 0775, true);
$zapis = "$kat/zaramella-dodaj-" . date('Ymd-His') . ".json"; $nowe = []; $bledy = 0;
foreach ($teraz as $i => $x) {
    try {
        $pliki = [];
        foreach ($x['zdjecia'] as $j => $u) {
            $raw = @file_get_contents($u, false, stream_context_create(['http' => ['timeout' => 40]])); if (!$raw || strlen($raw) < 2000) continue;
            $im = @imagecreatefromstring($raw); if (!$im) continue;
            $w = imagesx($im); $h = imagesy($im);
            if (max($w, $h) > 1500) { $s = 1500 / max($w, $h); $n2 = imagecreatetruecolor((int)($w * $s), (int)($h * $s)); imagefill($n2, 0, 0, imagecolorallocate($n2, 255, 255, 255)); imagecopyresampled($n2, $im, 0, 0, 0, 0, (int)($w * $s), (int)($h * $s), $w, $h); $im = $n2; }
            else { $n2 = imagecreatetruecolor($w, $h); imagefill($n2, 0, 0, imagecolorallocate($n2, 255, 255, 255)); imagecopy($n2, $im, 0, 0, 0, 0, $w, $h); $im = $n2; }
            $f = "$katalog/{$x['plik']}" . ($j ? '-' . ($j + 1) : '') . '.jpg'; imagejpeg($im, $f, 90); $pliki[] = $f;
        }
        if (!$pliki) { echo "  POMINIETO {$x['sku']}: nie udalo sie pobrac zdjec\n"; $bledy++; continue; }
        $url = $x['url_key']; $n = 2; while (isset($zajete[$url])) $url = $x['url_key'] . '-' . $n++; $zajete[$url] = 1;
        $pr = $fac->create();
        $pr->setSku($x['sku'])->setName($x['nazwa'])->setAttributeSetId($attrSet)->setTypeId('simple')->setStatus(1)->setVisibility(4)
           ->setPrice($x['cena'])->setTaxClassId($tax)->setWebsiteIds($webs)->setUrlKey($url)->setStoreId(0)
           ->setWeight($x['waga_g'] ? ($gramy ? $x['waga_g'] : round($x['waga_g'] / 1000, 3)) : null)
           ->setDescription($x['opis'])->setShortDescription($x['krotki'])->setMetaTitle($x['meta_title'])->setMetaDescription($x['meta_description'])
           ->setCategoryIds($planKat($x))
           ->setStockData(['use_config_manage_stock' => 1, 'qty' => 0, 'is_in_stock' => 1, 'use_config_backorders' => 0, 'backorders' => 1]);
        foreach ($pliki as $j => $f) $pr->addImageToMediaGallery($f, $j ? null : ['image', 'small_image', 'thumbnail'], true, false);
        $g = $pr->getData('media_gallery'); $j = 0;
        foreach ($g['images'] as $kk => $im) { $g['images'][$kk]['label'] = $x['alt'][$j] ?? $x['nazwa']; $g['images'][$kk]['position'] = $j + 1; $j++; }
        $pr->setData('media_gallery', $g);
        $pr = $repo->save($pr); $id = (int)$pr->getId(); $nowe[] = $id;
        file_put_contents($zapis, json_encode($nowe));
        $en = $x['en'];
        $act->updateAttributes([$id], ['name' => $en['name'], 'description' => $en['description'], 'short_description' => $en['short'], 'meta_title' => $en['meta_title'], 'meta_description' => $en['meta_description']], $STORE_EN);
        echo sprintf("  [%d/%d] DODANO %s  ID %d  %s\n", $i + 1, count($teraz), $x['sku'], $id, mb_substr($x['nazwa'], 0, 60));
    } catch (\Throwable $e) { $bledy++; echo "  BLAD {$x['sku']}: " . $e->getMessage() . "\n"; }
}
if ($nowe) {
    $reg = $om->get(\Magento\Framework\Indexer\IndexerRegistry::class);
    foreach (['catalog_product_attribute', 'catalog_product_price', 'catalog_product_category', 'cataloginventory_stock', 'inventory', 'catalogsearch_fulltext'] as $ix)
        try { $reg->get($ix)->reindexList($nowe); } catch (\Throwable $e) {}
    $p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $tagi = []; foreach ($p->query("SELECT DISTINCT category_id FROM catalog_category_product WHERE product_id IN (" . implode(',', $nowe) . ")") as $r) $tagi[] = 'cat_c_' . (int)$r[0];
    foreach (array_chunk($tagi, 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) { echo "  (odswiezanie stron kategorii pominiete: " . $e->getMessage() . ")\n"; } }
}
echo "\n" . date('Y-m-d H:i') . " DODANO " . count($nowe) . " produktow, bledow: $bledy. Pozostalo: " . (count($do) - count($nowe)) . "\nPierwszy: https://www.patery.com.pl/" . ($nowe ? $p->query("SELECT request_path FROM url_rewrite WHERE entity_type='product' AND entity_id={$nowe[0]} AND store_id=1 AND redirect_type=0 LIMIT 1")->fetchColumn() : '') . "\n";
