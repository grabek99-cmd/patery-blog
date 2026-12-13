<?php
// hefra-przekieruj.php - patery: produkty Hefra WLACZONE i BEZ STANU -> wylacza je i zamienia ich adresy (PL i EN)
// na przekierowania 301 do kategorii z podobnymi produktami na stanie (wg rodzaju produktu z nazwy).
// Produkty Hefra na stanie zostaja bez zmian. Niczego nie usuwa.
//   php ../private_html/hefra-przekieruj.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/hefra-przekieruj.php tak      -> zapis
//   php ../private_html/hefra-przekieruj.php cofnij   -> przywraca produkty i adresy z ostatniego zapisu
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tryb = in_array('cofnij', $args, true) ? 'cofnij' : (in_array('tak', $args, true) ? 'tak' : '');
$STORES = [1, 4];
// [wzorzec w nazwie, kategoria] - pierwszy pasujacy wygrywa; osobno dla dzieci, posrebrzanych/stalowych i srebrnych
$DZIECI = [['~grzechot~iu', 143], ['~kub(ek|ki)~iu', 162], ['~sztuć|sztuc|komplet|widel|\bn[oó][żz]\b|\bno[żz](e|y|em)\b~iu', 144], ['~chrzest|dla dzie|bocian|urodzin|łyżecz|lyzecz~iu', 122]];
$GAL = '~solnic|maselni|pieprz|przypraw|podstawk|obrą?c?zk[ai] do serwet|obraczk|serwet|koziol|kozioł|szach|cukierniczk|musztard|dzwonek|wykałacz|wykalacz~iu';
$POSR = [[$GAL, 23], ['~półmisk|polmisk|nożyk|nozyk|widelczyk|łyżeczk|lyzeczk~iu', 160], ['~cukiernic~iu', 107], ['~świeczni|swieczni|lichtar~iu', 98], ['~pater|koszyk|misa|misk|misecz|owoc~iu', 42], ['~tac(a|ka|e|y)\b|tacka~iu', 28], ['~wiaderk~iu', 125], ['~kieliszk|kielich~iu', 73],
         ['~łyż|lyz|widel|\bn[oó][żz]\b|\bno[żz](e|y|em)\b|sztuć|sztuc|zestaw|komplet|chochl|czerpak|łopatk|lopatk|szczypc~iu', 160], ['~.~', 23]];
$SREB = [[$GAL, 23], ['~herbat~iu', 20], ['~do kawy~iu', 40], ['~widelczyk.*ciast~iu', 21], ['~widelczyk.*deser~iu', 123], ['~łyżeczk.*deser|lyzeczk.*deser~iu', 18], ['~łopatk|lopatk~iu', 57],
         ['~48 ~u', 138], ['~24 ~u', 99], ['~cukiernic~iu', 107], ['~świeczni|swieczni|lichtar~iu', 98], ['~pater|koszyk|misa|misk|misecz~iu', 42], ['~tac(a|ka|e|y)\b|tacka~iu', 28], ['~kieliszk|kielich~iu', 73],
         ['~dzban~iu', 116], ['~wazon~iu', 164], ['~talerz~iu', 75], ['~łyż|lyz|widel|\bn[oó][żz]\b|\bno[żz](e|y|em)\b|sztuć|sztuc|zestaw|komplet|chochl|czerpak|szczypc~iu', 55], ['~.~', 23]];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html';
