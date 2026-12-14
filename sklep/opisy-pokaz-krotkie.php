<?php
// opisy-pokaz-krotkie.php - patery: TYLKO ODCZYT. Zapisuje do var/log/opisy-krotkie.txt dane i obecne opisy produktow z krotkimi/zdublowanymi opisami
// (nazwa, kategorie, cena, waga, opis krotki i dlugi, atrybuty), zeby Claude mogl napisac nowe opisy.
$SKU = ['CZLKBS06','6500-PSP','CZLKBS02','LS1','L2','CZLKMS02','Carmcukposr1','CZLKMS03','Carmkawaposr06','CZLKBS013','AJ-FL0017','01946-A','6500-BL','AJ-Z0002','CZLKBS012','6019-PST','AJ-Z0005','FQ-Z101-BL','CZLKBS010','4500','TNY2004C-2','TNY2004C-3','TNY2004R-2','TNY2004R-3','MM0058-1','MM0058-1SW','6207-ST','6207-ST-1','CZLKBS03','CZLKBS08','6032-PDN','04539-BD','FQ-Z101-DN','FQ-Z101-IM','FQ-Z101-BA','FQ-Z101-SV','FQ-Z101-FL','FQ-Z101-SP','FQ-Z101-CD','FQ-Z101-ME','FQ-Z101-OT','FQ-Z101-RA','8001-1TR','5783','1732-2','01059-3','01059-1','01059-2','01059-4','KO-1510S'];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$kn = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=3")->fetchColumn();
$out = '';
foreach ($SKU as $s) {
    $e = $p->query("SELECT entity_id FROM catalog_product_entity WHERE TRIM(sku)=" . $p->quote($s))->fetchColumn(); if (!$e) { $out .= "### $s BRAK\n\n"; continue; }
    $out .= "### $s (ID $e)\n";
    foreach (['varchar', 'text', 'decimal', 'int'] as $t)
        foreach ($p->query("SELECT a.attribute_code k, v.store_id s, v.value v FROM catalog_product_entity_$t v JOIN eav_attribute a ON a.attribute_id=v.attribute_id WHERE v.entity_id=$e AND v.value IS NOT NULL AND v.value<>'' AND a.attribute_code NOT IN ('url_key','url_path','image','small_image','thumbnail','swatch_image','options_container','msrp_display_actual_price_type','gift_message_available','tax_class_id','visibility','status','meta_keyword','custom_layout_update_file','page_layout')", PDO::FETCH_ASSOC) as $r)
            $out .= "  {$r['k']}[{$r['s']}]: " . trim(preg_replace('~\s+~u', ' ', strip_tags(str_replace(['</p>', '<br>', '</li>'], ' | ', (string)$r['v'])))) . "\n";
    $k = $p->query("SELECT GROUP_CONCAT(v.value SEPARATOR ' / ') FROM catalog_category_product cp JOIN catalog_category_entity_varchar v ON v.entity_id=cp.category_id AND v.attribute_id=$kn AND v.store_id=0 WHERE cp.product_id=$e")->fetchColumn();
    $out .= "  KATEGORIE: $k\n\n";
}
@mkdir('var/log', 0775, true); file_put_contents('var/log/opisy-krotkie.txt', $out);
echo "Zapisano var/log/opisy-krotkie.txt (" . count($SKU) . " produktow) - pobierz FileZilla i wyslij do Claude\n";
