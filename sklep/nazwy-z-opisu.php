<?php
// nazwy-z-opisu.php - superpromocja: dla produktow z nic nie mowiaca nazwa ("Zlota Przywieszka Inna", "Akcesoria"...) lub nazwa innego rodzaju
// niz opis - proponuje nowa nazwe z naglowka/pierwszego zdania opisu + kod produktu. Zmienia TYLKO nazwe (adres strony zostaje).
//   php ../private_html/nazwy-z-opisu.php lista=super-nazwy        -> podglad: stara -> nowa nazwa (NIC NIE ZMIENIA)
//   php ../private_html/nazwy-z-opisu.php lista=super-nazwy tak    -> zapis + kopia JSON
//   php ../private_html/nazwy-z-opisu.php cofnij                   -> przywraca
//   pomin=ROD-1,ROD-2   -> pomija wskazane produkty
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-','„'=>'"','”'=>'"']));
$raw = implode(' ', array_slice($argv, 1));
$tak = preg_match('~\btak\b~', $raw); $cofnij = preg_match('~\bcofnij\b~', $raw); $kat = __DIR__;
$pomin = preg_match('~pomin=([A-Za-z0-9,._-]+)~', $raw, $m) ? explode(',', $m[1]) : [];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$NM = $a('name'); $DS = $a('description');
if ($cofnij) {
    $pl = glob("$kat/nazwy-z-opisu-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $k = json_decode(file_get_contents($pl[0]), true);
    foreach ($k as $r) $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE value_id=?")->execute([$r['v'], $r['id']]);
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique(array_column($k, 'e')); echo "Przywrocono " . count($k) . " nazw\n"; goto koniec;
}
if (!preg_match('~lista=([a-z0-9-]+)~', $raw, $m)) exit("Podaj lista=...\n");
$l = @file_get_contents('https://raw.githubusercontent.com/grabek99-cmd/patery-blog/main/sklep/listy/' . $m[1] . '.txt'); if (!$l) exit("Nie moge pobrac listy\n");
$skus = array_diff(array_filter(array_map('trim', explode(',', $l))), $pomin);
$zm = []; $pok = [];
foreach ($skus as $s) {
    $e = (int)$p->query("SELECT entity_id FROM catalog_product_entity WHERE TRIM(sku)=" . $p->quote($s))->fetchColumn(); if (!$e) continue;
    $nazwa = $p->query("SELECT value FROM catalog_product_entity_varchar WHERE entity_id=$e AND attribute_id=$NM AND store_id=0")->fetchColumn();
    $opis = (string)$p->query("SELECT value FROM catalog_product_entity_text WHERE entity_id=$e AND attribute_id=$DS AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1")->fetchColumn();
    // naglowek: pierwszy h1-h4/strong/b/p z trescia
    $glowa = '';
    if (preg_match_all('~<(h[1-4]|strong|b|p)\b[^>]*>(.*?)</\1>~is', $opis, $mm)) foreach ($mm[2] as $x) { $x = trim(html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_HTML5, 'UTF-8')); if (mb_strlen($x) >= 8) { $glowa = $x; break; } }
    if ($glowa === '') { $t = trim(strip_tags($opis)); $glowa = preg_split('~[.!\n]~u', $t)[0] ?? ''; }
    $glowa = trim(preg_replace(['~\b(ren|rod)[- ]?\d+\b~iu', '~\s*(ze złota próby 585|ze złota 585|próby 585|złoto 585)\s*~iu', '~\s+~u'], ['', ' ', ' '], $glowa), " .,:;-");
    if (mb_strlen($glowa) > 70) { $glowa = mb_substr($glowa, 0, 70); $glowa = preg_replace('~\s+\S*$~u', '', $glowa) ?: $glowa; }
    if (mb_strlen($glowa) < 8) { $pok[] = "  $s: POMINIETO (brak naglowka w opisie) | $nazwa"; continue; }
    $kod = preg_match('~\b((ren|rod)[- ]?\d+)\b~iu', $nazwa, $k) ? $k[1] : $s;
    $nowa = mb_strtoupper(mb_substr($glowa, 0, 1)) . mb_substr($glowa, 1) . (preg_match('~złot~iu', $glowa) ? '' : ' ze złota 585') . ' ' . $kod;
    $pok[] = "  $s: \"$nazwa\"\n        -> \"$nowa\"";
    foreach ($p->query("SELECT value_id, value FROM catalog_product_entity_varchar WHERE entity_id=$e AND attribute_id=$NM AND store_id IN (0,1)", PDO::FETCH_ASSOC) as $v) $zm[] = ['id' => (int)$v['value_id'], 'e' => $e, 'v' => $v['value'], 'n' => $nowa];
}
echo implode("\n", $pok) . "\n\nNazw do zmiany: " . count(array_unique(array_column($zm, 'e'))) . "\n";
if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis: dopisz tak (bledne mozna pominac: pomin=ROD-1,ROD-2)\n");
file_put_contents("$kat/nazwy-z-opisu-" . date('Ymd-His') . ".json", json_encode(array_map(fn($r) => ['id' => $r['id'], 'e' => $r['e'], 'v' => $r['v']], $zm), JSON_UNESCAPED_UNICODE));
foreach ($zm as $r) $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE value_id=?")->execute([$r['n'], $r['id']]);
$ids = array_unique(array_column($zm, 'e')); echo "Zapisano " . count($ids) . " nazw\n";
koniec:
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
try { $om->get(\Magento\Framework\Indexer\IndexerRegistry::class)->get('catalogsearch_fulltext')->reindexList(array_values($ids)); } catch (\Throwable $e) {}
$tagi = array_map(fn($i) => 'cat_p_' . (int)$i, array_values($ids)); try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($tagi); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($tagi); } catch (\Throwable $e) {}
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
