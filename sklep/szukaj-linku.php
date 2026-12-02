<?php
// szukaj-linku.php - szuka w bazie sklepu, gdzie wystepuje podany tekst (np. zly link). NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/szukaj-linku.php 'TEKST' ['TEKST2' ...]
// Przeszukuje: bloki i strony CMS, opisy produktow i kategorii (wszystkie atrybuty tekstowe), url_rewrite, konfiguracje.
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$t = function ($n) use ($d) { return ($d['table_prefix'] ?? '') . $n; };
$attr = $p->query("SELECT attribute_id, attribute_code FROM " . $t('eav_attribute'))->fetchAll(PDO::FETCH_KEY_PAIR);
foreach (array_slice($argv, 1) as $s) {
    echo "=== szukam: $s\n"; $like = '%' . $s . '%'; $n = 0;
    $zap = [
        'cms_block' => "SELECT block_id, identifier, title FROM " . $t('cms_block') . " WHERE content LIKE ?",
        'cms_page' => "SELECT page_id, identifier, title FROM " . $t('cms_page') . " WHERE content LIKE ?",
        'produkt (text)' => "SELECT v.entity_id, e.sku, v.store_id, v.attribute_id FROM " . $t('catalog_product_entity_text') . " v JOIN " . $t('catalog_product_entity') . " e ON e.entity_id=v.entity_id WHERE v.value LIKE ?",
        'produkt (varchar)' => "SELECT v.entity_id, e.sku, v.store_id, v.attribute_id FROM " . $t('catalog_product_entity_varchar') . " v JOIN " . $t('catalog_product_entity') . " e ON e.entity_id=v.entity_id WHERE v.value LIKE ?",
        'kategoria (text)' => "SELECT entity_id, store_id, attribute_id FROM " . $t('catalog_category_entity_text') . " WHERE value LIKE ?",
        'url_rewrite' => "SELECT url_rewrite_id, store_id, entity_type, entity_id, request_path, target_path, redirect_type FROM " . $t('url_rewrite') . " WHERE request_path LIKE ? OR target_path LIKE ?",
        'konfiguracja' => "SELECT scope, scope_id, path FROM " . $t('core_config_data') . " WHERE value LIKE ?",
    ];
    foreach ($zap as $gdzie => $sql) {
        $q = $p->prepare($sql); $q->execute(substr_count($sql, '?') == 2 ? [$like, $like] : [$like]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset($r['attribute_id'])) { $r['atrybut'] = $attr[$r['attribute_id']] ?? $r['attribute_id']; unset($r['attribute_id']); }
            echo "  [$gdzie] " . json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"; $n++;
        }
    }
    echo $n ? "  razem: $n\n" : "  nie znaleziono w bazie sklepu\n";
}
