<?php
// patery-pary.php - patery: recznie napisane meta title / meta description / krotki opis / opis / nazwa (tylko wersja PL: widoki 0 i 1; EN bez zmian).
//   php ../private_html/patery-pary.php          -> podglad
//   php ../private_html/patery-pary.php tak      -> zapis
//   php ../private_html/patery-pary.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$D = [
 '00592-Z60' => ['t' => 'Srebrna cukiernica Inglese mała 10 cm, na 6 osób', 'md' => 'Mała srebrna cukiernica Inglese Zaramella Argenti na 6 osób: wysokość 10 cm, waga 200 g, srebro 925. Gładka, lustrzana, z certyfikatem.'],
 '00592-Z80' => ['t' => 'Srebrna cukiernica Inglese duża 13 cm, na 8 osób', 'md' => 'Duża srebrna cukiernica Inglese Zaramella Argenti na 8 osób, wysokość 13 cm, srebro 925. Gładka, lustrzana forma, certyfikat i cecha probiercza.'],
 '1265-Z8' => ['t' => 'Srebrna cukiernica Impero duża 18 cm, 350 g', 'md' => 'Duża srebrna cukiernica Impero Zaramella Argenti na 8 osób: wysokość 18 cm, pojemność 300 ml, waga 350 g. Srebro 925, styl imperialny.'],
 '1265-Z6' => ['t' => 'Srebrna cukiernica Impero mała 14 cm, 220 g', 'md' => 'Mała srebrna cukiernica Impero Zaramella Argenti, waga 220 g, srebro 925. Klasyczna forma w stylu imperialnym, lustrzana powierzchnia.'],
 '01790-C1' => ['t' => 'Srebrny dzbanek do kawy Donizetti 14 cm, gładki', 'md' => 'Gładki srebrny dzbanek do kawy Donizetti Zaramella Argenti: wysokość 14 cm, pojemność 400 ml, waga 280 g, srebro 925. Z certyfikatem.'],
 '01790-C1B' => ['t' => 'Srebrny dzbanek do kawy Donizetti 17 cm, młotkowany', 'md' => 'Młotkowany srebrny dzbanek do kawy Donizetti Zaramella Argenti: wysokość 17 cm, pojemność 400 ml, srebro 925, ręcznie kuty. Z certyfikatem.'],
 'MM0030-1' => ['md' => 'Srebrna ramka London na zdjęcie 6 x 9 cm, Zaramella Argenti, srebro 925, wykonana ręcznie. Do postawienia pionowo lub poziomo. Kod MM0030-1.'],
 'MM0030-1SW' => ['md' => 'Srebrna ramka London 6 x 9 cm Zaramella Argenti, ręcznie wykonana ze srebra 925, do postawienia pionowo lub poziomo. Kod MM0030-1SW.'],
 '6319-MZ' => ['t' => 'Srebrna łyżka do serwowania Mauriziano 34 cm, 200 g', 'md' => 'Duża srebrna łyżka do serwowania śmietany Mauriziano Zaramella Argenti: 34 cm, 200 g, srebro 925. Grawer w cenie, cecha probiercza.'],
 '6321-MZ' => ['t' => 'Srebrna łyżka do śmietany Mauriziano 17 cm, 55 g', 'md' => 'Mała srebrna łyżka do serwowania śmietany Mauriziano Zaramella Argenti: 17 cm, 55 g, srebro 925. Grawer w cenie, cecha probiercza.'],
 '03964-1' => ['md' => 'Srebrny koszyk na chleb Zaramella Argenti, średnica 13 cm, waga 68 g, srebro 925. Certyfikat i państwowa cecha probiercza. Kod 03964-1.'],
 '03965-1' => ['md' => 'Srebrny koszyk na chleb 13 cm, 68 g, srebro 925 – Zaramella Argenti, z certyfikatem i państwową cechą probierczą. Kod 03965-1.'],
 '93205' => ['t' => 'Srebrny koszyk na nóżkach okrągły 28 cm, 250 g', 'md' => 'Okrągły srebrny koszyk na nóżkach o średnicy 28 cm, waga 250 g, srebro 925. Zastawa środka stołu z certyfikatem i cechą probierczą.'],
 '93213' => ['t' => 'Srebrny koszyk na nóżkach okrągły 23 cm, 250 g', 'md' => 'Okrągły srebrny koszyk na nóżkach o średnicy 23 cm, waga 250 g, srebro 925. Elegancka zastawa środka stołu z certyfikatem.'],
 '6079-BA' => ['t' => 'Srebrny nóż do ciasta Barocco 27 cm, 140 g', 'md' => 'Srebrny nóż do ciasta Barocco Zaramella Argenti, długość 27 cm, waga 140 g, srebro 925. Grawer w cenie, państwowa cecha probiercza.'],
 '6333-BA' => ['t' => 'Srebrny nóż do ciasta Barocco 25,5 cm, 25 g', 'md' => 'Lekki srebrny nóż do ciasta Barocco Zaramella Argenti, długość 25,5 cm, waga 25 g, srebro 925. Grawer w cenie, cecha probiercza.'],
 '6079-CD' => ['t' => 'Srebrny nóż do ciasta Cardinale 27 cm, 140 g', 'md' => 'Srebrny nóż do ciasta Cardinale Zaramella Argenti, długość 27 cm, waga 140 g, srebro 925. Grawer w cenie, państwowa cecha probiercza.'],
 '6333-CD' => ['t' => 'Srebrny nóż do ciasta Cardinale 25,5 cm, 25 g', 'md' => 'Lekki srebrny nóż do ciasta Cardinale Zaramella Argenti, długość 25,5 cm, waga 25 g, srebro 925. Grawer w cenie, cecha probiercza.'],
 '6079-IM' => ['t' => 'Srebrny nóż do ciasta Impero 27 cm, 140 g', 'md' => 'Srebrny nóż do ciasta Impero Zaramella Argenti, długość 27 cm, waga 140 g, srebro 925. Grawer w cenie, państwowa cecha probiercza.'],
 '6333-IM' => ['t' => 'Srebrny nóż do ciasta Impero 25,5 cm, 25 g', 'md' => 'Lekki srebrny nóż do ciasta Impero Zaramella Argenti, długość 25,5 cm, waga 25 g, srebro 925. Grawer w cenie, cecha probiercza.'],
 '6079-BL' => ['t' => 'Srebrny nóż do ciasta Inglese 27 cm, 140 g', 'md' => 'Srebrny nóż do ciasta Inglese Zaramella Argenti, długość 27 cm, waga 140 g, srebro 925. Grawer w cenie, państwowa cecha probiercza.'],
 '6333-BL' => ['t' => 'Srebrny nóż do ciasta Inglese 25,5 cm, 25 g', 'md' => 'Lekki srebrny nóż do ciasta Inglese Zaramella Argenti, długość 25,5 cm, waga 25 g, srebro 925. Grawer w cenie, cecha probiercza.'],
 '6331-CC' => ['t' => 'Srebrny nóż do kawioru z rogiem Conchiglia 6331-CC', 'md' => 'Srebrny nóż do kawioru z rogiem, wzór Conchiglia inspirowany muszlą. Zaramella Argenti, srebro 925. Elegancki dodatek do przyjęć. Kod 6331-CC.'],
 '6332-CC' => ['fix' => ['Srebrny Nóż do kawioru' => 'Srebrna Łyżka do kawioru', 'Srebrny Nóż Do Kawioru' => 'Srebrna Łyżka do Kawioru', 'Srebrnym Nożem do kawioru' => 'Srebrną Łyżką do kawioru', 'Nóż do kawioru' => 'Łyżka do kawioru'], 'n' => 'Srebrna Łyżka do kawioru z rogiem Conchiglia', 't' => 'Srebrna łyżka do kawioru z rogiem Conchiglia', 'md' => 'Srebrna łyżka do kawioru z rogiem, wzór Conchiglia inspirowany muszlą. Zaramella Argenti, srebro 925. Pasuje do noża do kawioru 6331-CC.'],
 '6331-BL' => ['t' => 'Srebrny nóż do kawioru z rogiem Inglese 19,5 cm', 'md' => 'Srebrny nóż do kawioru z rogiem Inglese Zaramella Argenti: długość 19,5 cm, waga 20 g, srebro 925, certyfikat producenta.'],
 '6332-BL' => ['n' => 'Srebrna Łyżka do kawioru z rogiem Inglese', 't' => 'Srebrna łyżka do kawioru z rogiem Inglese 18,5 cm', 'md' => 'Srebrna łyżka do kawioru z rogiem Inglese Zaramella Argenti: długość 18,5 cm, waga 20 g, srebro 925. Pasuje do noża 6331-BL.'],
 '6121-FL' => ['t' => 'Srebrny nóż do krojenia Floreale, srebro 925', 'md' => 'Srebrny nóż do krojenia Floreale Zaramella Argenti, srebro 925, kwiatowy wzór. Do kompletu z widelcem do krojenia 6123-FL. Grawer w cenie.'],
 '6123-FL' => ['t' => 'Srebrny widelec do krojenia Floreale 27 cm', 'md' => 'Srebrny widelec do krojenia Floreale Zaramella Argenti: 27 cm, 35 g, srebro 925, kwiatowy wzór. Do kompletu z nożem 6121-FL.'],
 '6121-BL' => ['t' => 'Srebrny nóż do krojenia Inglese 32 cm, srebro 925', 'md' => 'Srebrny nóż do krojenia Inglese Zaramella Argenti: długość 32 cm, waga 35 g, srebro 925. Grawer w cenie, państwowa cecha probiercza.'],
 '6123-BL' => ['fix' => ['Nóż do krojenia' => 'Widelec do krojenia', 'nóż do krojenia' => 'widelec do krojenia'], 'n' => 'Srebrny Widelec do krojenia Inglese', 't' => 'Srebrny widelec do krojenia Inglese 27 cm, srebro 925', 'md' => 'Srebrny widelec do krojenia Inglese Zaramella Argenti: długość 27 cm, waga 35 g, srebro 925. Do kompletu z nożem 6121-BL. Grawer w cenie.'],
 '6121-ME' => ['t' => 'Srebrny nóż do krojenia Meridiani 32 cm, srebro 925', 'md' => 'Srebrny nóż do krojenia Meridiani Zaramella Argenti: długość 32 cm, waga 35 g, srebro 925. Grawer w cenie, państwowa cecha probiercza.'],
 '6123-ME' => ['fix' => ['Nóż do krojenia' => 'Widelec do krojenia', 'nóż do krojenia' => 'widelec do krojenia'], 'n' => 'Srebrny Widelec do krojenia Meridiani', 't' => 'Srebrny widelec do krojenia Meridiani 27 cm, srebro 925', 'md' => 'Srebrny widelec do krojenia Meridiani Zaramella Argenti: długość 27 cm, waga 35 g, srebro 925. Do kompletu z nożem 6121-ME. Grawer w cenie.'],
 '6311-SV' => ['t' => 'Srebrny nóż do ostryg Svedese 17 cm, srebro 925', 'md' => 'Srebrny nóż do ostryg Svedese Zaramella Argenti: długość 17 cm, waga 20 g, srebro 925. Państwowa próba probiercza, ozdobne opakowanie.'],
 '6309-SV' => ['fix' => ['Nóż do ostryg' => 'Nóż do łososia', 'nóż do ostryg' => 'nóż do łososia'], 'n' => 'Srebrny Nóż do łososia Svedese', 't' => 'Srebrny nóż do łososia Svedese 39,5 cm, srebro 925', 'md' => 'Srebrny nóż do łososia Svedese Zaramella Argenti: długość 39,5 cm, srebro 925. Elegancki do serwowania ryb. Grawer w cenie, cecha probiercza.'],
 '6117-BA' => ['t' => 'Srebrny nóż do sera z 2 zębami Barocco 21 cm', 'md' => 'Srebrny nóż do sera z dwoma zębami Barocco Zaramella Argenti: długość 21 cm, waga 20 g, srebro 925. Grawer w cenie.'],
 '6119-BA' => ['t' => 'Srebrny nóż do sera z 2 zębami Barocco 15 cm', 'md' => 'Mały srebrny nóż do sera z dwoma zębami Barocco Zaramella Argenti: długość 15 cm, waga 20 g, srebro 925. Grawer w cenie.'],
 '01358-2' => ['md' => 'Srebrny wazon Ottagonale Zaramella Argenti, wysokość 21 cm, waga 580 g, srebro 925. Pudełko i certyfikat w komplecie. Kod 01358-2.'],
 '01358-2B' => ['md' => 'Srebrny wazon Ottagonale 21 cm, 580 g, srebro 925 – Zaramella Argenti, z pudełkiem, certyfikatem i cechą probierczą. Kod 01358-2B.'],
 '01790-02-B' => ['t' => 'Srebrny zestaw do kawy i herbaty Donizetti wytłaczany 1050 g', 'md' => 'Srebrny zestaw Donizetti, wytłaczany: dzbanek do kawy 21 cm, do herbaty 14,5 cm, mlecznik i cukiernica. Łącznie 1050 g srebra 925.'],
 '01790-01-B' => ['t' => 'Srebrny zestaw do kawy i herbaty Donizetti wytłaczany 800 g', 'md' => 'Srebrny zestaw Donizetti, wytłaczany: dzbanek do kawy 21 cm, do herbaty 17 cm, mlecznik i cukiernica. Łącznie 800 g srebra 925.'],
];
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$A = []; foreach (['name' => 'varchar', 'meta_title' => 'varchar', 'meta_description' => 'varchar', 'short_description' => 'text', 'description' => 'text', 'weight' => 'decimal'] as $k => $t)
    $A[$k] = [(int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(), $t];
$dir = dirname(__FILE__);

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/patery-pary-*.json"); sort($pl); if (!$pl) exit("Brak kopii.\n");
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
$f = "$dir/patery-pary-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "ZAPISANO. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu.\n";
