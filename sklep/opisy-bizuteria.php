<?php
// opisy-bizuteria.php - superpromocja: nowe opisy SEO dla zlotej bizuterii z brakujacym lub krotkim opisem (< 300 znakow tekstu).
// Opis budowany TYLKO z danych produktu: nazwa, kategoria, waga, wymiary (szerokosc, wysokosc, dlugosc, srednica), kolor zlota, brylanty
// (ilosc, masa, barwa/czystosc, szlif) i zdanie z obecnego opisu Rodium o wygladzie wyrobu. Proba 585 tylko gdy jest w nazwie/opisie/meta.
//   php ../private_html/opisy-bizuteria.php              -> podglad: liczby + 5 pelnych przykladow roznych rodzajow (NIC NIE ZMIENIA)
//   php ../private_html/opisy-bizuteria.php sku=ROD-1,ROD-2  -> podglad wybranych produktow
//   php ../private_html/opisy-bizuteria.php lista=super-ai bezzdania [tak] -> jak lista, ale bez zdania ze starego opisu (ogolniki AI)
//   php ../private_html/opisy-bizuteria.php lista=super-male [tak] -> produkty z listy sklep/listy/super-male.txt (bez wzgledu na dlugosc opisu)
//   php ../private_html/opisy-bizuteria.php tak          -> zapis wszystkich + kopia JSON + odswiezenie stron
//   php ../private_html/opisy-bizuteria.php cofnij       -> przywraca poprzednie opisy
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-','„'=>'"','”'=>'"']));
$argRaw = implode(' ', array_slice($argv, 1));
$args = array_map(fn($a) => preg_replace('~[^a-z0-9=,._-]~', '', strtolower($a)), array_slice($argv, 1));
$tak = in_array('tak', $args, true); $cofnij = in_array('cofnij', $args, true);
$tylko = preg_match('~sku=([A-Za-z0-9,._-]+)~', $argRaw, $m) ? array_map('trim', explode(',', $m[1])) : [];
if (preg_match('~lista=([a-z0-9-]+)~', $argRaw, $m)) { $l = @file_get_contents('https://raw.githubusercontent.com/grabek99-cmd/patery-blog/main/sklep/listy/' . $m[1] . '.txt'); if (!$l) exit("Nie moge pobrac listy {$m[1]}\n"); $tylko = array_filter(array_map('trim', explode(',', $l))); foreach ($tylko as $i => $x) if ($x[0] === '!') { $tylko[$i] = substr($x, 1); $BEZSTAREGO[substr($x, 1)] = 1; } echo "Lista {$m[1]}: " . count($tylko) . " produktow\n"; }
$BEZZDANIA = strpos(strtolower($argRaw), 'bezzdania') !== false; // lista z ogolnikowymi opisami AI: nie przepisujemy z nich zdania
$MIN = 300; $kat = __DIR__; $BEZSTAREGO = $BEZSTAREGO ?? []; // SKU z '!' na liscie: obecny opis jest bledny - nie bierzemy z niego zdania ani kamieni
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$at = []; foreach ($p->query("SELECT attribute_code, attribute_id, backend_type, frontend_input FROM eav_attribute WHERE entity_type_id=4") as $r) $at[$r[0]] = $r;
$opt = []; foreach ($p->query("SELECT option_id, value FROM eav_attribute_option_value WHERE store_id=0") as $r) $opt[$r[0]] = $r[1];
$DS = (int)$at['description']['attribute_id'];

if ($cofnij) {
    $pl = glob("$kat/opisy-bizuteria-*.json"); rsort($pl); if (!$pl) exit("Brak kopii\n");
    $kop = json_decode(file_get_contents($pl[0]), true);
    foreach ($kop as $r) {
        if ($r['old'] === null) $p->prepare("DELETE FROM catalog_product_entity_text WHERE attribute_id=? AND store_id=? AND entity_id=?")->execute([$DS, $r['s'], $r['e']]);
        else $p->prepare("INSERT INTO catalog_product_entity_text (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)")->execute([$DS, $r['s'], $r['e'], $r['old']]);
    }
    rename($pl[0], $pl[0] . '.cofniete'); $ids = array_unique(array_column($kop, 'e')); echo "Przywrocono " . count($kop) . " opisow\n"; goto koniec;
}

