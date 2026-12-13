<?php
// meta-auto.php - automatyczne poprawki meta (wlaczone, widoczne produkty na stanie):
//  T: meta title rowny nazwie produktu -> "nazwa | Superpromocja.pl" (jesli zmiesci sie w 65 znakach)
//  D: meta description dluzszy niz 160 znakow -> usuwa smieci (EAN, nazwa sklepu, "posiadaja cechę probiercza..."),
//     potem skraca do pelnych zdan mieszczacych sie w 160 znakach (gdy sie nie da - ucina na slowie i dodaje "…")
//   php ../private_html/meta-auto.php          -> podglad
//   php ../private_html/meta-auto.php tak      -> zapis
//   php ../private_html/meta-auto.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn();
$MT = $id('meta_title'); $MD = $id('meta_description'); $NM = $id('name'); $dir = dirname(__FILE__);
$u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?");

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/meta-auto-*.json"); sort($pl);
    if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) { $u->execute([$r['stara'], $r['id'], $r['attr'], $r['store']]); $n++; }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n wartosci z " . basename($f) . "\n");
}

$baza = "FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=" . $id('status') . " AND s.store_id=0 AND s.value=1
  JOIN catalog_product_entity_int v ON v.entity_id=e.entity_id AND v.attribute_id=" . $id('visibility') . " AND v.store_id=0 AND v.value>1
  WHERE EXISTS (SELECT 1 FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1 AND i.quantity>0)";
$nazwy = []; foreach ($p->query("SELECT e.entity_id, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) n $baza") as $r) $nazwy[$r[0]] = trim(preg_replace('~\s+~u', ' ', (string)$r[1]));
$ids = implode(',', array_keys($nazwy) ?: [0]);
$zmiany = [];
// T: tytul = nazwa
foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$MT AND entity_id IN ($ids)", PDO::FETCH_ASSOC) as $r) {
    $nz = $nazwy[$r['entity_id']]; $t = trim(preg_replace('~\s+~u', ' ', $r['value']));
    if ($nz === '' || mb_strtolower($t) !== mb_strtolower($nz)) continue;
    $n = $nz . ' | Superpromocja.pl';
    if (mb_strlen($n) <= 65) $zmiany[] = ['typ' => 'T', 'id' => (int)$r['entity_id'], 'attr' => $MT, 'store' => (int)$r['store_id'], 'stara' => $r['value'], 'nowa' => $n];
}
// D: opis > 160
$smieci = ['~\s*Symbol\s*Ean\s*:?\s*\d{8,14}\.?~iu', '~\s*EAN\s*:?\s*\d{8,14}\.?~iu', '~\s*(Sklep\s+Jubilerski\s+)?Renata\s+(FH\s+)?(Sklep\s+)?Pozna[nń]\.?~iu', '~\s*Sklep\s+Jubilerski(\s+Renata)?(\s+Pozna[nń])?\.?~iu', '~\s*Renata\s+FH\b.*$~iu',
    '~\s*Wszystkie\s+prezentowane\s+wyroby[^.]*\.?~iu'];
foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_varchar WHERE attribute_id=$MD AND entity_id IN ($ids) AND CHAR_LENGTH(value)>160", PDO::FETCH_ASSOC) as $r) {
    $t = trim(preg_replace('~\s+~u', ' ', preg_replace($smieci, '', $r['value'])));
    if (mb_strlen($t) > 160) {
        $zd = preg_split('~(?<=[.!?])\s+~u', $t); $n = '';
        foreach ($zd as $z) { if (mb_strlen(trim("$n $z")) > 160) break; $n = trim("$n $z"); }
        if (mb_strlen($n) < 70) { $n = mb_substr($t, 0, 158); $n = preg_replace('~[\s,;:–-]+\S*$~u', '', $n) . '…'; }
        $t = $n;
    }
    $t = preg_replace('~(?<=[.!?])\s+\S{1,15}$~u', '', rtrim($t, ' ,;:')); // ucieta koncowka typu "Re"
    $t = mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1); // "kolczyki..." -> "Kolczyki..."
    if ($t !== $r['value']) $zmiany[] = ['typ' => 'D', 'id' => (int)$r['entity_id'], 'attr' => $MD, 'store' => (int)$r['store_id'], 'stara' => $r['value'], 'nowa' => $t];
}
$ileT = count(array_filter($zmiany, fn($z) => $z['typ'] === 'T')); $ileD = count($zmiany) - $ileT;
echo "Tytul = nazwa -> dodane \"| Superpromocja.pl\": $ileT\nMeta description skrocone do 160 znakow: $ileD\n\nPrzyklady:\n";
foreach (array_merge(array_slice(array_filter($zmiany, fn($z) => $z['typ'] === 'T'), 0, 5), array_slice(array_filter($zmiany, fn($z) => $z['typ'] === 'D'), 0, 12)) as $z)
    echo "   [{$z['typ']}] {$z['stara']}\n      -> {$z['nowa']}  (" . mb_strlen($z['nowa']) . " zn.)\n";
if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
$p->beginTransaction(); foreach ($zmiany as $z) $u->execute([$z['nowa'], $z['id'], $z['attr'], $z['store']]); $p->commit();
$f = "$dir/meta-auto-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "\nZAPISANO: " . count($zmiany) . " zmian. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu (23:10).\n";
