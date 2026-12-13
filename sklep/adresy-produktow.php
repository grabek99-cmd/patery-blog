<?php
// adresy-produktow.php - tworzy brakujace przyjazne adresy URL (url_rewrite) dla wlaczonych, widocznych produktow na stanie.
// Robi to samo co "Zapisz" w panelu, ale hurtem (generator adresow Magento).
// Uruchamiane w public_html:
//   php ../private_html/adresy-produktow.php          -> podglad (nic nie zmienia)
//   php ../private_html/adresy-produktow.php tak      -> tworzy adresy
//   php ../private_html/adresy-produktow.php cofnij   -> usuwa adresy utworzone ostatnim zapisem
$arg = array_slice($argv, 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$id = function ($k) use ($p) { return (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(); };
$UK = $id('url_key'); $dir = dirname(__FILE__);

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/adresy-produktow-*.json"); sort($pl);
    if (!$pl) exit("Brak pliku z kopia - nie ma czego cofac.\n");
    $f = end($pl); $k = json_decode(file_get_contents($f), true); $n = 0;
    if ($k['rewrite_ids']) $n = $p->exec("DELETE FROM url_rewrite WHERE url_rewrite_id IN (" . implode(',', array_map('intval', $k['rewrite_ids'])) . ")");
    $u = $p->prepare("UPDATE catalog_product_entity_varchar SET value=? WHERE entity_id=? AND attribute_id=$UK AND store_id=0");
    foreach ($k['url_key'] as $eid => $stary) { if ($stary === null) $p->exec("DELETE FROM catalog_product_entity_varchar WHERE entity_id=" . (int)$eid . " AND attribute_id=$UK AND store_id=0"); else $u->execute([$stary, $eid]); }
    foreach ($k['url_key_sklepy'] ?? [] as $w) { $kol = array_keys($w); $p->prepare("INSERT IGNORE INTO catalog_product_entity_varchar (" . implode(',', $kol) . ") VALUES (" . rtrim(str_repeat('?,', count($kol)), ',') . ")")->execute(array_values($w)); }
    foreach ($k['stare_wpisy'] ?? [] as $w) { $kol = array_keys($w); $p->prepare("INSERT IGNORE INTO url_rewrite (" . implode(',', $kol) . ") VALUES (" . rtrim(str_repeat('?,', count($kol)), ',') . ")")->execute(array_values($w)); }
    rename($f, $f . '.cofniete');
    exit("Usunieto $n adresow z " . basename($f) . "\n");
}

$sufiks = $p->query("SELECT value FROM core_config_data WHERE path='catalog/seo/product_url_suffix' AND scope_id=0")->fetchColumn();
if ($sufiks === false) $sufiks = '.html';
$sql = "SELECT e.entity_id, e.sku,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=" . $id('name') . " AND store_id=0) nazwa,
  (SELECT value FROM catalog_product_entity_varchar WHERE entity_id=e.entity_id AND attribute_id=$UK AND store_id=0) url_key,
  (SELECT COALESCE(SUM(quantity),0) FROM inventory_source_item i WHERE i.sku=e.sku AND i.status=1) stan
  FROM catalog_product_entity e
  JOIN catalog_product_entity_int st ON st.entity_id=e.entity_id AND st.attribute_id=" . $id('status') . " AND st.store_id=0 AND st.value=1
  JOIN catalog_product_entity_int vi ON vi.entity_id=e.entity_id AND vi.attribute_id=" . $id('visibility') . " AND vi.store_id=0 AND vi.value>1
  WHERE NOT EXISTS (SELECT 1 FROM url_rewrite u WHERE u.entity_type='product' AND u.entity_id=e.entity_id AND u.redirect_type=0)";
$zajety = $p->prepare("SELECT entity_type, entity_id FROM url_rewrite WHERE request_path=? LIMIT 1");
$tl = ['ą'=>'a','Ą'=>'a','Ł'=>'l','Ś'=>'s','Ż'=>'z','Ź'=>'z','Ó'=>'o','Ć'=>'c','Ę'=>'e','Ń'=>'n','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z'];
$slug = fn($t) => trim(preg_replace('~[^a-z0-9]+~', '-', strtr(mb_strtolower($t), $tl)), '-');
$lista = []; $uzyte = [];
foreach ($p->query($sql, PDO::FETCH_ASSOC) as $r) {
    if ((float)$r['stan'] <= 0) continue;
    $stary = $r['url_key'];
    // nowy klucz z nazwy, male litery, bez polskich znakow; numer SKU dopisany, jesli nie ma go w nazwie
    $klucz = $slug($r['nazwa']); $nr = preg_replace('~\D~', '', $r['sku']);
    if ($nr === '' || strpos($klucz, $nr) === false) $klucz .= '-' . $slug($r['sku']);
    $wolny = function ($k) use ($zajety, $r, &$uzyte, $sufiks) {
        if (isset($uzyte[$k])) return false;
        $zajety->execute([$k . $sufiks]); $z = $zajety->fetch(PDO::FETCH_ASSOC);
        return !$z || ($z['entity_type'] === 'product' && (int)$z['entity_id'] === (int)$r['entity_id']);
    };
    if (!$wolny($klucz)) $klucz .= '-' . $r['entity_id'];
    $uzyte[$klucz] = 1;
    $powod = $stary === $klucz ? '' : '   (bylo: ' . ($stary ?: 'brak') . ')';
    $lista[] = ['id' => (int)$r['entity_id'], 'sku' => $r['sku'], 'stary' => $stary, 'klucz' => $klucz, 'powod' => $powod];
}
echo "Produktow na stanie bez adresu: " . count($lista) . "\n\n";
foreach ($lista as $r) echo "   {$r['sku']} -> /{$r['klucz']}$sufiks{$r['powod']}\n";
if (!in_array('tak', $arg)) exit("\nTo byl PODGLAD - nic nie zmieniono.\n");
if (!$lista) exit("\nNic do zmiany.\n");

require 'app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
$repo = $om->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
$gen = $om->get(\Magento\CatalogUrlRewrite\Model\ProductUrlRewriteGenerator::class);
$persist = $om->get(\Magento\UrlRewrite\Model\UrlPersistInterface::class);
$przed = (int)$p->query("SELECT COALESCE(MAX(url_rewrite_id),0) FROM url_rewrite")->fetchColumn();
$ids = implode(',', array_column($lista, 'id'));
$kopia = ['url_key' => [], 'rewrite_ids' => [], 'url_key_sklepy' => $p->query("SELECT * FROM catalog_product_entity_varchar WHERE attribute_id=$UK AND store_id>0 AND entity_id IN ($ids)")->fetchAll(PDO::FETCH_ASSOC), 'stare_wpisy' => $p->query("SELECT * FROM url_rewrite WHERE entity_type='product' AND entity_id IN ($ids)")->fetchAll(PDO::FETCH_ASSOC)]; $ok = 0; $bledy = [];
$p->exec("DELETE FROM catalog_product_entity_varchar WHERE attribute_id=$UK AND store_id>0 AND entity_id IN ($ids)"); // klucze z poziomu sklepu - jeden wspolny
$uk = $p->prepare("INSERT INTO catalog_product_entity_varchar (attribute_id, store_id, entity_id, value) VALUES ($UK, 0, ?, ?) ON DUPLICATE KEY UPDATE value=VALUES(value)");
foreach ($lista as $r) {
    try {
        if ($r['klucz'] !== $r['stary']) { $kopia['url_key'][$r['id']] = $r['stary']; $uk->execute([$r['id'], $r['klucz']]); }
        $prod = $repo->getById($r['id'], false, 0, true);
        $prod->setStoreId(0);
        $persist->replace($gen->generate($prod));
        $ok++;
    } catch (\Throwable $e) { $bledy[] = "{$r['sku']}: " . $e->getMessage(); }
}
$kopia['rewrite_ids'] = array_map('intval', $p->query("SELECT url_rewrite_id FROM url_rewrite WHERE url_rewrite_id>$przed AND entity_type='product' AND entity_id IN (" . implode(',', array_column($lista, 'id')) . ")")->fetchAll(PDO::FETCH_COLUMN));
$f = "$dir/adresy-produktow-" . date('Ymd-His') . '.json';
file_put_contents($f, json_encode($kopia, JSON_PRETTY_PRINT));
echo "\nUTWORZONO adresy dla $ok produktow (" . count($kopia['rewrite_ids']) . " wpisow). Kopia: " . basename($f) . "\n";
if ($bledy) echo "Bledy (" . count($bledy) . "):\n   " . implode("\n   ", $bledy) . "\n";
