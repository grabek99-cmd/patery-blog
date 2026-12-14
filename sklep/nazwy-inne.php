<?php
// nazwy-inne.php - TYLKO ODCZYT (dowolny sklep). Szuka produktow ze slowem "inne"/"Inne" w nazwie lub meta title
// i zapisuje ich dane (nazwa, meta, opis, krotki opis, zdjecie, atrybuty z listy) do var/log/nazwy-inne.txt.
//   php ../private_html/nazwy-inne.php
ob_start(fn($s) => strtr($s, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-','„'=>'"','”'=>'"']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$at = []; foreach ($p->query("SELECT attribute_id, attribute_code, frontend_input, backend_type FROM eav_attribute WHERE entity_type_id=4") as $r) $at[$r['attribute_code']] = $r;
$opt = []; foreach ($p->query("SELECT option_id, value FROM eav_attribute_option_value WHERE store_id=0") as $r) $opt[$r[0]] = $r[1];
$N = (int)$at['name']['attribute_id']; $MT = (int)$at['meta_title']['attribute_id']; $ST = (int)$at['status']['attribute_id'];
$ids = $p->query("SELECT DISTINCT entity_id FROM catalog_product_entity_varchar WHERE attribute_id IN ($N,$MT) AND store_id IN (0,1) AND value LIKE '%nne%'")->fetchAll(PDO::FETCH_COLUMN);
$ids = array_values(array_filter($ids, fn($e) => preg_match('~(?<!\pL)inne(?!\pL)~iu', (string)$p->query("SELECT GROUP_CONCAT(value SEPARATOR ' ') FROM catalog_product_entity_varchar WHERE entity_id=$e AND attribute_id IN ($N,$MT) AND store_id IN (0,1)")->fetchColumn())));
$kn = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=3")->fetchColumn();
$v = function ($e, $code) use ($p, $at) { $a = $at[$code] ?? null; if (!$a) return null; $t = $a['backend_type'] === 'static' ? null : $a['backend_type'];
    $r = $p->query("SELECT value FROM catalog_product_entity_$t WHERE entity_id=$e AND attribute_id={$a['attribute_id']} AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1")->fetchColumn(); return $r === false ? null : $r; };
$out = ''; $wl = 0; $typy = [];
foreach ($ids as $e) {
    $sku = trim($p->query("SELECT sku FROM catalog_product_entity WHERE entity_id=$e")->fetchColumn());
    $st = (int)$v($e, 'status'); if ($st === 1) $wl++;
    $nazwa = (string)$v($e, 'name'); $typ = preg_match('~^\S+\s+(\S+)~u', $nazwa, $m) ? mb_strtolower($m[1]) : '?'; $typy[$typ] = ($typy[$typ] ?? 0) + 1;
    $out .= "### $sku | " . ($st === 1 ? 'wlaczony' : 'WYLACZONY') . "\n  nazwa: $nazwa\n  meta_title: " . $v($e, 'meta_title') . "\n  url: " . $v($e, 'url_key') . "\n  zdjecie: " . $v($e, 'image') . "\n";
    $out .= "  krotki: " . mb_substr(trim(preg_replace('~\s+~u', ' ', strip_tags((string)$v($e, 'short_description')))), 0, 300) . "\n";
    $out .= "  opis: " . mb_substr(trim(preg_replace('~\s+~u', ' ', strip_tags(str_replace(['</p>', '</li>', '</h2>', '</h3>'], ' | ', (string)$v($e, 'description'))))), 0, 700) . "\n";
    foreach ($p->query("SELECT a.attribute_code k, v.value v FROM catalog_product_entity_int v JOIN eav_attribute a ON a.attribute_id=v.attribute_id WHERE v.entity_id=$e AND v.store_id=0 AND a.frontend_input IN ('select','multiselect') AND a.attribute_code NOT IN ('status','visibility','tax_class_id','quantity_and_stock_status')
        UNION SELECT a.attribute_code, v.value FROM catalog_product_entity_varchar v JOIN eav_attribute a ON a.attribute_id=v.attribute_id WHERE v.entity_id=$e AND v.store_id=0 AND a.frontend_input='multiselect'") as $r)
        $out .= "  {$r['k']}: " . implode(', ', array_map(fn($x) => $opt[$x] ?? $x, explode(',', (string)$r['v']))) . "\n";
    $out .= "  kategorie: " . $p->query("SELECT GROUP_CONCAT(v.value SEPARATOR ' / ') FROM catalog_category_product cp JOIN catalog_category_entity_varchar v ON v.entity_id=cp.category_id AND v.attribute_id=$kn AND v.store_id=0 WHERE cp.product_id=$e")->fetchColumn() . "\n\n";
}
@mkdir('var/log', 0775, true); file_put_contents('var/log/nazwy-inne.txt', $out);
arsort($typy);
echo "Produktow ze slowem \"inne\" w nazwie lub meta title: " . count($ids) . " (wlaczonych: $wl)\n";
echo "Wg drugiego slowa nazwy: " . implode(', ', array_map(fn($k, $n) => "$k $n", array_keys($typy), $typy)) . "\n";
echo "Szczegoly zapisane w var/log/nazwy-inne.txt (tylko odczyt, nic nie zmieniono)\n";
