<?php
// odswiez-produkty.php - czysci z Varnisha i pamieci Magento TYLKO strony wybranych produktow (tagi cat_p_ID,
// ta sama droga co zapis produktu w panelu: http_cache_hosts) i zapisuje liste ich adresow do rozgrzania.
// Produkty: te, ktore maja w galerii podany plik (domyslnie zdjecia z kolczyki-zdjecia.php).
// Uruchamiane w public_html sklepu:
//   php ../private_html/odswiez-produkty.php          -> podglad: ile produktow, przykladowe adresy (NIC NIE ZMIENIA)
//   php ../private_html/odswiez-produkty.php tak      -> czyszczenie tagow + plik ../private_html/odswiez-adresy.txt
$tak = ($argv[1] ?? '') === 'tak';
$pliki = ['/d/e/dedykacje-do-grawerowania-zlota-tabliczka.jpg', '/d/e/dedykacje-do-grawerowania-biale-zloto-tabliczka.jpg'];
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (empty($e['http_cache_hosts'])) exit("STOP: brak http_cache_hosts w env.php - Magento nie wysle czyszczenia do Varnisha\n");
$kol = $p->query("SHOW COLUMNS FROM {$x}catalog_product_entity_media_gallery_value_to_entity LIKE 'row_id'")->fetch() ? 'row_id' : 'entity_id';
$in = implode(',', array_map([$p, 'quote'], $pliki));
$ids = $p->query("SELECT DISTINCT e.entity_id FROM {$x}catalog_product_entity_media_gallery g
    JOIN {$x}catalog_product_entity_media_gallery_value_to_entity t ON t.value_id=g.value_id
    JOIN {$x}catalog_product_entity e ON e.$kol=t.$kol WHERE g.value IN ($in)")->fetchAll(PDO::FETCH_COLUMN);
$store = (int)$p->query("SELECT store_id FROM {$x}store WHERE store_id>0 AND is_active=1 ORDER BY store_id LIMIT 1")->fetchColumn();
$base = rtrim((string)$p->query("SELECT value FROM {$x}core_config_data WHERE path='web/secure/base_url' AND scope='default' LIMIT 1")->fetchColumn(), '/') . '/';
$adresy = [];
foreach (array_chunk($ids, 500) as $ch) {
    $q = $p->query("SELECT entity_id, request_path FROM {$x}url_rewrite WHERE entity_type='product' AND redirect_type=0 AND store_id=$store AND metadata IS NULL AND entity_id IN (" . implode(',', array_map('intval', $ch)) . ")");
    foreach ($q as $r) $adresy[$r['entity_id']] = $base . $r['request_path'];
}
echo "Produktow do odswiezenia: " . count($ids) . " | adresow stron: " . count($adresy) . " | sklep (store) $store | cel czyszczenia: " . json_encode($e['http_cache_hosts']) . "\n";
foreach (array_slice($adresy, 0, 3) as $u) echo "  np. $u\n";
if (!$tak) exit("\nPodglad - nic nie zmieniono. Czyszczenie: dopisz tak\n");

require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$tagi = array_map(fn($id) => 'cat_p_' . (int)$id, $ids);
$purge = $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class); $cache = $om->get(\Magento\Framework\App\CacheInterface::class);
$ok = 0;
foreach (array_chunk($tagi, 100) as $ch) { if ($purge->sendPurgeRequest($ch)) $ok += count($ch); $cache->clean($ch); usleep(200000); }
$f = dirname(getcwd()) . '/private_html/odswiez-adresy.txt'; file_put_contents($f, implode("\n", $adresy) . "\n");
echo "Wyczyszczono tagi: $ok z " . count($tagi) . "\nLista adresow do rozgrzania: $f\n";
