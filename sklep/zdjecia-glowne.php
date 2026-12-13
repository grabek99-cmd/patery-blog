<?php
// zdjecia-glowne.php - sprawdza zdjecie glowne produktow (TYLKO ODCZYT).
//   php ../private_html/zdjecia-glowne.php            -> produkty z ostatniego zapisu adresy-produktow (74 pierscionki)
//   php ../private_html/zdjecia-glowne.php wszystkie  -> wszystkie wlaczone produkty na stanie
// Pokazuje: brak zdjecia glownego, plik nie istnieje na dysku, zdjecie glowne spoza galerii, glowne = nasze wspolne zdjecie.
$arg = array_slice($argv, 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$dir = dirname(__FILE__);
if (in_array('wszystkie', $arg)) {
    $ids = $p->query("SELECT e.entity_id FROM catalog_product_entity e JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
      WHERE EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)")->fetchAll(PDO::FETCH_COLUMN);
} else {
    $pl = glob("$dir/adresy-produktow-*.json"); sort($pl);
    if (!$pl) exit("Brak pliku adresy-produktow-*.json\n");
    $k = json_decode(file_get_contents(end($pl)), true);
    $ids = $p->query("SELECT DISTINCT entity_id FROM url_rewrite WHERE url_rewrite_id IN (" . implode(',', array_map('intval', $k['rewrite_ids'])) . ")")->fetchAll(PDO::FETCH_COLUMN);
}
$wspolne = '~/(dedykacje-do-grawerowania|zlota-tabliczka-z-grawerem|czerwone-pudelko-prezentowe)~';
$IMG = $id('image'); $SM = $id('small_image'); $TH = $id('thumbnail');
$problemy = []; $ok = 0;
foreach (array_chunk($ids, 500) as $ch) {
    $lista = implode(',', array_map('intval', $ch));
    $gal = []; foreach ($p->query("SELECT t.entity_id, g.value, COALESCE(v.disabled,0) d, v.position FROM catalog_product_entity_media_gallery_value_to_entity t JOIN catalog_product_entity_media_gallery g ON g.value_id=t.value_id
        LEFT JOIN catalog_product_entity_media_gallery_value v ON v.value_id=t.value_id AND v.store_id=0 WHERE t.entity_id IN ($lista) ORDER BY v.position", PDO::FETCH_ASSOC) as $g) $gal[$g['entity_id']][] = $g;
    foreach ($p->query("SELECT e.entity_id, e.sku,
        (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$IMG AND store_id=0) img,
        (SELECT GROUP_CONCAT(DISTINCT CONCAT(store_id,':',value)) FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id IN ($IMG,$SM,$TH) AND store_id>0) nadpis
        FROM catalog_product_entity e WHERE e.entity_id IN ($lista)", PDO::FETCH_ASSOC) as $r) {
        $g = $gal[$r['entity_id']] ?? []; $pliki = array_column($g, 'value'); $img = $r['img'];
        $wlasne = array_values(array_filter($pliki, fn($f) => !preg_match($wspolne, $f)));
        $bl = [];
        if (!$img || $img === 'no_selection') $bl[] = 'BRAK zdjecia glownego';
        elseif (!is_file('pub/media/catalog/product' . $img)) $bl[] = "plik glownego NIE ISTNIEJE: $img";
        elseif (!in_array($img, $pliki)) $bl[] = "glowne spoza galerii: $img";
        elseif (preg_match($wspolne, $img)) $bl[] = "glowne to nasze wspolne zdjecie: $img";
        foreach ($g as $x) if (!preg_match($wspolne, $x['value']) && !is_file('pub/media/catalog/product' . $x['value'])) $bl[] = "brak pliku w galerii: {$x['value']}";
        if ($r['nadpis']) $bl[] = "inne zdjecie glowne ustawione na widoku sklepu: {$r['nadpis']}";
        if ($bl) $problemy[] = "{$r['sku']} (wlasnych zdjec: " . count($wlasne) . ', pierwsze: ' . ($wlasne[0] ?? '-') . ")\n      " . implode("\n      ", $bl);
        else $ok++;
    }
}
echo "Sprawdzono: " . count($ids) . " | w porzadku: $ok | z problemem: " . count($problemy) . "\n\n" . implode("\n", $problemy) . "\n";
