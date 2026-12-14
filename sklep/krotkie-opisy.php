<?php
// krotkie-opisy.php - superpromocja: poprawia KROTKI OPIS (short_description, tekst pod nazwa przy cenie), gdy mowi o innym rodzaju
// bizuterii niz produkt (np. kolczyki z "Zlote sygnety"). Nowy tekst = nazwa kategorii produktu tego samego rodzaju (np. "Zlote kolczyki wiszace"),
// a gdy takiej nie ma - ogolne "Zlote kolczyki". Dopisek "Jest to najnizsza cena z ostatnich 30 dni" (Omnibus) ZOSTAJE.
//   php ../private_html/krotkie-opisy.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/krotkie-opisy.php tak      -> zapis + kopia JSON + odswiezenie stron
//   php ../private_html/krotkie-opisy.php cofnij   -> przywraca
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']));
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true); $kat = __DIR__;
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$SD = $a('short_description'); $NM = $a('name'); $ST = $a('status');
$KN = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=3")->fetchColumn();
if ($cofnij) {
    $pl = glob("$kat/krotkie-opisy-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $kop = json_decode(file_get_contents($pl[0]), true); $u = $p->prepare("UPDATE catalog_product_entity_text SET value=? WHERE value_id=?");
    foreach ($kop as $r) $u->execute([$r['v'], $r['id']]);
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique(array_column($kop, 'e')); echo "Przywrocono " . count($kop) . " krotkich opisow\n"; goto koniec;
}
$TYP = [ // klucz => [wzorzec, ogolny tekst]
 'obraczka' => ['obrącz', 'Złote obrączki'], 'sygnet' => ['sygnet', 'Złote sygnety'], 'pierscionek' => ['pierścion', 'Złote pierścionki'],
 'kolczyki' => ['kolczyk', 'Złote kolczyki'], 'lancuszek' => ['łańcusz', 'Złote łańcuszki'], 'bransoletka' => ['bransolet', 'Złote bransoletki'],
 'naszyjnik' => ['naszyjnik|kolia', 'Złote naszyjniki'], 'medalik' => ['medalik', 'Złote medaliki'], 'krzyzyk' => ['krzyż', 'Złote krzyżyki'],
 'zawieszka' => ['zawiesz|przywiesz|wisior|literk|charms', 'Złote zawieszki'], 'broszka' => ['brosz', 'Złote broszki'], 'spinki' => ['spink', 'Złote spinki do mankietów'],
 'zegarek' => ['zegar', 'Złote zegarki'],
];
$bezOmni = function ($h) {
    $h = preg_replace('~<(p|div|span|strong|b)[^>]*>\s*(?:<[^>]+>\s*)*Jest to najni(ż|z)sza cena z ostatnich 30 dni\.?\s*(?:</[^>]+>\s*)*</\1>~iu', '', $h);
    $h = preg_replace('~(<br\s*/?>|\|)?\s*Jest to najni(ż|z)sza cena z ostatnich 30 dni\.?~iu', '', $h);
    return trim(preg_replace('~(<br\s*/?>\s*)+$~i', '', trim($h)));
};
$jaki = function ($t) use ($TYP) { foreach ($TYP as $k => [$w, $_]) if (preg_match("~$w~iu", $t)) return $k; return null; };
$rows = $p->query("SELECT e.entity_id id, TRIM(e.sku) sku,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$NM AND store_id=0) nazwa,
  GROUP_CONCAT(DISTINCT cv.value SEPARATOR '|') kategorie
  FROM catalog_product_entity e
  LEFT JOIN catalog_category_product cp ON cp.product_id=e.entity_id
  LEFT JOIN catalog_category_entity_varchar cv ON cv.entity_id=cp.category_id AND cv.attribute_id=$KN AND cv.store_id=0
  WHERE (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$ST AND store_id=0)=1
  GROUP BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$zm = []; $stat = []; $przyk = []; $pk = []; $stat_omni = 0; $stat_pomyl = 0;
$sd = $p->prepare("SELECT value_id, store_id, value FROM catalog_product_entity_text WHERE attribute_id=$SD AND entity_id=? AND store_id IN (0,1)");
foreach ($rows as $r) {
    $tp = $jaki((string)$r['nazwa']);
    $sd->execute([$r['id']]);
    foreach ($sd->fetchAll(PDO::FETCH_ASSOC) as $v) {
        $txt = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' | ', (string)$v['value'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $h0 = (string)$v['value']; $omni = stripos($txt, 'najniższa cena z ostatnich 30') !== false || stripos($txt, 'najnizsza cena z ostatnich 30') !== false;
        $etykieta = trim(explode('|', $txt)[0]);
        $pomyl = false;
        do {
        if (!$tp) break;
        if ($etykieta === '' || stripos($etykieta, 'najniższa cena') !== false) break;
        $tsd = $jaki($etykieta);
        if (!$tsd || $tsd === $tp) break;                       // brak rodzaju w opisie lub zgodny - zostawiamy
        if (preg_match('~' . $TYP[$tp][0] . '~iu', $etykieta)) break; // opis wymienia tez wlasciwy rodzaj (np. "pierscionki i obraczki")
        if ($tp === 'sygnet' && $tsd === 'pierscionek') break;    // sygnet to tez pierscionek
        $kandydaci = array_filter(explode('|', (string)$r['kategorie']), fn($k) => preg_match('~' . $TYP[$tp][0] . '~iu', $k));
        usort($kandydaci, fn($x, $y) => mb_strlen($y) <=> mb_strlen($x));
        $nowa = $kandydaci ? reset($kandydaci) : $TYP[$tp][1];
        $nowa = trim(preg_replace('~\s+(inne|pozostałe)$~iu', '', $nowa));
        if (!preg_match('~^złot~iu', $nowa) && preg_match('~^(pierścion|kolczyk|łańcusz|bransolet|naszyjnik|medalik|krzyż|zawiesz|sygnet|obrącz)~iu', $nowa)) $nowa = 'Złote ' . mb_strtolower($nowa);
        $h = (string)$v['value'];
        $nh = str_replace($etykieta, htmlspecialchars($nowa, ENT_NOQUOTES), $h, $ile);
        if (!$ile) { $enc = htmlentities($etykieta, ENT_NOQUOTES | ENT_HTML5, 'UTF-8'); $nh = str_replace($enc, htmlspecialchars($nowa, ENT_NOQUOTES), $h, $ile); }
        if (!$ile) { $nh = '<p>' . htmlspecialchars($nowa, ENT_NOQUOTES) . '</p>'; }
        $h0 = $nh; $pomyl = true;
        $k = "$tp <- $tsd"; $stat[$k] = ($stat[$k] ?? 0) + 1;
        $pk[$k] = ($pk[$k] ?? 0) + 1; if ($pk[$k] <= 2 && count($przyk) < 24) $przyk[] = "{$r['sku']} | " . mb_substr($r['nazwa'], 0, 45) . " | \"$etykieta\" -> \"$nowa\"";
        } while (false);
        if ($omni) { $h0 = $bezOmni($h0); $stat_omni++; }
        if ($h0 !== (string)$v['value']) { $zm[] = ['id' => (int)$v['value_id'], 'e' => (int)$r['id'], 'v' => (string)$v['value'], 'n' => $h0]; if ($pomyl) $stat_pomyl++; }
    }
}
echo "Krotkich opisow do zmiany: " . count($zm) . " | pomylony rodzaj: $stat_pomyl | usuniety dopisek o najnizszej cenie z 30 dni: $stat_omni\n";
$pusty = count(array_filter($zm, fn($r) => trim(strip_tags($r['n'])) === '')); echo "Krotkich opisow, ktore po usunieciu dopisku beda puste: $pusty\n";
arsort($stat); foreach (array_slice($stat, 0, 12, true) as $k => $n) echo "  $n x  rodzaj produktu: $k (w krotkim opisie)\n";
echo "\nPrzyklady:\n  " . implode("\n  ", $przyk) . "\n";
if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
file_put_contents("$kat/krotkie-opisy-" . date('Ymd-His') . ".json", json_encode(array_map(fn($r) => ['id' => $r['id'], 'e' => $r['e'], 'v' => $r['v']], $zm), JSON_UNESCAPED_UNICODE));
$u = $p->prepare("UPDATE catalog_product_entity_text SET value=? WHERE value_id=?"); foreach ($zm as $r) $u->execute([$r['n'], $r['id']]);
$ids = array_unique(array_column($zm, 'e')); echo "Zapisano " . count($zm) . " krotkich opisow\n";
koniec:
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
foreach (array_chunk(array_map(fn($i) => 'cat_p_' . (int)$i, array_values($ids)), 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) {} usleep(200000); }
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
