<?php
// przenies-kategorie.php - przenosi jeden produkt z kategorii do kategorii.
//   php ../private_html/przenies-kategorie.php SKU Z_ID DO_ID
$sku = $argv[1] ?? ''; $z = (int)($argv[2] ?? 0); $do = (int)($argv[3] ?? 0);
if ($sku === '' || !$z || !$do) exit("Uzycie: php ../private_html/przenies-kategorie.php SKU Z_ID DO_ID\n");
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$q = $p->prepare("SELECT entity_id FROM catalog_product_entity WHERE sku=?"); $q->execute([$sku]); $id = (int)$q->fetchColumn();
if (!$id) exit("Brak produktu $sku\n");
$p->prepare("INSERT IGNORE INTO catalog_category_product (category_id, product_id, position) VALUES (?,?,0)")->execute([$do, $id]);
$d = $p->prepare("DELETE FROM catalog_category_product WHERE category_id=? AND product_id=?"); $d->execute([$z, $id]);
echo "$sku: dodano do kategorii $do, usunieto z $z (" . $d->rowCount() . ")\n";
