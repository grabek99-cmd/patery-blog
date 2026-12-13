<?php
// tabliczka-zbadaj.php - TYLKO ODCZYT: jak w sklepie zrobiona jest zakladka "Grawerowana Tabliczka" i opcja (formularz) tabliczki.
// Uruchamiane w public_html: php ../private_html/tabliczka-zbadaj.php
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$db = $c['dbname'];
echo "== Tabele zakladek (easytabs / tabs):\n";
foreach ($p->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='$db' AND TABLE_NAME REGEXP 'easytab|_tab'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
    echo "  $t (" . $p->query("SELECT COUNT(*) FROM `$t`")->fetchColumn() . " wierszy)\n";
    $cols = $p->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($p->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $txt = json_encode($r, JSON_UNESCAPED_UNICODE);
        if (preg_match('~tabliczk|grawer~iu', $txt)) echo "     >> " . mb_substr($txt, 0, 700) . "\n";
    }
}
echo "\n== Bloki CMS z 'Grawerowana Tabliczka':\n";
foreach ($p->query("SELECT block_id, identifier, title, is_active, LENGTH(content) dl FROM cms_block WHERE content LIKE '%Grawerowan%Tabliczk%' OR title LIKE '%abliczk%'") as $r) echo "  ID {$r['block_id']} | {$r['identifier']} | {$r['title']} | aktywny {$r['is_active']} | {$r['dl']} zn.\n";
echo "\n== Atrybuty produktu z 'tabliczk' / 'grawer':\n";
foreach ($p->query("SELECT attribute_id, attribute_code, frontend_label, backend_type, frontend_input FROM eav_attribute WHERE entity_type_id=4 AND (attribute_code LIKE '%tabliczk%' OR attribute_code LIKE '%grawer%' OR frontend_label LIKE '%abliczk%' OR frontend_label LIKE '%rawer%')") as $r) {
    $ile = $p->query("SELECT COUNT(DISTINCT entity_id) FROM catalog_product_entity_{$r['backend_type']} WHERE attribute_id={$r['attribute_id']} AND value IS NOT NULL AND value<>'' AND value<>'0'")->fetchColumn();
    echo "  {$r['attribute_id']} | {$r['attribute_code']} | {$r['frontend_label']} | {$r['frontend_input']} | ustawiony w $ile produktach\n";
}
echo "\n== Opcje (formularze) produktow z 'tabliczk' / 'grawer' w tytule:\n";
foreach ($p->query("SELECT t.title, o.type, COUNT(DISTINCT o.product_id) ile FROM catalog_product_option o JOIN catalog_product_option_title t ON t.option_id=o.option_id AND t.store_id=0 WHERE t.title LIKE '%abliczk%' OR t.title LIKE '%rawer%' OR t.title LIKE '%czcion%' GROUP BY t.title, o.type ORDER BY ile DESC") as $r) echo "  {$r['ile']} prod. | {$r['type']} | {$r['title']}\n";
$NM = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='name'")->fetchColumn();
$ST = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='status'")->fetchColumn();
echo "\n== Wlaczone produkty BEZ opcji tabliczki, wg kategorii najwyzszego poziomu (pierwsze 25):\n";
$q = "SELECT cv.value kat, COUNT(DISTINCT e.entity_id) ile FROM catalog_product_entity e
  JOIN catalog_product_entity_int s ON s.entity_id=e.entity_id AND s.attribute_id=$ST AND s.store_id=0 AND s.value=1
  JOIN catalog_category_product cp ON cp.product_id=e.entity_id
  JOIN catalog_category_entity ce ON ce.entity_id=cp.category_id AND ce.level=2
  JOIN catalog_category_entity_varchar cv ON cv.entity_id=ce.entity_id AND cv.store_id=0 AND cv.attribute_id=(SELECT attribute_id FROM eav_attribute WHERE entity_type_id=3 AND attribute_code='name')
  WHERE NOT EXISTS (SELECT 1 FROM catalog_product_option o JOIN catalog_product_option_title t ON t.option_id=o.option_id WHERE o.product_id=e.entity_id AND (t.title LIKE '%abliczk%' OR t.title LIKE '%rawer%'))
  GROUP BY cv.value ORDER BY ile DESC LIMIT 25";
foreach ($p->query($q) as $r) echo "  {$r['ile']} | {$r['kat']}\n";
