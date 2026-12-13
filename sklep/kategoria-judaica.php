<?php
// kategoria-judaica.php - patery: tworzy kategorie "Judaica" (PL + EN) z meta title, meta description i opisem.
//   php ../private_html/kategoria-judaica.php                -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/kategoria-judaica.php tak            -> tworzy kategorie w katalogu glownym sklepu, widoczna w menu
//   php ../private_html/kategoria-judaica.php tak rodzic=ID  -> tworzy jako podkategorie kategorii o podanym ID
//   php ../private_html/kategoria-judaica.php cofnij         -> usuwa utworzona kategorie (tylko te, ktora zalozyl ten skrypt)
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true); $rodzic = 0;
foreach ($args as $x) if (strpos($x, 'rodzic=') === 0) $rodzic = (int)substr($x, 7);

$PL = [
  'name' => 'Judaica',
  'url_key' => 'judaica',
  'meta_title' => 'Srebrna Judaica – kielichy kiduszowe, menory | Patery',
  'meta_description' => 'Srebrna Judaica z Włoch: kielichy kiduszowe, menory, chanukije, lichtarze szabatowe i tace sederowe ze srebra 925. Ręczna robota, grawer na zamówienie.',
  'meta_keywords' => 'judaica, srebrna judaica, kielich kiduszowy, menora srebrna, chanukija, lichtarze szabatowe, taca sederowa, srebro 925',
  'description' => '<h2>Srebrna Judaica – przedmioty obrzędowe ze srebra 925</h2>
<p>W kategorii <strong>Judaica</strong> znajdziesz srebrne przedmioty używane podczas szabatu i świąt żydowskich: <strong>kielichy kiduszowe</strong>, <strong>menory</strong> i <strong>chanukije</strong>, <strong>lichtarze szabatowe</strong>, <strong>tace sederowe</strong>, pojemniki na przyprawy do hawdali (besamim), puszki na mezuzę oraz tace i podstawki do kielichów.</p>
<p>Większość wyrobów pochodzi z włoskiej manufaktury <strong>Zaramella Argenti</strong> z Padwy, która od 1948 roku wykonuje srebro stołowe i dekoracyjne. Przedmioty są wykonane ręcznie ze <strong>srebra próby 925</strong> (część kolekcji także z próby 800) i oznaczone włoską cechą probierczą. Dostępne są w kilku wykończeniach: polerowanym, młotkowanym oraz ze złoceniem wewnątrz kielicha.</p>
<h3>Prezent na wyjątkowe okazje</h3>
<p>Srebrny kielich kiduszowy lub para lichtarzy szabatowych to ponadczasowy prezent na ślub, bar micwę, bat micwę, nowy dom czy jubileusz. Takie przedmioty przekazuje się w rodzinie z pokolenia na pokolenie. Na większości wyrobów możemy wykonać <strong>grawer</strong> z imieniem, datą lub dedykacją.</p>
<h3>Jak dbać o srebro</h3>
<p>Srebro najlepiej czyścić miękką ściereczką do srebra i przechowywać w suchym miejscu, z dala od gumy i wilgoci. Kielichy po użyciu wystarczy umyć ciepłą wodą z łagodnym płynem i dokładnie wytrzeć do sucha. Produkty wysyłamy w eleganckim opakowaniu prezentowym.</p>',
];
$EN = [
  'name' => 'Judaica',
  'meta_title' => 'Sterling Silver Judaica – Kiddush Cups, Menorahs | Patery',
  'meta_description' => 'Italian sterling silver Judaica: Kiddush cups, menorahs, Hanukkah menorahs, Shabbat candlesticks and Seder plates in 925 silver. Handmade, engraving available.',
  'description' => '<h2>Sterling Silver Judaica</h2>
<p>Discover our collection of <strong>sterling silver Judaica</strong>: Kiddush cups, menorahs and Hanukkah menorahs, Shabbat candlesticks, Seder plates, Havdalah spice boxes and mezuzah cases.</p>
<p>Most pieces are handmade by the Italian silversmith <strong>Zaramella Argenti</strong> of Padua, established in 1948, in hallmarked <strong>925 sterling silver</strong>, in polished, hammered and gold-plated finishes. A timeless gift for a wedding, Bar or Bat Mitzvah, new home or anniversary – engraving available on request.</p>',
];
$STORE_EN = 4;

