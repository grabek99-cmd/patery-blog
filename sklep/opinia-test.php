<?php
// opinia-test.php - TEST systemu opinii (patery). Dodaje JEDNA opinie testowa "TEST" (status: oczekujaca, niewidoczna)
// przy WYLACZONYM produkcie, zeby sprawdzic zapis i oceny. Potem ja usuwa.
//   php ../private_html/opinia-test.php            -> podglad: wybrany wylaczony produkt i istniejace opinie testowe
//   php ../private_html/opinia-test.php tak        -> dodaje opinie testowa
//   php ../private_html/opinia-test.php usun       -> usuwa wszystkie opinie testowe (nick TEST, tytul TEST)
//   sku=ABC   -> inny wylaczony produkt
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$raw = implode(' ', array_slice($argv, 1)); $args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $usun = in_array('usun', $args, true);
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
try { $om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml'); } catch (\Throwable $e) {}
$p = $om->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
$t = fn($n) => $om->get(\Magento\Framework\App\ResourceConnection::class)->getTableName($n);
$testowe = $p->fetchCol("SELECT r.review_id FROM {$t('review')} r JOIN {$t('review_detail')} d ON d.review_id=r.review_id WHERE d.nickname='TEST' AND d.title LIKE 'TEST%'");
if ($usun) {
    foreach ($testowe as $id) { $om->create(\Magento\Review\Model\Review::class)->load($id)->delete(); echo "Usunieto opinie testowa ID $id\n"; }
    if (!$testowe) echo "Brak opinii testowych do usuniecia\n"; exit;
}
$ST = (int)$p->fetchOne("SELECT attribute_id FROM {$t('eav_attribute')} WHERE attribute_code='status' AND entity_type_id=4");
$NM = (int)$p->fetchOne("SELECT attribute_id FROM {$t('eav_attribute')} WHERE attribute_code='name' AND entity_type_id=4");
$sku = preg_match('~sku=([A-Za-z0-9._-]+)~', $raw, $m) ? $m[1] : null;
$where = $sku ? "TRIM(e.sku)=" . $p->quote($sku) : "1";
$pr = $p->fetchRow("SELECT e.entity_id, TRIM(e.sku) sku, n.value name FROM {$t('catalog_product_entity')} e
    JOIN {$t('catalog_product_entity_int')} s ON s.entity_id=e.entity_id AND s.attribute_id=$ST AND s.store_id=0 AND s.value=2
    LEFT JOIN {$t('catalog_product_entity_varchar')} n ON n.entity_id=e.entity_id AND n.attribute_id=$NM AND n.store_id=0
    WHERE $where ORDER BY e.entity_id LIMIT 1");
if (!$pr) exit("Nie znaleziono wylaczonego produktu" . ($sku ? " o SKU $sku" : '') . "\n");
echo "Produkt testowy (WYLACZONY, klienci go nie widza): {$pr['sku']} | {$pr['name']} (ID {$pr['entity_id']})\n";
echo "Istniejace opinie testowe: " . count($testowe) . ($testowe ? ' (ID ' . implode(', ', $testowe) . ')' : '') . "\n";
$oceny = $om->create(\Magento\Review\Model\ResourceModel\Rating\Collection::class)->addEntityFilter('product')->setPositionOrder()->load();
echo "Kryteria ocen: " . implode(', ', array_map(fn($r) => $r->getRatingCode(), $oceny->getItems())) . "\n";
if (!$tak) exit("\nPodglad - nic nie zmieniono. Dodanie opinii testowej: dopisz tak\n");
$rv = $om->create(\Magento\Review\Model\Review::class);
$rv->setEntityId($rv->getEntityIdByCode(\Magento\Review\Model\Review::ENTITY_PRODUCT_CODE))->setEntityPkValue((int)$pr['entity_id'])
   ->setStatusId(\Magento\Review\Model\Review::STATUS_PENDING)->setTitle('TEST importu opinii')->setDetail('test importu - do usuniecia')
   ->setNickname('TEST')->setStoreId(1)->setStores([1])->save();
foreach ($oceny as $r) {
    $opcje = $om->create(\Magento\Review\Model\ResourceModel\Rating\Option\Collection::class)->addRatingFilter($r->getId())->setPositionOrder()->load()->getItems();
    $o = end($opcje); if (!$o) continue;
    $om->create(\Magento\Review\Model\Rating::class)->setRatingId($r->getId())->setReviewId($rv->getId())->addOptionVote($o->getId(), (int)$pr['entity_id']);
}
$rv->aggregate();
echo "Dodano opinie testowa ID {$rv->getId()} (status: oczekujaca) przy {$pr['sku']}\n";
echo "Sprawdz w panelu: Marketing -> Opinie -> Wszystkie opinie (lub Oczekujace). Potem usun: dopisz usun\n";
