<?php
// meta-kategorie-cms.php - nowe opisy meta (widok PL / domyslny) dla kategorii i stron CMS z raportu Bing 3.12.
// Uruchamiane w public_html sklepu: php ../private_html/meta-kategorie-cms.php [tak | cofnij PLIK_KOPII]
$KAT = [
 160 => 'Posrebrzane sztućce włoskie Zaramella Argenti: komplety obiadowe, deserowe i dla dzieci w klasycznych wzorach. Włoska jakość w przystępnej cenie.',
 110 => 'Srebrne sztućce Barocco Zaramella Argenti ze srebra 925 – bogato zdobiony, barokowy wzór. Komplety obiadowe, deserowe i dla dzieci. Sklep Patery.com.pl.',
 72  => 'Srebrne sztućce Hefra ze srebra próby 925 – polska jakość i klasyczne wzory. Komplety obiadowe, łyżeczki i sztućce do serwowania. Zamów na Patery.com.pl.',
 56  => 'Srebrne naczynia i sztućce do kawioru Zaramella Argenti ze srebra 925: misy na lód, łyżeczki i noże. Elegancka oprawa degustacji. Sklep Patery.com.pl.',
 163 => 'Srebrne łyżeczki dla dzieci ze srebra 925 na chrzest i roczek – z grawerem, w eleganckim etui. Pamiątka na całe życie. Wybierz na Patery.com.pl.',
 8   => 'Włoskie wyroby ze srebra 925 Zaramella Argenti: świeczniki, cukiernice, kieliszki, tace, ramki i sztućce. Rzemiosło z Padwy. Sklep Patery.com.pl.',
 96  => 'Srebrne ramki na zdjęcia ze srebra 925 Zaramella Argenti – wzory Rzym, Londyn, Paryż, Berlin i inne. Prezent na ślub, chrzest i rocznicę. Patery.com.pl.',
 97  => 'Sztućce posrebrzane Hefra wzór Romański oksydowany – komplety obiadowe, deserowe i do serwowania. Klasyka polskiego stołu. Zamów na Patery.com.pl.',
 49  => 'Sztućce posrebrzane Hefra wzór Francuski – elegancka, klasyczna linia. Komplety obiadowe i pojedyncze sztućce w kasetach. Zamów na Patery.com.pl.',
 161 => 'Srebrne łyżeczki do kawy 11 cm ze srebra 925 Zaramella Argenti, komplety po 6 sztuk w wielu wzorach. Elegancki prezent na lata. Sklep Patery.com.pl.',
 101 => 'Srebrna galanteria stołowa Hefra ze srebra 925: patery, cukiernice, tace, świeczniki i dodatki. Polska jakość na prezent. Zamów na Patery.com.pl.',
 120 => 'Sztućce stalowe Hefra wzór Angielski ze stali nierdzewnej – komplety obiadowe i zestawy do serwowania na co dzień. Trwałe i eleganckie. Patery.com.pl.',
 104 => 'Srebrne świeczniki Hefra ze srebra 925 – jedno- i wieloramienne, klasyczne i nowoczesne. Elegancki prezent i ozdoba stołu. Zamów na Patery.com.pl.',
 85  => 'Srebrne sztućce Hefra wzór Wschodni oksydowany ze srebra 925 – klasyczny polski wzór. Komplety obiadowe i sztućce do serwowania. Sklep Patery.com.pl.',
 162 => 'Srebrne kubki dla dzieci ze srebra 925 – prezent na chrzest i roczek. Kubki z uchwytem, z pozłacanym wnętrzem i z grawerem. Zamów na Patery.com.pl.',
 77  => 'Srebrne dewocjonalia na chrzest i komunię: obrazki, medaliki i krzyżyki ze srebra 925. Piękna pamiątka rodzinna na lata. Sklep Patery.com.pl.',
];
$CMS = [
 'kontakt' => 'Kontakt ze sklepem jubilerskim Renata – Patery.com.pl, ul. Kraszewskiego 4, 60-518 Poznań, tel. 505 138 090. Chętnie doradzimy w wyborze srebra.',
 'regulamin-patery' => 'Regulamin sklepu internetowego Patery.com.pl: zasady składania zamówień, płatności, dostawy, zwrotów i reklamacji srebrnych sztućców i prezentów.',
 'odstapienie-od-umowy' => 'Odstąpienie od umowy w sklepie Patery.com.pl: jak zwrócić zakupiony towar w ciągu 14 dni, formularz odstąpienia i zasady zwrotu płatności.',
 'swissupamp_homepage' => 'Patery.com.pl – sklep jubilerski Renata z Poznania: srebrne i posrebrzane sztućce, ramki na zdjęcia i prezenty ze srebra 925. Zamów online.',
];
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === 'dlugosci') { foreach ($KAT + $CMS as $k => $v) { echo mb_strlen($v) . " $k\n"; } return; }
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$a = $p->query("SELECT attribute_id, backend_type FROM eav_attribute WHERE entity_type_id=3 AND attribute_code='meta_description'")->fetch(PDO::FETCH_ASSOC);
$tab = 'catalog_category_entity_' . $a['backend_type']; $aid = (int)$a['attribute_id'];
if (($argv[1] ?? '') === 'cofnij') {
    $k = json_decode(file_get_contents($argv[2]), true);
    foreach ($k['kat'] as $r) {
        if ($r['old'] === null) { $p->prepare("DELETE FROM $tab WHERE attribute_id=$aid AND store_id=? AND entity_id=?")->execute([$r['store'], $r['id']]); }
        else { $p->prepare("UPDATE $tab SET value=? WHERE attribute_id=$aid AND store_id=? AND entity_id=?")->execute([$r['old'], $r['store'], $r['id']]); }
    }
    foreach ($k['cms'] as $pid => $v) { $p->prepare("UPDATE cms_page SET meta_description=? WHERE page_id=?")->execute([$v, $pid]); }
    echo "Cofnieto.\n"; return;
}
$tak = ($argv[1] ?? '') === 'tak'; $kopia = ['kat' => [], 'cms' => []];
$get = $p->prepare("SELECT store_id, value FROM $tab WHERE attribute_id=$aid AND entity_id=? AND store_id IN (0,1)");
foreach ($KAT as $id => $txt) {
    $get->execute([$id]); $rows = $get->fetchAll(PDO::FETCH_KEY_PAIR);
    $stores = $rows ? array_keys($rows) : [0];
    if (!isset($rows[0])) { $stores[] = 0; }
    foreach (array_unique($stores) as $s) {
        $old = $rows[$s] ?? null;
        echo "kategoria $id, widok $s: (" . mb_strlen((string)$old) . " -> " . mb_strlen($txt) . ") $txt\n";
        $kopia['kat'][] = ['id' => $id, 'store' => $s, 'old' => $old];
        if ($tak) {
            $p->prepare("INSERT INTO $tab (attribute_id, store_id, entity_id, value) VALUES ($aid, ?, ?, ?) ON DUPLICATE KEY UPDATE value=VALUES(value)")->execute([$s, $id, $txt]);
        }
    }
}
foreach ($CMS as $ident => $txt) {
    $q = $p->prepare("SELECT page_id, meta_description FROM cms_page WHERE identifier=?"); $q->execute([$ident]); $rows = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    if (!$rows) { echo "CMS '$ident': NIE ZNALEZIONO strony CMS - pomijam\n"; continue; }
    foreach ($rows as $pid => $old) {
        echo "CMS '$ident' (strona $pid): (" . mb_strlen((string)$old) . " -> " . mb_strlen($txt) . ") $txt\n";
        $kopia['cms'][$pid] = $old;
        if ($tak) { $p->prepare("UPDATE cms_page SET meta_description=? WHERE page_id=?")->execute([$txt, $pid]); }
    }
}
if (!$tak) { echo "Podglad - nic nie zmieniono. Dopisz 'tak', aby zapisac.\n"; return; }
$plik = __DIR__ . '/meta-kat-cms-kopia-' . date('Ymd-His') . '.json'; file_put_contents($plik, json_encode($kopia, JSON_UNESCAPED_UNICODE)); chmod($plik, 0600);
echo "Zapisano. Cofniecie: php ../private_html/meta-kategorie-cms.php cofnij $plik\n";
