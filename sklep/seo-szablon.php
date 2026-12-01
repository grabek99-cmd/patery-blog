<?php
// seo-szablon.php - tworzy w Swissup SEO Templates szablon opisu meta dla PRODUKTOW (sklep patery).
// Uruchamiane w katalogu public_html sklepu: php ../private_html/seo-szablon.php [tak]
// Bez "tak" tylko pokazuje, co by zrobil. Szablon dziala tylko dla produktow BEZ wlasnego opisu meta
// (ustawienie "Wymus uzycie wygenerowanych metadanych" = Nie).
use Magento\Framework\App\Bootstrap;
require getcwd() . '/app/bootstrap.php';
$bs = Bootstrap::create(BP, $_SERVER);
$om = $bs->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
$tekst = '{{attribute code="name"}}{{attribute code="manufacturer" prefix=" – producent "}}. Sklep jubilerski Renata Poznań: srebrne i posrebrzane sztućce, zastawa stołowa i prezenty na lata. Zamów na Patery.com.pl.';
$res = $om->get(\Magento\Framework\App\ResourceConnection::class);
$db = $res->getConnection(); $tab = $res->getTableName('swissup_seotemplates_template');
$ist = $db->fetchOne("SELECT id FROM $tab WHERE entity_type=1001 AND data_name=2002");
if ($ist) { echo "Szablon opisu meta produktow juz istnieje (id $ist) - nic nie robie.\n"; return; }
echo "Szablon: $tekst\n";
if (($argv[1] ?? '') !== 'tak') { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby utworzyc.\n"; return; }
$t = $om->create(\Swissup\SeoTemplates\Model\Template::class);
$t->setData(['name' => 'Opis meta produktow', 'entity_type' => 1001, 'data_name' => 2002, 'priority' => 1,
             'status' => 1, 'template' => $tekst, 'store_id' => [0], 'stores' => [0]]);
$t->save();
$id = (int)$t->getId();
$st = $res->getTableName('swissup_seotemplates_store');
if (!$db->fetchOne("SELECT COUNT(*) FROM $st WHERE template_id=$id")) { $db->insert($st, ['template_id' => $id, 'store_id' => 0]); }
echo "Utworzono szablon id $id (wszystkie widoki sklepu).\n";
echo "Warunki: " . $db->fetchOne("SELECT conditions_serialized FROM $tab WHERE id=$id") . "\n";
