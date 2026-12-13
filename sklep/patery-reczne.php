<?php
// patery-reczne.php - patery: recznie napisane meta title / meta description / krotki opis / opis / nazwa (tylko wersja PL: widoki 0 i 1; EN bez zmian).
//   php ../private_html/patery-reczne.php          -> podglad
//   php ../private_html/patery-reczne.php tak      -> zapis
//   php ../private_html/patery-reczne.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$D = [
 'AJ-FL0108' => ['t' => 'Srebrny kubek do wina Kiddush z talerzykiem, pozłacany 140 g',
   'md' => 'Srebrny kubek do wina Kiddush, pozłacany, z okrągłym talerzykiem. Srebro 925, 140 g, wysokość 9 cm, talerzyk 14 cm. Zaramella Argenti.',
   's' => 'Srebrny kubek do wina Kiddush z okrągłym talerzykiem, pozłacany, srebro 925.'],
 'Alexoxobpos24fl' => ['t' => 'Zestaw obiadowy Aleksandra 24 sztućce dla 6 osób, posrebrzany',
   'md' => 'Posrebrzany zestaw obiadowy Hefra Aleksandra, oksydowany: 24 sztućce dla 6 osób – łyżki, widelce, noże i łyżeczki do herbaty.'],
 'Amoxherbposr6' => ['t' => 'Łyżeczki do herbaty 6 szt. Amerykański oksydowany, Hefra',
   'md' => 'Zestaw 6 posrebrzanych łyżeczek do herbaty Hefra, wzór Amerykański oksydowany, długość 14,5 cm. W pudełku flok, gotowe na prezent.'],
 'Amoxkawaposr6' => ['t' => 'Łyżeczki do kawy 6 szt. Amerykański oksydowany, Hefra',
   'md' => 'Zestaw 6 posrebrzanych łyżeczek do kawy Hefra, wzór Amerykański oksydowany, długość 10,5 cm. W pudełku flok, gotowe na prezent.'],
 'Rapstpos24k1' => ['t' => 'Sztućce posrebrzane Rapsodia 24 szt. dla 6 osób w kasecie',
   'md' => 'Posrebrzany komplet stołowy Hefra Rapsodia dla 6 osób: 24 sztućce w kasecie z litego drewna – łyżki, widelce, noże i łyżeczki.'],
 '05.1599.03' => ['n' => 'Srebrny obrazek Macierzyństwo Ib 15 x 10 cm', 't' => 'Srebrny obrazek Macierzyństwo Ib 15 x 10 cm – Leader Argenti',
   'md' => 'Srebrny obrazek Macierzyństwo Ib na drewnianym podkładzie, 15 x 10 cm, srebro 925. Do postawienia lub powieszenia. Leader Argenti, z certyfikatem.',
   's' => 'Srebrny obrazek Macierzyństwo na drewnianym podkładzie, 15 x 10 cm, srebro 925.',
   'lead' => 'Srebrny obrazek Macierzyństwo Ib włoskiej firmy Leader Argenti, wykonany ze srebra próby 925 na drewnianym podkładzie. Można go postawić albo powiesić na ścianie. To piękna pamiątka i prezent dla mamy, z okazji narodzin dziecka lub na chrzest.',
   'c' => ['Wymiary' => '15 x 10 cm', 'Materiał' => 'srebro 925, spód drewniany', 'Sposób ekspozycji' => 'do postawienia lub powieszenia', 'Certyfikat' => 'tak']],
 'KO-1510S' => ['t' => 'Srebrna solniczka podwójna ze smokiem KO-1510, Hefra',
   'md' => 'Srebrna solniczka podwójna z uchwytem w kształcie głowy smoka, Hefra KO-1510. Srebro 925, wysokość 4 cm, dwie miseczki po 5 cm.',
   'lead' => 'Srebrna solniczka podwójna Hefra KO-1510 z uchwytem w kształcie głowy smoka. Dwie miseczki o średnicy 5 cm pozwalają podać sól i pieprz w jednym naczyniu. Wykonana ze srebra próby 925.',
   'c' => ['Wysokość' => '4 cm', 'Średnica' => '2 x 5 cm', 'Materiał' => 'srebro 925']],
 '6217-BL' => ['t' => 'Srebrny widelec Inglese 20 cm, srebro 925 – Zaramella',
   'md' => 'Srebrny widelec Inglese Zaramella Argenti, srebro 925, długość 20 cm, waga 20 g. Grawer w cenie. Ponadczasowy wzór na co dzień i od święta.'],
 '2193' => ['t' => 'Srebrny wizytownik gładki 6 x 9 cm, srebro 925',
   'md' => 'Gładki wizytownik ze srebra próby 925, 6 x 9 cm, 65 g, z państwową cechą probierczą. Elegancki i praktyczny prezent dla biznesu.',
   's' => 'Gładki srebrny wizytownik, srebro 925, 6 x 9 cm.',
   'lead' => 'Gładki srebrny wizytownik wykonany ze srebra próby 925, z państwową cechą probierczą. Lustrzana powierzchnia nadaje mu elegancki, ponadczasowy wygląd. To dobry prezent dla szefa, wspólnika albo z okazji awansu.',
   'c' => ['Wymiary' => '6 x 9 cm', 'Waga' => '65 g', 'Materiał' => 'srebro 925', 'Cecha probiercza' => 'państwowa', 'Opakowanie' => 'w komplecie']],
 '1840-Z0' => ['t' => 'Srebrna cukiernica Ponchielli 11 cm, srebro 925',
   'md' => 'Srebrna cukiernica Ponchielli Zaramella Argenti, gładka i lustrzana, srebro 925. Wysokość 11 cm, pojemność 250 ml, waga 140 g.'],
 '2192' => ['t' => 'Srebrny wizytownik zdobiony grawerem 6 x 9 cm, srebro 925',
   'md' => 'Srebrny wizytownik z grawerowaną powierzchnią, srebro 925, 6 x 9 cm, 53 g, z państwową cechą probierczą. Elegancki prezent dla biznesu.',
   's' => 'Srebrny wizytownik z grawerowaną powierzchnią, srebro 925, 6 x 9 cm.',
   'lead' => 'Srebrny wizytownik z grawerowaną, zdobioną powierzchnią, wykonany ze srebra próby 925, z państwową cechą probierczą. Ozdobny wzór sprawia, że wygląda elegancko na biurku i w dłoni. To dobry prezent dla szefa, wspólnika albo z okazji awansu.',
   'c' => ['Wymiary' => '6 x 9 cm', 'Waga' => '53 g', 'Materiał' => 'srebro 925', 'Cecha probiercza' => 'państwowa', 'Opakowanie' => 'w komplecie']],
 '1731-2' => ['t' => 'Srebrny pojemnik na karteczki 10 x 10 cm – Zaramella Argenti',
   'md' => 'Srebrny pojemnik na karteczki 10 x 10 cm Zaramella Argenti, srebro 925. Elegancki dodatek na biurko i praktyczny prezent do biura.',
   's' => 'Srebrny pojemnik na karteczki 10 x 10 cm, srebro 925.',
   'lead' => 'Srebrny pojemnik na karteczki włoskiej firmy Zaramella Argenti, o wymiarach 10 x 10 cm. Wykonany ze srebra próby 925 i starannie wykończony, porządkuje biurko i dodaje mu elegancji. Dobry prezent dla szefa albo do domowego gabinetu.',
   'c' => ['Wymiary' => '10 x 10 cm', 'Materiał' => 'srebro 925', 'Producent' => 'Zaramella Argenti']],
 '1730-2' => ['t' => 'Srebrny pojemnik na długopisy 8,5 cm – Zaramella Argenti',
   'md' => 'Srebrny pojemnik na długopisy Zaramella Argenti, wysokość 8,5 cm, srebro 925. Elegancki dodatek na biurko i prezent do biura.',
   's' => 'Srebrny pojemnik na długopisy 8,5 cm, srebro 925.',
   'lead' => 'Srebrny pojemnik na długopisy włoskiej firmy Zaramella Argenti, o wysokości 8,5 cm. Wykonany ze srebra próby 925 i starannie wykończony, porządkuje biurko i dodaje mu elegancji. Pasuje do srebrnego pojemnika na karteczki z tej samej serii.',
   'c' => ['Wysokość' => '8,5 cm', 'Materiał' => 'srebro 925', 'Producent' => 'Zaramella Argenti']],
 'K134703-C' => ['md' => 'Srebrny wazon Poppy Zaramella Argenti, srebro 925, wysokość 31 cm, waga 915 g. Pudełko i certyfikat w komplecie, państwowa cecha probiercza.'],
 'AJ-FL0150-H' => ['md' => 'Srebrny wazon Tel Aviv z młotkowaną powierzchnią, srebro 925, wysokość 23 cm, waga 450 g. Zaramella Argenti, pudełko i certyfikat w komplecie.'],
 'AJ-FL0150' => ['md' => 'Srebrny wazon Tel Aviv Zaramella Argenti, srebro 925, wysokość 23 cm, waga 450 g. Pudełko i certyfikat w komplecie, państwowa cecha probiercza.'],
];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$A = []; foreach (['name' => 'varchar', 'meta_title' => 'varchar', 'meta_description' => 'varchar', 'short_description' => 'text', 'description' => 'text', 'weight' => 'decimal'] as $k => $t)
    $A[$k] = [(int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(), $t];
$dir = dirname(__FILE__);

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/patery-reczne-*.json"); sort($pl); if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) {
        if ($r['stara'] === null) $p->prepare("DELETE FROM catalog_product_entity_{$r['typ']} WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$r['id'], $r['attr'], $r['store']]);
        else $p->prepare("UPDATE catalog_product_entity_{$r['typ']} SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$r['stara'], $r['id'], $r['attr'], $r['store']]);
        $n++;
    }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n wartosci z " . basename($f) . "\n");
}

$KON = ' | Patery.com.pl'; $zmiany = []; $bledy = [];
$q = $p->prepare("SELECT entity_id FROM catalog_product_entity WHERE sku=?");
foreach ($D as $sku => $d) {
    $q->execute([$sku]); $eid = (int)$q->fetchColumn(); if (!$eid) { $bledy[] = "$sku: brak produktu"; continue; }
    $w = $p->query("SELECT value FROM catalog_product_entity_decimal WHERE entity_id=$eid AND attribute_id={$A['weight'][0]} AND store_id=0")->fetchColumn();
    $waga = $w ? rtrim(rtrim(number_format((float)$w, 2, ',', ''), '0'), ',') : null;
    $nazwa = $d['n'] ?? $p->query("SELECT value FROM catalog_product_entity_varchar WHERE entity_id=$eid AND attribute_id={$A['name'][0]} AND store_id=0")->fetchColumn();
    $nowe = [];
    if (isset($d['n'])) $nowe['name'] = $d['n'];
    if (isset($d['t'])) { $t = $d['t']; if (mb_strlen($t . $KON) <= 65) $t .= $KON; $nowe['meta_title'] = $t; }
    $nowe['meta_description'] = $d['md'];
    if (isset($d['s'])) $nowe['short_description'] = $d['s'];
    if (isset($d['lead'])) {
        $html = '<h2>' . htmlspecialchars($nazwa) . '</h2><p>' . $d['lead'] . '</p><h3>Parametry</h3><ul>';
        foreach ($d['c'] as $k => $v) $html .= "<li>$k: $v</li>";
        $nowe['description'] = $html . '</ul>';
    }
    foreach ($nowe as $k => &$v) {
        if (strpos($v, '{waga}') !== false) { if ($waga === null) { $bledy[] = "$sku: brak wagi - pomijam $k"; unset($nowe[$k]); continue; } $v = str_replace('{waga}', $waga, $v); }
    } unset($v);
    if (mb_strlen($nowe['meta_title'] ?? '') > 70) $bledy[] = "$sku: tytul > 70";
    if (isset($nowe['meta_description']) && (mb_strlen($nowe['meta_description']) > 160 || mb_strlen($nowe['meta_description']) < 70)) $bledy[] = "$sku: meta opis " . mb_strlen($nowe['meta_description']) . " zn.";
    foreach ($nowe + (isset($d['fix']) ? ['description' => null] : []) as $k => $v) {
        [$aid, $typ] = $A[$k];
        $wiersze = $p->query("SELECT store_id, value FROM catalog_product_entity_$typ WHERE entity_id=$eid AND attribute_id=$aid AND store_id IN (0,1)", PDO::FETCH_ASSOC)->fetchAll();
        if (!$wiersze) $wiersze = [['store_id' => 0, 'value' => null]];
        foreach ($wiersze as $r) {
            $nv = $v ?? strtr((string)$r['value'], $d['fix']);
            if ($v !== null && isset($d['fix'])) $nv = strtr($nv, $d['fix']);
            if ($nv !== $r['value']) $zmiany[] = ['sku' => $sku, 'id' => $eid, 'attr' => $aid, 'typ' => $typ, 'kod' => $k, 'store' => (int)$r['store_id'], 'stara' => $r['value'], 'nowa' => $nv];
        }
    }
}
$poSku = []; foreach ($zmiany as $z) $poSku[$z['sku']][] = $z;
foreach ($poSku as $sku => $l) {
    echo "== $sku\n";
    foreach ($l as $z) echo "   [{$z['kod']}" . ($z['store'] ? ", widok {$z['store']}" : '') . "] " . ($z['kod'] === 'description' ? '(nowy opis, ' . mb_strlen(strip_tags($z['nowa'])) . ' zn.)' : $z['nowa']) . "\n";
}
echo "\nProduktow: " . count($poSku) . " | zmian: " . count($zmiany) . "\n";
if ($bledy) echo "UWAGI:\n   " . implode("\n   ", $bledy) . "\n";
if (!in_array('tak', $arg)) exit("To byl PODGLAD - nic nie zmieniono.\n");
$p->beginTransaction();
foreach ($zmiany as $z) {
    if ($z['stara'] === null) $p->prepare("INSERT INTO catalog_product_entity_{$z['typ']} (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?)")->execute([$z['attr'], $z['store'], $z['id'], $z['nowa']]);
    else $p->prepare("UPDATE catalog_product_entity_{$z['typ']} SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$z['nowa'], $z['id'], $z['attr'], $z['store']]);
}
$p->commit();
$f = "$dir/patery-reczne-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "ZAPISANO. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu.\n";
