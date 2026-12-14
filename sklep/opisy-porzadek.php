<?php
// opisy-porzadek.php - patery: porzadki w kodzie opisow produktow (pole description, wszystkie widoki sklepu). TRESC (slowa) BEZ ZMIAN.
//  - <h1> w opisie -> <h2> (na stronie produktu ma byc jeden H1 = nazwa)
//  - usuwa wpisane na sztywno: <font>, style z font-family / font-size / color / background / line-height / mso-*
//  - usuwa puste akapity i znaczniki (same spacje, &nbsp;, <br>)
//  - opisy z Page Buildera sa POMIJANE
//   php ../private_html/opisy-porzadek.php          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/opisy-porzadek.php tak      -> zapis + kopia JSON + odswiezenie stron produktow
//   php ../private_html/opisy-porzadek.php cofnij   -> przywraca poprzednie opisy
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']));
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$kat = __DIR__;
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$DS = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='description' AND entity_type_id=4")->fetchColumn();

$USUN = ['font-family', 'font-size', 'color', 'background', 'background-color', 'line-height', 'font-variant', 'letter-spacing', 'text-indent', 'white-space'];
$usuniete = [];
$styl = function ($m) use ($USUN, &$usuniete) {
    $zost = [];
    foreach (explode(';', html_entity_decode($m[2], ENT_QUOTES)) as $d) {
        $d = trim($d); if ($d === '' || strpos($d, ':') === false) continue;
        $prop = strtolower(trim(explode(':', $d, 2)[0]));
        if (in_array($prop, $USUN, true) || strpos($prop, 'mso-') === 0 || strpos($prop, '-webkit-') === 0) { $w = trim(explode(':', $d, 2)[1]); $usuniete["$prop: $w"] = ($usuniete["$prop: $w"] ?? 0) + 1; continue; }
        $zost[] = $d;
    }
    return $zost ? ' style="' . htmlspecialchars(implode('; ', $zost), ENT_QUOTES) . '"' : '';
};
$licz = ['h1' => 0, 'font' => 0, 'styl' => 0, 'puste' => 0];
$czysc = function ($h) use ($styl, &$licz) {
    $o = $h;
    $n = preg_replace(['~<h1(\s[^>]*)?>~i', '~</h1\s*>~i'], ['<h2$1>', '</h2>'], $h, -1, $k); if ($k) $licz['h1']++; $h = $n;
    $n = preg_replace('~</?font\b[^>]*>~i', '', $h, -1, $k); if ($k) $licz['font']++; $h = $n;
    $n = preg_replace_callback('~\sstyle\s*=\s*(["\'])(.*?)\1~is', $styl, $h); if ($n === null) return $o; if ($n !== $h) $licz['styl']++; $h = $n;
    $h = preg_replace('~<span>\s*</span>~i', '', $h);
    $ile = 0; do { $n = preg_replace('~<(p|strong|b|em|h2|h3|h4)\b[^>]*>(?:\s|&nbsp;|\xC2\xA0|<br\s*/?>)*</\1>~i', '', $h, -1, $k); if ($n === null) break; $h = $n; $ile += $k; } while ($k);
    if ($h === null || $h === '' && $o !== '') return $o; // blad wyrazenia - zostawiamy opis bez zmian
    if ($ile) $licz['puste']++;
    return $h;
};

if ($cofnij) {
    $pl = glob("$kat/opisy-porzadek-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $kop = json_decode(file_get_contents($pl[0]), true); $u = $p->prepare("UPDATE catalog_product_entity_text SET value=? WHERE value_id=?");
    foreach ($kop as $r) $u->execute([$r['v'], $r['id']]);
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique(array_column($kop, 'e')); echo "Przywrocono " . count($kop) . " opisow\n";
} else {
    $zm = []; $pb = 0; $przyk = null; $przyk2 = null;
    foreach ($p->query("SELECT value_id, entity_id, store_id, value FROM catalog_product_entity_text WHERE attribute_id=$DS AND value IS NOT NULL AND value<>''", PDO::FETCH_ASSOC) as $r) {
        if (strpos($r['value'], 'data-content-type=') !== false) { $pb++; continue; }
        $n = $czysc($r['value']);
        if ($n !== $r['value']) {
            $zm[] = ['id' => (int)$r['value_id'], 'e' => (int)$r['entity_id'], 'v' => $r['value'], 'n' => $n];
            if (!$przyk && preg_match('~<h1|font-family~i', $r['value'])) $przyk = [$r['value'], $n];
            if (!$przyk2) $przyk2 = [$r['value'], $n];
        }
    }
    echo "Opisow do uporzadkowania: " . count($zm) . " (produktow: " . count(array_unique(array_column($zm, 'e'))) . ") | pominiete z Page Buildera: $pb\n";
    echo "  H1 -> H2: {$licz['h1']} | usuniete <font>: {$licz['font']} | wyczyszczone style (czcionka/rozmiar/kolor): {$licz['styl']} | usuniete puste akapity: {$licz['puste']}\n";
    $tekst = fn($h) => preg_replace('~[\s\x{00A0}]+~u', '', html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $roz = array_values(array_filter($zm, fn($r) => $tekst($r['v']) !== $tekst($r['n']))); $zmTekst = count($roz);
    echo "Opisow, w ktorych zmienil sie widoczny tekst: $zmTekst (powinno byc 0)\n";
    foreach (array_slice($roz, 0, 3) as $r) { $a = $tekst($r['v']); $b = $tekst($r['n']); $i = 0; while ($i < mb_strlen($a) && mb_substr($a, $i, 1) === mb_substr($b, $i, 1)) $i++;
        echo "  produkt ID {$r['e']}: PRZED ..." . mb_substr($a, max(0, $i - 30), 70) . "\n                    PO    ..." . mb_substr($b, max(0, $i - 30), 70) . "\n"; }
    arsort($usuniete); echo "Najczesciej usuwane style:\n"; foreach (array_slice($usuniete, 0, 12, true) as $k => $v) echo "  $v x  $k\n";
    if (!$przyk) $przyk = $przyk2;
    if ($przyk) { echo "\nPrzyklad PRZED (poczatek kodu):\n  " . mb_substr(preg_replace('~\s+~', ' ', $przyk[0]), 0, 300) . "\nPO:\n  " . mb_substr(preg_replace('~\s+~', ' ', $przyk[1]), 0, 300) . "\n"; }
    if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n");
    if ($zmTekst) exit("Zmienil sie widoczny tekst w $zmTekst opisach - przerywam, napisz do Claude\n");
    file_put_contents("$kat/opisy-porzadek-" . date('Ymd-His') . ".json", json_encode(array_map(fn($r) => ['id' => $r['id'], 'e' => $r['e'], 'v' => $r['v']], $zm), JSON_UNESCAPED_UNICODE));
    $u = $p->prepare("UPDATE catalog_product_entity_text SET value=? WHERE value_id=?");
    foreach ($zm as $r) $u->execute([$r['n'], $r['id']]);
    $ids = array_unique(array_column($zm, 'e')); echo "Zapisano " . count($zm) . " opisow\n";
}
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$tagi = array_map(fn($i) => 'cat_p_' . (int)$i, array_values($ids));
foreach (array_chunk($tagi, 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) {} usleep(200000); }
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
