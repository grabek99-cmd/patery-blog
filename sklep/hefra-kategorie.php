<?php
// hefra-kategorie.php - patery: porzadek po Hefrze w kategoriach:
//  1) produkty WLACZONE NA STANIE, ktore sa tylko w kategoriach Hefry, dostaja zwykla kategorie (wg rodzaju z nazwy)
//  2) kategorie Hefry (i "Sztucce stalowe") - wylaczone i ukryte w menu (nic nie usuwa)
//  3) adresy tych kategorii (PL i EN) -> przekierowania 301 do odpowiednich kategorii
//   php ../private_html/hefra-kategorie.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/hefra-kategorie.php tak      -> zapis
//   php ../private_html/hefra-kategorie.php cofnij   -> cofa ostatni zapis
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tryb = in_array('cofnij', $args, true) ? 'cofnij' : (in_array('tak', $args, true) ? 'tak' : '');
$STORES = [1, 4];
$DZIECI = [['~grzechot~iu', 143], ['~kub(ek|ki)~iu', 162], ['~sztuć|sztuc|komplet|widel|\bn[oó][żz]\b|\bno[żz](e|y|em)\b~iu', 144], ['~chrzest|dla dzie|bocian|urodzin|łyżecz|lyzecz~iu', 122]];
$GAL = '~solnic|maselni|pieprz|przypraw|podstawk|obrą?c?zk[ai] do serwet|obraczk|serwet|koziol|kozioł|szach|cukierniczk|musztard|dzwonek|wykałacz|wykalacz~iu';
$POSR = [[$GAL, 23], ['~półmisk|polmisk|nożyk|nozyk|widelczyk|łyżeczk|lyzeczk~iu', 160], ['~cukiernic~iu', 107], ['~świeczni|swieczni|lichtar~iu', 98], ['~pater|koszyk|misa|misk|misecz|owoc~iu', 42], ['~tac(a|ka|e|y)\b|tacka~iu', 28], ['~wiaderk~iu', 125], ['~kieliszk|kielich~iu', 73],
         ['~łyż|lyz|widel|\bn[oó][żz]\b|\bno[żz](e|y|em)\b|sztuć|sztuc|zestaw|komplet|chochl|czerpak|łopatk|lopatk|szczypc~iu', 160], ['~.~', 23]];
$SREB = [[$GAL, 23], ['~herbat~iu', 20], ['~do kawy~iu', 40], ['~widelczyk.*ciast~iu', 21], ['~widelczyk.*deser~iu', 123], ['~łyżeczk.*deser|lyzeczk.*deser~iu', 18], ['~łopatk|lopatk~iu', 57],
         ['~48 ~u', 138], ['~24 ~u', 99], ['~cukiernic~iu', 107], ['~świeczni|swieczni|lichtar~iu', 98], ['~pater|koszyk|misa|misk|misecz~iu', 42], ['~tac(a|ka|e|y)\b|tacka~iu', 28], ['~kieliszk|kielich~iu', 73],
         ['~dzban~iu', 116], ['~wazon~iu', 164], ['~talerz~iu', 75], ['~łyż|lyz|widel|\bn[oó][żz]\b|\bno[żz](e|y|em)\b|sztuć|sztuc|zestaw|komplet|chochl|czerpak|szczypc~iu', 55], ['~.~', 23]];