$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$root = (int)$p->query("SELECT g.root_category_id FROM store s JOIN store_group g ON g.group_id=s.group_id WHERE s.store_id=1")->fetchColumn();
$nameAttr = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=3")->fetchColumn();
$ist = $p->query("SELECT e.entity_id, e.path FROM catalog_category_entity e JOIN catalog_category_entity_varchar v ON v.entity_id=e.entity_id AND v.attribute_id=$nameAttr AND v.store_id=0 WHERE LOWER(v.value) LIKE '%judaica%'")->fetchAll(PDO::FETCH_ASSOC);
$kat = __DIR__;

if ($cofnij) {
    $pl = glob("$kat/kategoria-judaica-*.json"); rsort($pl); if (!$pl) exit("Brak kopii - nic do cofniecia\n");
    $id = (int)json_decode(file_get_contents($pl[0]), true)['id'];
    require getcwd() . '/app/bootstrap.php';
    $om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
    $om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
    $om->get(\Magento\Framework\Registry::class)->register('isSecureArea', true);
    $om->get(\Magento\Catalog\Api\CategoryRepositoryInterface::class)->deleteByIdentifier($id);
    rename($pl[0], $pl[0] . '.cofniete');
    exit("Usunieto kategorie ID $id\n");
}

$rodzicId = $rodzic ?: $root;
$rodzicNazwa = $p->query("SELECT value FROM catalog_category_entity_varchar WHERE entity_id=$rodzicId AND attribute_id=$nameAttr AND store_id=0")->fetchColumn();
echo "Kategoria glowna sklepu: ID $root | nowa kategoria pod: ID $rodzicId ($rodzicNazwa)\n";
if ($ist) { echo "UWAGA: juz istnieje kategoria ze slowem 'judaica':\n"; foreach ($ist as $r) echo "  ID {$r['entity_id']} (sciezka {$r['path']})\n"; }
echo "\nPL nazwa: {$PL['name']} | adres: https://www.patery.com.pl/{$PL['url_key']}.html\n";
echo "Meta title (" . mb_strlen($PL['meta_title']) . " znakow): {$PL['meta_title']}\n";
echo "Meta description (" . mb_strlen($PL['meta_description']) . " znakow): {$PL['meta_description']}\n";
echo "Opis: " . mb_strlen(strip_tags($PL['description'])) . " znakow, " . substr_count($PL['description'], '<h') . " naglowki\n";
echo "EN meta title: {$EN['meta_title']}\n";
if (!$tak) exit("\nPodglad - nic nie zmieniono. Utworzenie: dopisz tak\n");
if ($ist) exit("\nKategoria Judaica juz istnieje - nie tworze drugiej. Napisz do Claude.\n");

require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
$om->get(\Magento\Store\Model\StoreManagerInterface::class)->setCurrentStore(0);
$repo = $om->get(\Magento\Catalog\Api\CategoryRepositoryInterface::class);
$k = $om->create(\Magento\Catalog\Model\Category::class);
$k->setStoreId(0)->setParentId($rodzicId)->setName($PL['name'])->setUrlKey($PL['url_key'])->setIsActive(1)->setIncludeInMenu(1)->setIsAnchor(1)
  ->setDisplayMode('PRODUCTS')->setMetaTitle($PL['meta_title'])->setMetaDescription($PL['meta_description'])->setMetaKeywords($PL['meta_keywords'])->setDescription($PL['description']);
$k = $repo->save($k);
$id = (int)$k->getId();
file_put_contents("$kat/kategoria-judaica-" . date('Ymd-His') . ".json", json_encode(['id' => $id]));
$ken = $om->create(\Magento\Catalog\Model\Category::class)->setStoreId($STORE_EN)->load($id);
$ken->setStoreId($STORE_EN)->setName($EN['name'])->setMetaTitle($EN['meta_title'])->setMetaDescription($EN['meta_description'])->setDescription($EN['description'])->save();
$om->get(\Magento\Framework\App\CacheInterface::class)->clean(['cat_c_' . $rodzicId, 'cat_c_' . $id]);
echo date('Y-m-d H:i') . " UTWORZONO kategorie Judaica, ID $id: https://www.patery.com.pl/{$PL['url_key']}.html\n";
echo "Kategoria jest pusta - produkty przypiszemy osobnym krokiem.\n";