$val = function ($e, $code) use ($p, $at, $opt) {
    if (!isset($at[$code])) return null; [$k, $id, $bt, $fi] = $at[$code]; if ($bt === 'static') return null;
    $v = $p->query("SELECT value FROM catalog_product_entity_$bt WHERE entity_id=$e AND attribute_id=$id AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1")->fetchColumn();
    if ($v === false || $v === null || $v === '') return null;
    if (in_array($fi, ['select', 'multiselect'], true)) $v = implode(', ', array_map(fn($x) => $opt[$x] ?? $x, explode(',', (string)$v)));
    return trim((string)$v);
};
$tekst = fn($h) => trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(preg_replace('~<(br|/p|/li|/h\d)[^>]*>~i', ' ', (string)$h)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$liczba = fn($v) => $v === null ? null : rtrim(rtrim(number_format((float)str_replace(',', '.', $v), 2, ',', ''), '0'), ',');

// rodzaje: [wzorzec w nazwie/kategorii, mianownik, liczba mnoga?, zdania (warianty)]
$RODZ = [
 ['~obrącz~iu', 'obrączka', false, ['To symbol miłości i wierności – idealna na ślub, rocznicę lub jako prezent dla ukochanej osoby.', 'Klasyczna forma sprawia, że pasuje zarówno na ślub, jak i do codziennych stylizacji.']],
 ['~sygnet~iu', 'sygnet', false, ['Sygnet to biżuteria z charakterem – elegancki dodatek na co dzień i ponadczasowy prezent na urodziny czy jubileusz.', 'Wyrazista forma sygnetu sprawia, że to biżuteria, która zostaje na lata i dobrze się dziedziczy.']],
 ['~pierścion~iu', 'pierścionek', false, ['To piękny prezent na urodziny, imieniny, rocznicę lub zaręczyny – biżuteria, która cieszy przez lata.', 'Pierścionek pasuje zarówno do codziennych stylizacji, jak i na wyjątkowe okazje, a jako prezent zawsze robi wrażenie.', 'Złoty pierścionek to ponadczasowy upominek – na urodziny, Dzień Matki, rocznicę albo po prostu bez okazji.']],
 ['~kolczyk~iu', 'kolczyki', true, ['Złote kolczyki to jeden z najczęściej wybieranych prezentów – na urodziny, imieniny, święta czy komunię.', 'Pasują zarówno do codziennych stylizacji, jak i do wieczorowej kreacji.', 'To elegancki dodatek, który podkreśli urodę i dopełni każdą stylizację.']],
 ['~łańcusz~iu', 'łańcuszek', false, ['Łańcuszek można nosić solo albo z zawieszką lub medalikiem – to biżuteria na każdy dzień i świetny pomysł na prezent.', 'Złoty łańcuszek to klasyka, która nigdy nie wychodzi z mody – idealny na prezent na urodziny, komunię czy osiemnastkę.']],
 ['~bransolet~iu', 'bransoletka', false, ['Bransoletka pięknie podkreśla nadgarstek i dobrze łączy się z zegarkiem czy innymi bransoletkami.', 'To lekki, elegancki dodatek na co dzień i trafiony prezent na każdą okazję.']],
 ['~naszyjnik|kolia~iu', 'naszyjnik', false, ['Naszyjnik dopełni zarówno codzienną, jak i wieczorową stylizację – to biżuteria, która zawsze przyciąga wzrok.', 'Elegancki naszyjnik to trafiony prezent na urodziny, rocznicę czy święta.']],
 ['~medalik~iu', 'medalik', false, ['Złoty medalik to tradycyjny prezent na chrzest, pierwszą komunię lub bierzmowanie – pamiątka na całe życie.', 'Medalik najczęściej wybierany jest na chrzest i komunię; można go nosić na łańcuszku przez lata.']],
 ['~krzyż~iu', 'krzyżyk', false, ['Złoty krzyżyk to tradycyjny prezent na chrzest, komunię lub bierzmowanie – pamiątka, która zostaje na całe życie.', 'Krzyżyk na łańcuszku to symbol wiary i piękny prezent od rodziców chrzestnych lub dziadków.']],
 ['~zawiesz|przywiesz|wisior|literk|charms|serduszk|serce|aniołek|koniczyn|zodiak|gwiazdk~iu', 'zawieszka', false, ['Zawieszkę można nosić na łańcuszku lub bransoletce – to drobny, ale osobisty prezent na każdą okazję.', 'Zawieszka pozwala odmienić wygląd łańcuszka i jest świetnym pomysłem na upominek.']],
 ['~brosz~iu', 'broszka', false, ['Broszka to elegancki akcent, który odmieni marynarkę, płaszcz lub sukienkę.']],
 ['~spink~iu', 'spinki do mankietów', true, ['Złote spinki to elegancki prezent dla mężczyzny – na ślub, jubileusz czy awans.']],
 ['~zegar~iu', 'zegarek', false, ['Złoty zegarek to prezent na lata – na jubileusz, ślub lub wyjątkową rocznicę.']],
];
$typ = function ($nazwa, $kat) use ($RODZ) { foreach ($RODZ as $r) if (preg_match($r[0], $nazwa)) return $r; foreach ($RODZ as $r) if (preg_match($r[0], $kat)) return $r; return [null, 'wyrób jubilerski', false, ['To elegancka złota biżuteria – na co dzień i na prezent.']]; };
$kn = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='name' AND entity_type_id=3")->fetchColumn();

$buduj = function ($e, $sku) use ($val, $tekst, $liczba, $typ, $p, $kn, $MIN, &$BEZSTAREGO, $BEZZDANIA) {
    $nazwa = $val($e, 'name'); $opis = $val($e, 'description'); $meta = (string)$val($e, 'meta_description');
    $kat = (string)$p->query("SELECT GROUP_CONCAT(v.value SEPARATOR ' / ') FROM catalog_category_product cp JOIN catalog_category_entity_varchar v ON v.entity_id=cp.category_id AND v.attribute_id=$kn AND v.store_id=0 WHERE cp.product_id=$e")->fetchColumn();
    $t = isset($BEZSTAREGO[$sku]) ? '' : $tekst($opis);
    if (preg_match('~zegar|\bstal|tytan|chirurg~iu', $nazwa)) return [null, 'pominiety (zegarek/stal)'];
    $srebro = preg_match('~srebr|\b925\b~iu', $nazwa . ' ' . $kat) && !preg_match('~złot|zlot~iu', $nazwa);
    $czysta = trim(preg_replace('~\s*\b(ren|rod)[- ]?\d+\b~iu', '', $nazwa));
    [$_, $rodz, $mn, $zd] = $typ($nazwa, $kat);
    // zdanie z opisu Rodium: wyrzucamy powtorzenia nazwy i standardowe formulki
    $det = str_ireplace([$nazwa, $czysta], '', $t);
    $det = preg_replace(['~\b(Waga|Masa)[^|.]*?(\d+[.,]?\d*)\s*(gram\w*|gr|g)\b\.?~iu', '~Masa wyrobu w gramach:\s*[\d.,]+~iu', '~(Szeroko|Wysoko|Długo|Średnic)\w*[^:]*:\s*[\d.,]+\s*(mm|cm)?~iu',
        '~Próba złota 585\.?|Złoto próby 585\.?|Złoto Próby 585|Państwowa (cecha|próba) probiercza( złota 585)?\.?|Pa[nń]stwowa cecha probiercza\.?|Pudełko jubilerskie w komplecie\.?|Pudełeczko w komplecie|W komplecie ozdobne pudełko\.?|Opakowanie w komplecie\.?|EAN\s*\d+\.?|Biżuteria złota posiada certyfikat oraz znak cechy państwowej próby probierczej\.?|Pierścionek wyceniony na sztuki,?\s*waga podana orientacyjnie\.?~iu',
        '~\b(ren|rod)[- ]?\d+\b~iu', '~\b(Długość|Szerokość|Wysokość|Średnica)(?!\s+otworu)(\s+\p{L}+)?\s*:?\s*\d+[.,]?\d*\s*(mm|cm)\.?~iu', '~Opakowanie jubilerskie[^.]*\.?|Pudełko[^.]*w komplecie\.?~iu', '~\|~', '~(\s*\.\s*){2,}~u', '~\s+~u'], ['', '', '', '', '', '', '', ' ', '. ', ' '], $det);
    $det = trim($det, " .,:;-|"); if ($det !== '' && mb_strlen($det) > 6) { $det = mb_strtoupper(mb_substr($det, 0, 1)) . mb_substr($det, 1); if (!preg_match('~[.!]$~u', $det)) $det .= '.'; } else $det = '';
    if (preg_match('~kolczyk~iu', $det) && !preg_match('~kolczyk~iu', $nazwa)) $det = ''; // bledne zdanie z innego produktu
    if ($BEZZDANIA) $det = '';
    $p585 = preg_match('~585~', $nazwa . ' ' . $t . ' ' . $meta . ' ' . $kat); $p375 = preg_match('~375~', $nazwa . ' ' . $t . ' ' . $meta);
    $p925 = $srebro && preg_match('~925~', $nazwa . ' ' . $t . ' ' . $meta . ' ' . $kat);
    if ($srebro) { $p585 = $p375 = 0; }
    $proba = $p585 ? '585 (14 karatów)' : ($p375 ? '375 (9 karatów)' : null);
    $kolor = $srebro ? null : $val($e, 'kolor_zlota'); $waga = $liczba($val($e, 'weight'));
    $orient = preg_match('~orientacyjn~iu', $t);
    $sz = $liczba($val($e, 'szerokosc')); $wy = $liczba($val($e, 'wysokosc')); $dl = $liczba($val($e, 'dlugosc')); $dlf = (float)str_replace(',', '.', (string)$dl);
    if ($dl && (($rodz === 'bransoletka' && ($dlf < 12 || $dlf > 30)) || (in_array($rodz, ['łańcuszek', 'naszyjnik'], true) && ($dlf < 30 || $dlf > 100)))) $dl = null; // podejrzana dlugosc - pomijamy
    $sr = $liczba($val($e, 'srednica'));
    $dIl = $val($e, 'diamenty_ilosc'); $dMa = $liczba($val($e, 'diamenty_masa')); $dBc = $val($e, 'diamenty_barwa_czystosc'); $dSz = $val($e, 'diamenty_szlif');
    $kam = []; foreach (['cyrkoni' => 'cyrkonie', 'brylant' => 'brylanty', 'diament(?!owan)' => 'diamenty', 'opal' => 'opal', 'akwamaryn' => 'akwamaryn', 'szafir' => 'szafir', 'rubin' => 'rubin', 'szmaragd' => 'szmaragd', 'topaz' => 'topaz', 'perł' => 'perła', 'onyks' => 'onyks', 'granat' => 'granat', 'ametyst' => 'kamień w kolorze ametystu', 'emali' => 'emalia', 'bursztyn' => 'bursztyn', 'kryszta' => 'kryształ', 'markazyt' => 'markazyty', 'koral' => 'koral', 'masa perłow|masą perłow|macica perłow' => 'masa perłowa', 'kame[aię]' => 'kamea'] as $k => $n) if (preg_match('~' . $k . '~iu', $nazwa . ' ' . $t)) $kam[] = $n;
    if ($dIl) $kam = array_values(array_diff($kam, ['brylanty', 'diamenty']));
    $zdlist = $srebro ? array_map(fn($z) => strtr($z, ['Złoty' => 'Srebrny', 'Złote' => 'Srebrne', 'Złota' => 'Srebrna', 'złota' => 'srebrna', 'złote' => 'srebrne', 'złoty' => 'srebrny']), $zd) : $zd; $i = crc32($sku) % count($zdlist);
    $zDod = $mn ? 'Wykonane' : ['m' => 'Wykonany', 'f' => 'Wykonana'][in_array($rodz, ['bransoletka', 'zawieszka', 'obrączka', 'broszka'], true) ? 'f' : 'm'];
    $przym = $mn ? 'złote ' : (in_array($rodz, ['bransoletka', 'zawieszka', 'obrączka', 'broszka'], true) ? 'złota ' : 'złoty ');
    $wyk = $mn ? 'wykonane' : (in_array($rodz, ['bransoletka', 'zawieszka', 'obrączka', 'broszka'], true) ? 'wykonana' : 'wykonany');
    if ($srebro) { $przym = ''; $proba = null; }
    $wstep = "<strong>$czysta</strong> to " . ($srebro ? "$rodz $wyk ze <strong>srebra" . ($p925 ? ' próby 925' : '') . '</strong>' : '') . ($srebro ? '' : ($proba ? "$rodz wykonan" . ($mn ? 'e' : (in_array($rodz, ['bransoletka', 'zawieszka', 'obrączka', 'broszka'], true) ? 'a' : 'y')) . " ze <strong>złota próby " . explode(' ', $proba)[0] . "</strong>" : $przym . $rodz)) . ($kolor ? " (kolor złota: $kolor)" : '') . '. ' . $det
        . ($dIl ? " " . ((int)$dIl >= 2 && (int)$dIl <= 4 ? 'Zdobią' : 'Zdobi') . " " . ($mn ? 'je' : (in_array($rodz, ['bransoletka', 'zawieszka', 'obrączka', 'broszka'], true) ? 'ją' : 'go')) . " $dIl " . ((int)$dIl == 1 ? 'brylant' : ((int)$dIl < 5 ? 'brylanty' : 'brylantów')) . ($dMa ? " o łącznej masie $dMa ct" : '') . '.' : '');
    $roz = preg_match('~różaniec|różańc~iu', $nazwa);
    if ($roz) { $zdlist = ['To dewocyjna pamiątka na lata – piękny prezent na chrzest, pierwszą komunię, bierzmowanie lub imieniny.']; $i = 0; }
    $wstep = preg_replace('~\s+~u', ' ', trim($wstep)) . ' ' . $zdlist[$i];
    $dane = [];
    if ($proba) $dane[] = ['Próba złota', $proba];
    if ($srebro && $p925) $dane[] = ['Próba srebra', '925'];
    if ($srebro && preg_match('~pozłac|pozlac~iu', $nazwa)) $dane[] = ['Wykończenie', 'pozłacane'];
    elseif ($srebro && preg_match('~rodowan~iu', $nazwa)) $dane[] = ['Wykończenie', 'rodowane'];
    if ($kolor) $dane[] = ['Kolor złota', $kolor];
    if ($waga) $dane[] = ['Waga', "ok. $waga g" . ($orient ? ' (orientacyjna)' : '')];
    if ($kam) $dane[] = ['Kamienie i zdobienia', implode(', ', array_unique($kam))];
    if ($dIl) $dane[] = ['Brylanty', "$dIl szt." . ($dMa ? ", łącznie $dMa ct" : '') . ($dBc ? ", barwa/czystość $dBc" : '') . ($dSz ? ", szlif $dSz" : '')];
    if ($dl) $dane[] = ['Długość', "$dl cm"];
    $wym = array_filter(['szer. ' . $sz . ' mm' => $sz, 'wys. ' . $wy . ' mm' => $wy]); if ($wym) $dane[] = ['Wymiary', implode(', ', array_keys($wym))];
    if ($sr) $dane[] = ['Średnica', "$sr mm"];
    if (!$srebro) $dane[] = ['Oznaczenie', 'państwowa cecha probiercza'];
    $dane[] = ['Opakowanie', 'pudełko jubilerskie'];
    $dane[] = ['Kod produktu', $sku];
    // --- rozbudowa SEO: H2 + sekcje H3 (dobor, prezent, pielegnacja) ---
    $fem = in_array($rodz, ['bransoletka', 'zawieszka', 'obrączka', 'broszka'], true);
    $adj = $srebro ? ($mn ? 'srebrne' : ($fem ? 'srebrna' : 'srebrny')) : ($mn ? 'złote' : ($fem ? 'złota' : 'złoty'));
    $h2 = mb_strtoupper(mb_substr($adj, 0, 1)) . mb_substr($adj, 1) . ' ' . $rodz . ($roz ? ' różaniec' : '') . ($srebro ? ($p925 ? ' próby 925' : '') : ($proba ? ' próby ' . explode(' ', $proba)[0] : '')) . ' – ' . ($roz ? 'pamiątka na chrzest, komunię i bierzmowanie' : 'na co dzień i na prezent');
    $DOB = [
        'kolczyki' => ['Drobne sztyfty i wkrętki sprawdzą się na co dzień i w pracy, a dłuższe, wiszące modele optycznie wysmuklają szyję i dodają elegancji wieczorem. Kolczyki dobrze wyglądają w komplecie z zawieszką lub pierścionkiem w tym samym kolorze metalu.', 'Przy wyborze kolczyków warto wziąć pod uwagę kształt twarzy i fryzurę – przy upiętych włosach lepiej wyeksponujesz dłuższe modele, a przy rozpuszczonych dobrze wyglądają kolczyki przylegające do ucha.'],
        'zawieszka' => ['Zawieszka najładniej prezentuje się na delikatnym łańcuszku o długości 42–45 cm – wtedy układa się tuż pod obojczykami. Można ją nosić solo albo łączyć z innymi zawieszkami na jednym łańcuszku.', 'Do zawieszki wybierz łańcuszek w tym samym kolorze metalu i o grubości dopasowanej do jej wielkości – drobna zawieszka najlepiej wygląda na cienkim splocie.'],
        'łańcuszek' => ['Długość łańcuszka dobierz do okazji: 40–45 cm układa się blisko szyi i świetnie pasuje do zawieszki, a modele 50 cm i dłuższe dobrze wyglądają na golfie czy swetrze.', 'Łańcuszek można nosić solo jako minimalistyczną ozdobę albo z zawieszką, medalikiem czy krzyżykiem. Modny jest też layering – kilka łańcuszków różnej długości noszonych razem.'],
        'naszyjnik' => ['Naszyjnik dobierz do dekoltu: krótsze modele pasują do okrągłych dekoltów i koszul, a dłuższe do dekoltów w szpic i stylizacji wieczorowych.', 'Naszyjnik to biżuteria, która od razu przyciąga wzrok – najlepiej wygląda przy prostych ubraniach w jednolitym kolorze.'],
        'pierścionek' => ['Jeśli nie znasz rozmiaru, zmierz wewnętrzną średnicę pierścionka, który już nosisz – to najprostszy sposób na dobranie właściwego rozmiaru. Palce bywają większe wieczorem i w ciepłe dni, dlatego najlepiej mierzyć je po południu.', 'Pierścionek można nosić solo albo w zestawie z obrączką lub innymi cienkimi pierścionkami – taki zestaw wygląda nowocześnie i elegancko.'],
        'bransoletka' => ['Aby dobrać długość bransoletki, zmierz obwód nadgarstka i dodaj ok. 1–2 cm luzu – bransoletka będzie wygodna i nie zsunie się z dłoni.', 'Bransoletkę można nosić solo albo łączyć z zegarkiem i innymi bransoletkami w podobnym stylu – warto trzymać się jednego koloru metalu.'],
        'medalik' => ['Medalik nosi się zwykle na łańcuszku o długości 40–50 cm, blisko serca. To pamiątka, która często przechodzi z pokolenia na pokolenie.', 'Do medalika dobierz łańcuszek o tej samej próbie i kolorze metalu – całość będzie wyglądać spójnie i posłuży przez lata.'],
        'krzyżyk' => ['Krzyżyk najczęściej nosi się na łańcuszku o długości 40–50 cm. Drobne modele sprawdzą się u dzieci i osób ceniących dyskretną biżuterię.', 'Do krzyżyka dobierz łańcuszek o tej samej próbie i kolorze metalu – całość będzie wyglądać spójnie i posłuży przez lata.'],
        'sygnet' => ['Sygnet tradycyjnie nosi się na małym palcu, choć coraz częściej także na palcu serdecznym lub wskazującym. Przed zakupem warto zmierzyć wewnętrzną średnicę noszonego pierścienia.', 'Sygnet pasuje zarówno do garnituru, jak i do codziennych stylizacji – to biżuteria z charakterem, która podkreśla indywidualny styl.'],
        'spinki do mankietów' => ['Spinki zakłada się do koszuli z mankietem francuskim (podwójnym). Najlepiej wyglądają, gdy ich kolor metalu pasuje do zegarka i spinki do krawata.', 'Spinki do mankietów to detal, który dopełnia elegancki strój – na ślub, ważne spotkanie czy uroczystą kolację.'],
        'broszka' => ['Broszkę przypnij do klapy marynarki, płaszcza, swetra lub sukienki – możesz też użyć jej do spięcia apaszki.', 'Broszka to łatwy sposób, by odświeżyć znane ubrania – jeden detal zmienia charakter całej stylizacji.'],
        'obrączka' => ['Obrączki najlepiej mierzyć po południu, gdy palce są lekko większe. Warto wybrać model wygodny do noszenia każdego dnia.', 'Obrączka to biżuteria na lata – warto postawić na trwały materiał i klasyczny kształt.'],
    ];
    $dob = $DOB[$rodz] ?? ['To uniwersalna biżuteria, którą łatwo dopasować zarówno do codziennej, jak i wieczorowej stylizacji.'];
    $dob = $dob[crc32($sku . 'd') % count($dob)];
    if ($roz && $rodz === 'pierścionek') $dob = 'Pierścionek różaniec, nazywany też dziesiątką, nosi się zwykle na palcu wskazującym lub serdecznym. Przesuwając palcem po kolejnych poprzeczkach lub kuleczkach, można odmówić dziesiątkę różańca w dowolnym miejscu. Jeśli nie znasz rozmiaru, zmierz wewnętrzną średnicę pierścionka, który już nosisz.';
    elseif ($roz && $rodz === 'bransoletka') $dob = 'Bransoletka różaniec to dyskretna forma modlitewnika, którą można nosić na co dzień. Aby dobrać długość, zmierz obwód nadgarstka i dodaj ok. 1–2 cm luzu.';
    if ($srebro) {
        $piel = preg_match('~rodowan~iu', $nazwa) ? 'Rodowana powłoka chroni srebro przed ciemnieniem i nadaje mu jasny, trwały połysk. Biżuterię przecieraj miękką, suchą ściereczką i chroń przed perfumami, chlorem oraz kosmetykami. Przechowuj ją w suchym miejscu, najlepiej w zamkniętym pudełku.' : 'Srebro z czasem naturalnie ciemnieje – to normalne zjawisko. Biżuterię przecieraj miękką ściereczką do srebra i chroń przed perfumami, chlorem oraz kosmetykami. Przechowuj ją w suchym miejscu, najlepiej w zamkniętym pudełku.';
        if (preg_match('~pozłac|pozlac|rodowan~iu', $nazwa)) $piel .= ' Powłoki ' . (preg_match('~pozłac|pozlac~iu', $nazwa) ? 'pozłacanej' : 'rodowanej') . ' nie czyść pastami ani ściereczkami ściernymi.';
    } else {
        $piel = 'Złoto jest odporne na korozję, ale warto zdejmować biżuterię przed basenem, sprzątaniem i ćwiczeniami. Do czyszczenia wystarczy ciepła woda z odrobiną łagodnego mydła i miękka ściereczka. Przechowuj ją osobno, by uniknąć zarysowań.';
    }
    if (in_array('bursztyn', $kam, true)) $piel .= ' Bursztyn jest delikatny – chroń go przed upadkiem, wysoką temperaturą i alkoholem (także w perfumach).';
    elseif ($kam) $piel .= ' Elementy z kamieniami czyść delikatnie i unikaj uderzeń.';
    $h = '<h2>' . htmlspecialchars($h2, ENT_NOQUOTES) . '</h2><p>' . htmlspecialchars($wstep, ENT_NOQUOTES) . '</p>';
    $h = str_replace(['&lt;strong&gt;', '&lt;/strong&gt;'], ['<strong>', '</strong>'], $h);
    $h .= '<h3>Dane produktu</h3><ul>' . implode('', array_map(fn($d) => '<li><strong>' . $d[0] . ':</strong> ' . htmlspecialchars($d[1], ENT_NOQUOTES) . '</li>', $dane)) . '</ul>';
    $h .= '<h3>Jak nosić i dobrać</h3><p>' . $dob . '</p>';
    $h .= '<h3>Pielęgnacja</h3><p>' . $piel . '</p>';
    $h .= '<h3>Pakowanie i prezent</h3><p>Biżuterię wysyłamy w eleganckim pudełku jubilerskim, gotową do wręczenia. Do prezentu możesz dołączyć <strong>grawerowaną tabliczkę z własną dedykacją</strong> – treść wpisz przy zamówieniu.</p>';
    return [$h, $rodz];
};

$ST = (int)$at['status']['attribute_id']; $VI = (int)$at['visibility']['attribute_id'];
$rows = $p->query("SELECT e.entity_id id, TRIM(e.sku) sku, (SELECT value FROM catalog_product_entity_text WHERE entity_id=e.entity_id AND attribute_id=$DS AND store_id=0) d0,
    (SELECT value FROM catalog_product_entity_text WHERE entity_id=e.entity_id AND attribute_id=$DS AND store_id=1) d1
    FROM catalog_product_entity e WHERE (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$ST AND store_id=0)=1
    AND (SELECT value FROM catalog_product_entity_int WHERE entity_id=e.entity_id AND attribute_id=$VI AND store_id=0) IN (2,4)")->fetchAll(PDO::FETCH_ASSOC);
$do = [];
foreach ($rows as $r) {
    if ($tylko && !in_array($r['sku'], $tylko, true)) continue;
    $d = $r['d1'] ?? $r['d0'];
    if (strpos((string)$d, 'data-content-type=') !== false) continue;
    if (!$tylko && mb_strlen($tekst($d)) >= $MIN) continue;
    $do[] = $r;
}
echo "Produktow z brakujacym lub krotkim opisem (< $MIN znakow): " . count($do) . "\n\n";
$plan = []; $licz = []; $pok = []; $krotkie = 0;
foreach ($do as $r) {
    [$h, $rodz] = $buduj((int)$r['id'], $r['sku']); $licz[$rodz] = ($licz[$rodz] ?? 0) + 1;
    if ($h === null) continue;
    if (mb_strlen($tekst($h)) < $MIN) $krotkie++;
    $plan[] = [$r, $h];
    $ile[$rodz] = ($ile[$rodz] ?? 0) + 1; $pokS = $pokS ?? 0; if (count($tylko) > 20 && $ile[$rodz] <= 2 && count($pok) < 14) $pok[$rodz . count($pok)] = [$r['sku'], $h]; elseif (($tylko && count($tylko) <= 20 && count($pok) < 10) || (!isset($pok[$rodz]) && count($pok) < 5)) $pok[$rodz . count($pok)] = [$r['sku'], $h];
}
arsort($licz); echo "Rodzaje: " . implode(', ', array_map(fn($k, $v) => "$k $v", array_keys($licz), $licz)) . "\nNowych opisow krotszych niz $MIN znakow: $krotkie\n";
foreach ($pok as [$s, $h]) { echo "\n===== $s =====\n" . trim(preg_replace(['~</p>|</li>|</h3>|</h2>~', '~<li>~', '~<[^>]+>~', '~[ \t]+~'], ["\n", '  - ', '', ' '], $h)) . "\n"; }
if (!$tak) exit("\nPodglad - nic nie zmieniono. Zapis wszystkich: dopisz tak\n");
$kop = []; $u = $p->prepare("INSERT INTO catalog_product_entity_text (attribute_id, store_id, entity_id, value) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)");
foreach ($plan as [$r, $h]) { $kop[] = ['e' => (int)$r['id'], 's' => 0, 'old' => $r['d0']]; if ($r['d1'] !== null) $kop[] = ['e' => (int)$r['id'], 's' => 1, 'old' => $r['d1']]; }
file_put_contents("$kat/opisy-bizuteria-" . date('Ymd-His') . ".json", json_encode($kop, JSON_UNESCAPED_UNICODE));
foreach ($plan as [$r, $h]) { $u->execute([$DS, 0, $r['id'], $h]); if ($r['d1'] !== null) $u->execute([$DS, 1, $r['id'], $h]); }
$ids = array_map(fn($x) => (int)$x[0]['id'], $plan); echo "\nZapisano " . count($plan) . " opisow\n";
koniec:
require getcwd() . '/app/bootstrap.php';
$om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
try { $om->get(\Magento\Framework\Indexer\IndexerRegistry::class)->get('catalogsearch_fulltext')->reindexList(array_values($ids)); } catch (\Throwable $e) {}
foreach (array_chunk(array_map(fn($i) => 'cat_p_' . (int)$i, array_values($ids)), 100) as $ch) { try { $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($ch); } catch (\Throwable $e) {} try { $om->get(\Magento\Framework\App\CacheInterface::class)->clean($ch); } catch (\Throwable $e) {} usleep(200000); }
echo date('Y-m-d H:i') . " odswiezono strony " . count($ids) . " produktow\n";