$a = fn($k, $t = 4) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=$t")->fetchColumn();
$NM = $a('name'); $ST = $a('status'); $SD = $a('short_description'); $NC = $a('name', 3);
if ($tryb === 'cofnij') {
    $k = glob("$priv/hefra-przekieruj-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $j = json_decode(file_get_contents($f), true); $n = 0;
    foreach ($j['adresy'] as $r) { $id = $r['url_rewrite_id']; unset($r['url_rewrite_id']); $set = implode(',', array_map(fn($k) => "`$k`=?", array_keys($r))); $p->prepare("UPDATE url_rewrite SET $set WHERE url_rewrite_id=?")->execute([...array_values($r), $id]); $n++; }
    foreach ($j['status'] as $r) $p->prepare("UPDATE catalog_product_entity_int SET value=? WHERE entity_id=? AND attribute_id=$ST AND store_id=?")->execute([$r['v'], $r['id'], $r['s']]);
    rename($f, "$f.cofniete"); exit("Przywrocono adresow: $n, produktow: " . count(array_unique(array_column($j['status'], 'id'))) . "\n");
}
$katH = $p->query("SELECT entity_id FROM catalog_category_entity_varchar WHERE attribute_id=$NC AND store_id=0 AND value LIKE '%hefra%'")->fetchAll(PDO::FETCH_COLUMN);
$kn = []; foreach ($p->query("SELECT entity_id, value FROM catalog_category_entity_varchar WHERE attribute_id=$NC AND store_id=0") as $r) $kn[$r[0]] = $r[1];
$katSciezka = []; foreach ($p->query("SELECT entity_id, store_id, request_path FROM url_rewrite WHERE entity_type='category' AND redirect_type=0 AND store_id IN (" . implode(',', $STORES) . ")") as $r) $katSciezka[$r['entity_id']][$r['store_id']] = $r['request_path'];
$prod = $p->query("SELECT e.entity_id, e.sku,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) nazwa,
  (SELECT value FROM catalog_product_entity_text WHERE entity_id=e.entity_id AND attribute_id=$SD AND store_id=0) krotki,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan,
  (SELECT GROUP_CONCAT(category_id) FROM catalog_category_product WHERE product_id=e.entity_id) kat
  FROM catalog_product_entity e JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=$ST AND s.store_id=0 AND s.value=1")->fetchAll(PDO::FETCH_ASSOC);
$cele = []; $plan = [];
foreach ($prod as $r) {
    $kats = explode(',', (string)$r['kat']); $n = (string)$r['nazwa'];
    $hefra = preg_match('~hefra~iu', $n . ' ' . $r['krotki']) || array_intersect($kats, $katH);
    if (!$hefra || (float)$r['stan'] > 0) continue;
    $stal = (bool)array_intersect($kats, ['102', '120', '136', '53', '88', '91']) || preg_match('~stal~iu', $n);
    $dz = preg_match('~chrzest|dla dzie|dziec|bocian|grzechot|urodzin~iu', $n) || array_intersect($kats, ['43', '122', '144', '159', '162', '163']);
    $posr = $stal || preg_match('~posrebrz|posrebrzn|platerow|oksydowan.*posrebrz~iu', $n);
    $reg = $dz && !$posr ? $DZIECI : ($posr ? $POSR : $SREB);
    $cel = null; foreach ($reg as [$w, $k]) if (preg_match($w, $n)) { $cel = $k; break; }
    if ($dz && $posr && preg_match('~łyż|lyz|sztuć|sztuc|komplet|widel~iu', $n)) $cel = 159;
    $plan[] = ['id' => (int)$r['entity_id'], 'sku' => $r['sku'], 'nazwa' => $n, 'cel' => $cel];
    $cele[$cel][] = $n;
}
uasort($cele, fn($x, $y) => count($y) <=> count($x));
echo "Produkty Hefra wlaczone BEZ STANU: " . count($plan) . "\n\n== Przekierowania (kategoria docelowa: ile | przyklady):\n";
foreach ($cele as $k => $l) {
    echo "  " . str_pad(count($l), 4) . "-> $k " . ($kn[$k] ?? '?') . " | /" . ($katSciezka[$k][1] ?? '(BRAK ADRESU PL!)') . "\n";
    foreach (array_slice($l, 0, 3) as $x) echo "        np. " . mb_substr($x, 0, 70) . "\n";
}
$ids = array_column($plan, 'id');
$adresy = $ids ? $p->query("SELECT * FROM url_rewrite WHERE store_id IN (" . implode(',', $STORES) . ") AND ((entity_type='product' AND entity_id IN (" . implode(',', $ids) . ")))")->fetchAll(PDO::FETCH_ASSOC) : [];
echo "\nAdresow produktow (PL i EN, z adresami w kategoriach i starymi przekierowaniami) do zamiany na 301: " . count($adresy) . "\n";
foreach (array_slice($adresy, 0, 4) as $u) { $cel = null; foreach ($plan as $pl) if ($pl['id'] == $u['entity_id']) $cel = $pl['cel']; echo "   /{$u['request_path']} (sklep {$u['store_id']}) -> /" . ($katSciezka[$cel][$u['store_id']] ?? '?') . "\n"; }
if ($tryb !== 'tak') exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
$celId = []; foreach ($plan as $pl) $celId[$pl['id']] = $pl['cel'];
$kopiaA = []; $kopiaS = [];
$p->beginTransaction();
$uA = $p->prepare("UPDATE url_rewrite SET entity_type='custom', entity_id=0, redirect_type=301, target_path=?, metadata=NULL, description='hefra 301' WHERE url_rewrite_id=?");
foreach ($adresy as $u) {
    $t = $katSciezka[$celId[$u['entity_id']]][$u['store_id']] ?? null; if (!$t) continue;
    $kopiaA[] = $u; $uA->execute([$t, $u['url_rewrite_id']]);
}
foreach ($p->query("SELECT entity_id, store_id, value FROM catalog_product_entity_int WHERE attribute_id=$ST AND entity_id IN (" . implode(',', $ids) . ")") as $s) $kopiaS[] = ['id' => (int)$s['entity_id'], 's' => (int)$s['store_id'], 'v' => (int)$s['value']];
$p->exec("UPDATE catalog_product_entity_int SET value=2 WHERE attribute_id=$ST AND entity_id IN (" . implode(',', $ids) . ")");
$p->commit();
$f = "$priv/hefra-przekieruj-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode(['adresy' => $kopiaA, 'status' => $kopiaS], JSON_UNESCAPED_UNICODE));
echo "\nZAPISANO: wylaczono " . count($ids) . " produktow, zamieniono " . count($kopiaA) . " adresow na 301. Kopia: " . basename($f) . "\n";
