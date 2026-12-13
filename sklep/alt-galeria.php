<?php
// alt-galeria.php - ALT (etykiety) WSZYSTKICH zdjec w galeriach wlaczonych, widocznych produktow na stanie.
// Szuka: brak ALT, ALT bez sensu (nazwa pliku, sam kod, krotszy niz 10 znakow), ten sam ALT na kilku zdjeciach jednego produktu.
//   php ../private_html/alt-galeria.php                 -> raport (nic nie zmienia)
//   php ../private_html/alt-galeria.php tak             -> uzupelnia brakujace i bezsensowne ALT: "Nazwa produktu", kolejne "Nazwa produktu – zdjęcie 2" itd.
//   php ../private_html/alt-galeria.php tak widok=1     -> zapis w widoku sklepu 1 (patery: tylko PL, angielska wersja bez zmian)
//   php ../private_html/alt-galeria.php tak widok=1 powtorzenia  -> dodatkowo zmienia powtorzone ALT na "Nazwa – zdjęcie N"
//   php ../private_html/alt-galeria.php cofnij          -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1); $W = 0; foreach ($arg as $a) if (preg_match('~^widok=(\d+)$~', $a, $m)) $W = (int)$m[1];
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$dir = dirname(__FILE__);
if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/alt-galeria-*.json"); sort($pl); if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) {
        if ($r['nowy']) $p->prepare("DELETE FROM catalog_product_entity_media_gallery_value WHERE record_id=?")->execute([$r['rec']]);
        else $p->prepare("UPDATE catalog_product_entity_media_gallery_value SET label=? WHERE record_id=?")->execute([$r['stara'], $r['rec']]);
        $n++;
    }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n ALT z " . basename($f) . "\n");
}
$sklep = (int)$p->query("SELECT store_id FROM store WHERE store_id>0 AND is_active=1 ORDER BY store_id LIMIT 1")->fetchColumn();
$NM = $id('name');
$sql = "SELECT e.entity_id, e.sku,
   (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id IN (0,$sklep) ORDER BY store_id DESC LIMIT 1) nazwa,
   g.value_id, g.value plik, g0.record_id r0, g0.label l0, g0.position poz, g0.disabled dis, gw.record_id rw, gw.label lw
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id=" . $id('visibility') . " AND v.store_id=0 AND v.value>1
  JOIN catalog_product_entity_media_gallery_value_to_entity t ON t.entity_id=e.entity_id
  JOIN catalog_product_entity_media_gallery g ON g.value_id=t.value_id
  JOIN catalog_product_entity_media_gallery_value g0 ON g0.value_id=g.value_id AND g0.entity_id=e.entity_id AND g0.store_id=0
  LEFT JOIN catalog_product_entity_media_gallery_value gw ON gw.value_id=g.value_id AND gw.entity_id=e.entity_id AND gw.store_id=" . ($W ?: $sklep) . "
  WHERE COALESCE(g0.disabled,0)=0 AND EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)
  ORDER BY e.entity_id, g0.position, g.value_id";
$prod = []; foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) $prod[$r['entity_id']][] = $r;
$zle = fn($a, $sku) => preg_match('~\.(jpe?g|png|webp|gif)$~i', $a) || preg_match('~^[A-Z0-9_./ -]+$~', $a) || mb_strlen($a) < 10 || mb_strtolower($a) === mb_strtolower($sku);
$g = ['brak' => [], 'bez sensu' => [], 'powtorzony w produkcie' => []]; $zdjec = 0; $zm = [];
foreach ($prod as $eid => $lista) {
    $nz = trim(preg_replace('~\s+~u', ' ', (string)$lista[0]['nazwa'])); $sku = $lista[0]['sku']; $uzyte = []; $nr = 0;
    foreach ($lista as $r) {
        $zdjec++; $nr++;
        $alt = trim((string)(($r['lw'] ?? '') !== '' ? $r['lw'] : $r['l0']));
        $typ = $alt === '' ? 'brak' : ($zle($alt, $sku) ? 'bez sensu' : (isset($uzyte[mb_strtolower($alt)]) ? 'powtorzony w produkcie' : null));
        $uzyte[mb_strtolower($alt)] = 1;
        if (!$typ) continue;
        $g[$typ][] = "$sku | " . ($alt === '' ? '(brak)' : mb_substr($alt, 0, 50)) . " | " . basename($r['plik']);
        if ($typ === 'powtorzony w produkcie' && !in_array('powtorzenia', $arg)) continue; // powtorzenia tylko z opcja "powtorzenia"
        $nowy = $nr === 1 ? $nz : "$nz – zdjęcie $nr";
        $zm[] = ['eid' => (int)$eid, 'vid' => (int)$r['value_id'], 'rec' => $W ? ($r['rw'] ? (int)$r['rw'] : null) : (int)$r['r0'], 'stara' => $W ? $r['lw'] : $r['l0'], 'poz' => $r['poz'], 'nowa' => $nowy];
    }
}
echo "Produktow: " . count($prod) . " | zdjec w galeriach: $zdjec\n";
foreach ($g as $k => $l) { echo "\n== ALT $k: " . count($l) . "\n"; foreach (array_slice($l, 0, 12) as $x) echo "   $x\n"; }
echo "\nDo zmiany automatycznie (brak + bez sensu" . (in_array('powtorzenia', $arg) ? " + powtorzone" : "") . "): " . count($zm) . ($W ? " (zapis w widoku $W)" : " (zapis w widoku 0)") . "\n";
if (!in_array('tak', $arg)) exit("To byl RAPORT - nic nie zmieniono.\n");
$p->beginTransaction();
foreach ($zm as &$z) {
    if ($z['rec']) { $p->prepare("UPDATE catalog_product_entity_media_gallery_value SET label=? WHERE record_id=?")->execute([$z['nowa'], $z['rec']]); $z['nowy'] = false; }
    else { $p->prepare("INSERT INTO catalog_product_entity_media_gallery_value (value_id, store_id, entity_id, label, position, disabled) VALUES (?,?,?,?,?,0)")->execute([$z['vid'], $W, $z['eid'], $z['nowa'], $z['poz']]); $z['rec'] = (int)$p->lastInsertId(); $z['nowy'] = true; }
} unset($z);
$p->commit();
$f = "$dir/alt-galeria-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zm, JSON_UNESCAPED_UNICODE));
echo "ZAPISANO: " . count($zm) . " ALT. Kopia: " . basename($f) . "\n";