// kategorie Hefry -> cel (wg nazwy kategorii)
$KATCEL = [['~cukiernic~iu', 107], ['~tac(a|e|ki)\b~iu', 28], ['~świeczni|swieczni~iu', 98], ['~pater~iu', 42], ['~galanteri|upomin|szach~iu', 23], ['~srebrne sztuć|srebrne sztuc|srebrny|srebrne\b|hefra srebrne~iu', 55], ['~.~', 160]];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html';
$a = fn($k, $t = 4) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=$t")->fetchColumn();
$NM = $a('name'); $ST = $a('status'); $NC = $a('name', 3); $AC = $a('is_active', 3); $IM = $a('include_in_menu', 3);
if ($tryb === 'cofnij') {
    $k = glob("$priv/hefra-kategorie-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $j = json_decode(file_get_contents($f), true);
    foreach ($j['adresy'] as $r) { $id = $r['url_rewrite_id']; unset($r['url_rewrite_id']); $set = implode(',', array_map(fn($k) => "`$k`=?", array_keys($r))); $p->prepare("UPDATE url_rewrite SET $set WHERE url_rewrite_id=?")->execute([...array_values($r), $id]); }
    foreach ($j['int'] as $r) $p->prepare("INSERT INTO catalog_category_entity_int (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)")->execute([$r['a'], $r['s'], $r['e'], $r['v']]);
    foreach ($j['przyp'] as $r) $p->prepare("DELETE FROM catalog_category_product WHERE category_id=? AND product_id=?")->execute($r);
    rename($f, "$f.cofniete"); exit("Cofnieto: adresow " . count($j['adresy']) . ", ustawien kategorii " . count($j['int']) . ", przypisan " . count($j['przyp']) . "\n");
}
$kn = []; foreach ($p->query("SELECT c.entity_id, c.path, c.level, v.value FROM catalog_category_entity c JOIN catalog_category_entity_varchar v ON v.entity_id=c.entity_id AND v.attribute_id=$NC AND v.store_id=0") as $r) $kn[$r['entity_id']] = $r;
$korzen = []; foreach ($kn as $id => $r) if (preg_match('~hefra~iu', $r['value']) || ((int)$r['level'] === 2 && preg_match('~sztućce stalowe|sztucce stalowe~iu', $r['value']))) $korzen[] = $id;
$zbior = []; foreach ($kn as $id => $r) foreach ($korzen as $k) if ($id == $k || strpos($r['path'] . '/', "/$k/") !== false) $zbior[$id] = $id;
$katSciezka = []; foreach ($p->query("SELECT entity_id, store_id, request_path FROM url_rewrite WHERE entity_type='category' AND redirect_type=0 AND store_id IN (" . implode(',', $STORES) . ")") as $r) $katSciezka[$r['entity_id']][$r['store_id']] = $r['request_path'];
// cel dla kazdej kategorii: wg nazwy jej i przodkow (od najblizszej)
$celK = [];
foreach ($zbior as $id) {
    $lancuch = array_reverse(array_slice(explode('/', $kn[$id]['path']), 2)); $cel = null;
    foreach ($lancuch as $x) { foreach ($KATCEL as [$w, $k]) if ($k !== 160 && preg_match($w, $kn[$x]['value'] ?? '')) { $cel = $k; break 2; } }
    $celK[$id] = $cel ?? 160;
}
// produkty
$prod = $p->query("SELECT e.entity_id, e.sku, (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) nazwa,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan,
  (SELECT GROUP_CONCAT(category_id) FROM catalog_category_product WHERE product_id=e.entity_id) kat
  FROM catalog_product_entity e JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=$ST AND s.store_id=0 AND s.value=1")->fetchAll(PDO::FETCH_ASSOC);
$przyp = []; $inneW = [];
foreach ($prod as $r) {
    $kats = array_filter(explode(',', (string)$r['kat'])); if (!$kats || !array_intersect($kats, $zbior)) continue;
    if (array_diff($kats, $zbior)) continue; // ma tez zwykla kategorie
    $n = (string)$r['nazwa'];
    $dz = preg_match('~chrzest|dla dzie|dziec|bocian|grzechot|urodzin~iu', $n);
    $posr = preg_match('~posrebrz|posrebrzn|platerow|stal~iu', $n) || array_intersect($kats, array_keys(array_filter($celK, fn($v) => $v === 160)));
    $reg = $dz && !$posr ? $DZIECI : ($posr ? $POSR : $SREB);
    $cel = null; foreach ($reg as [$w, $k]) if (preg_match($w, $n)) { $cel = $k; break; }
    if ($posr && preg_match('~kozio|podstawk.*sztuć|podstawk.*sztuc~iu', $n)) $cel = 160; // posrebrzane dodatki do sztuccow -> Sztucce posrebrzane
    if ((float)$r['stan'] > 0) $przyp[] = ['id' => (int)$r['entity_id'], 'sku' => $r['sku'], 'n' => $n, 'cel' => $cel];
    else $inneW[] = $r['sku'];
}
echo "Kategorie Hefry i 'Sztucce stalowe' (z podkategoriami): " . count($zbior) . "\n\n== Krok 1: produkty na stanie tylko w kategoriach Hefry -> dostana kategorie: " . count($przyp) . "\n";
foreach ($przyp as $r) echo "   {$r['sku']} | " . mb_substr($r['n'], 0, 50) . " -> {$r['cel']} " . ($kn[$r['cel']]['value'] ?? '?') . "\n";
if ($inneW) echo "   (wlaczone bez stanu tylko w kategoriach Hefry - zostaja bez zmian: " . count($inneW) . ")\n";
echo "\n== Krok 2 i 3: kategorie do wylaczenia i przekierowania:\n";
foreach ($zbior as $id) echo "   $id " . str_pad(mb_substr($kn[$id]['value'], 0, 38), 38) . " -> {$celK[$id]} " . ($kn[$celK[$id]]['value'] ?? '?') . " | /" . ($katSciezka[$celK[$id]][1] ?? 'BRAK ADRESU!') . "\n";
$adr = $p->query("SELECT * FROM url_rewrite WHERE entity_type='category' AND store_id IN (" . implode(',', $STORES) . ") AND entity_id IN (" . implode(',', $zbior) . ")")->fetchAll(PDO::FETCH_ASSOC);
echo "\nAdresow kategorii (PL i EN) do zamiany na 301: " . count($adr) . "\n";
if ($tryb !== 'tak') exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
$kopia = ['adresy' => [], 'int' => [], 'przyp' => []];
$p->beginTransaction();
$iP = $p->prepare("INSERT IGNORE INTO catalog_category_product (category_id, product_id, position) VALUES (?,?,0)");
foreach ($przyp as $r) if ($r['cel']) { $iP->execute([$r['cel'], $r['id']]); if ($iP->rowCount()) $kopia['przyp'][] = [$r['cel'], $r['id']]; }
$ids = implode(',', $zbior);
foreach ($p->query("SELECT attribute_id a, store_id s, entity_id e, value v FROM catalog_category_entity_int WHERE attribute_id IN ($AC,$IM) AND entity_id IN ($ids)", PDO::FETCH_ASSOC) as $r) $kopia['int'][] = $r;
$ins = $p->prepare("INSERT INTO catalog_category_entity_int (attribute_id, store_id, entity_id, value) VALUES (?,0,?,0) ON DUPLICATE KEY UPDATE value=0");
foreach ($zbior as $id) { $ins->execute([$AC, $id]); $ins->execute([$IM, $id]); }
$p->exec("UPDATE catalog_category_entity_int SET value=0 WHERE attribute_id IN ($AC,$IM) AND entity_id IN ($ids)");
$uA = $p->prepare("UPDATE url_rewrite SET entity_type='custom', entity_id=0, redirect_type=301, target_path=?, metadata=NULL, description='hefra kategoria 301' WHERE url_rewrite_id=?");
foreach ($adr as $u) { $t = $katSciezka[$celK[$u['entity_id']]][$u['store_id']] ?? null; if (!$t) continue; $kopia['adresy'][] = $u; $uA->execute([$t, $u['url_rewrite_id']]); }
$p->commit();
$f = "$priv/hefra-kategorie-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($kopia, JSON_UNESCAPED_UNICODE));
echo "\nZAPISANO: przypisano " . count($kopia['przyp']) . " produktow, wylaczono " . count($zbior) . " kategorii, przekierowano " . count($kopia['adresy']) . " adresow. Kopia: " . basename($f) . "\n";
