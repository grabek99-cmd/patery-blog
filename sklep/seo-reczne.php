<?php
// seo-reczne.php - superpromocja: recznie napisane meta title / meta description / krotki opis / opis dla 40 produktow
// (brak lub za krotki meta opis, za krotkie tytuly, bardzo krotkie opisy, bledne krotkie opisy).
// {waga} zastepowana waga produktu ze sklepu (atrybut weight).
//   php ../private_html/seo-reczne.php          -> podglad
//   php ../private_html/seo-reczne.php tak      -> zapis
//   php ../private_html/seo-reczne.php cofnij   -> przywraca z ostatniej kopii
$arg = array_slice($argv, 1);
ob_start(fn($t) => strtr($t, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z']), 1);
$P585 = ['Próba złota' => '585'];
$D = [
 'ROD-18463' => ['t' => 'Złote kolczyki o średnicy 55,7 mm ROD-18463', 'md' => 'Złote kolczyki ROD-18463, złoto próby 585. Średnica 55,7 mm, szerokość 3 mm, waga {waga} g. Zamów w Superpromocja.pl.',
   's' => 'Złote kolczyki ze złota próby 585 o średnicy 55,7 mm i szerokości 3 mm.',
   'lead' => 'Złote kolczyki ROD-18463 wykonane ze złota próby 585. Średnica 55,7 mm sprawia, że są dobrze widoczne, a szerokość 3 mm nadaje im lekki wygląd. Pasują zarówno do codziennych, jak i wieczorowych stylizacji.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Średnica' => '55,7 mm', 'Szerokość' => '3 mm']],
 'ROD-24025' => ['t' => 'Złoty krzyżyk, złoto próby 585 ROD-24025', 'md' => 'Złoty krzyżyk ROD-24025 ze złota próby 585, waga {waga} g. Piękny prezent na chrzest, komunię lub bierzmowanie. Zamów w Superpromocja.pl.',
   's' => 'Złoty krzyżyk ze złota próby 585.',
   'lead' => 'Złoty krzyżyk ROD-24025 wykonany ze złota próby 585. To klasyczny symbol wiary, który można nosić na łańcuszku na co dzień. Dobrze sprawdzi się też jako prezent z okazji chrztu, komunii lub bierzmowania.',
   'c' => $P585 + ['Waga' => '{waga} g']],
 'ROD-25015' => ['t' => 'Złoty pierścionek różaniec z cyrkoniami Ren-25015', 'md' => 'Złoty pierścionek różaniec na palec z cyrkoniami Ren-25015, złoto próby 585, waga {waga} g. Państwowa cecha probiercza.',
   's' => 'Złoty różaniec na palec z cyrkoniami, złoto próby 585.',
   'lead' => 'Złoty pierścionek różaniec Ren-25015 to różaniec na palec zdobiony cyrkoniami, wykonany ze złota próby 585. Wyrób posiada państwową cechę probierczą. To wyjątkowa pamiątka i prezent dla osoby wierzącej.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Kamienie' => 'cyrkonie', 'Cecha probiercza' => 'państwowa']],
 'ROD-36461' => ['t' => 'Złote kolczyki matowane z grawerem półksiężyce ROD-36461', 'md' => 'Złote kolczyki ROD-36461, matowane, z błyszczącym grawerem w formie półksiężyców. Złoto 585, średnica 14,3 mm, waga {waga} g.',
   'lead' => 'Złote kolczyki ROD-36461 z matowanego złota próby 585, ozdobione błyszczącym grawerem w formie półksiężyców. Połączenie matu i połysku daje subtelny, elegancki efekt.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Średnica' => '14,3 mm', 'Szerokość' => '4,8 mm']],
 'ROD-38475' => ['t' => 'Złote kolczyki koła z rurki 44 mm ROD-38475', 'md' => 'Złote kolczyki koła z rurki ROD-38475, złoto próby 585. Średnica 44 mm, szerokość 2 mm, waga {waga} g. Zamów w Superpromocja.pl.',
   's' => 'Złote kolczyki koła z rurki, średnica 44 mm, złoto próby 585.',
   'lead' => 'Złote kolczyki koła ROD-38475 wykonane z rurki ze złota próby 585. Klasyczne koła o średnicy 44 mm są lekkie i pasują do wielu stylizacji, od codziennych po wieczorowe.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Średnica' => '44 mm', 'Szerokość' => '2 mm']],
 'ROD-3919' => ['n' => 'Złota przywieszka kropla ROD-3919', 't' => 'Złota przywieszka kropla, dmuchana ROD-3919', 'md' => 'Złota przywieszka kropla ROD-3919, pękata, dmuchana, ze złota próby 585, waga {waga} g. Zamów w Superpromocja.pl.',
   's' => 'Złota przywieszka w kształcie pękatej kropli, dmuchana, złoto próby 585.',
   'lead' => 'Złota przywieszka ROD-3919 w kształcie pękatej kropli, wykonana techniką dmuchaną ze złota próby 585. Technika dmuchana nadaje jej pełny, wypukły kształt. Pasuje do łańcuszka na co dzień i na prezent.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Kształt' => 'kropla, dmuchana']],
 'ROD-39192' => ['t' => 'Złote kolczyki koła z rurki 18 mm ROD-39192', 'md' => 'Złote kolczyki koła z rurki ROD-39192, złoto próby 585. Średnica 18 mm, waga {waga} g. Pudełko jubilerskie w komplecie.',
   's' => 'Złote kolczyki kółeczka z rurki, średnica 18 mm, złoto próby 585.'],
 'ROD-39540' => ['t' => 'Złota przywieszka, złoto próby 585 ROD-39540', 'md' => 'Złota przywieszka ROD-39540 ze złota próby 585, waga {waga} g. Delikatna zawieszka na łańcuszek. Zobacz zdjęcia i zamów w Superpromocja.pl.',
   's' => 'Złota przywieszka ze złota próby 585.',
   'lead' => 'Złota przywieszka ROD-39540 wykonana ze złota próby 585. Delikatna zawieszka, którą można nosić na łańcuszku na co dzień albo podarować jako drobny, złoty prezent. Szczegóły wzoru widać na zdjęciach.',
   'c' => $P585 + ['Waga' => '{waga} g']],
 'ROD-47289' => ['t' => 'Złote kolczyki koła z rurki 60 mm ROD-47289', 'md' => 'Złote kolczyki koła z rurki ROD-47289, złoto próby 585. Średnica 60 mm, waga {waga} g. Pudełko jubilerskie w komplecie.',
   's' => 'Złote kolczyki koła z rurki, średnica 60 mm, złoto próby 585.'],
 'ROD-48853' => ['t' => 'Złoty łańcuszek królewski pełny 50 cm Ren-48853', 'md' => 'Złoty łańcuszek pełny, splot królewski, Ren-48853. Złoto próby 585, długość 50 cm, waga {waga} g. Państwowa cecha probiercza.',
   's' => 'Złoty łańcuszek pełny, splot królewski, długość 50 cm, złoto próby 585.',
   'lead' => 'Złoty łańcuszek Ren-48853 o splocie królewskim, pełny, wykonany ze złota próby 585. Masywny splot o długości 50 cm dobrze prezentuje się samodzielnie lub z zawieszką. Wyrób posiada państwową cechę probierczą.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Długość' => '50 cm', 'Splot' => 'królewski, pełny', 'Cecha probiercza' => 'państwowa']],
 'ROD-49326' => ['t' => 'Złoty różaniec na palec, złoto 585 ROD-49326', 'md' => 'Złoty różaniec na palec ROD-49326, złoto próby 585, rozmiar 25 mm, waga {waga} g. Pudełko jubilerskie w komplecie.',
   's' => 'Złoty różaniec na palec ze złota próby 585, rozmiar 25 mm.'],
 'ROD-5285' => ['t' => 'Złoty krzyżyk, złoto próby 585 ROD-5285', 'md' => 'Złoty krzyżyk ROD-5285 ze złota próby 585, waga {waga} g. Pudełko jubilerskie w komplecie, gotowy prezent na chrzest lub komunię.',
   's' => 'Złoty krzyżyk ze złota próby 585.'],
 'ROD-5286' => ['t' => 'Złoty krzyżyk 18 mm, złoto próby 585 ROD-5286', 'md' => 'Złoty krzyżyk ROD-5286, złoto próby 585. Wymiary 9,9 x 18,3 mm, waga {waga} g. Pudełko jubilerskie w komplecie.',
   's' => 'Złoty krzyżyk ze złota próby 585, 9,9 x 18,3 mm.'],
 'ROD-5288' => ['t' => 'Złoty krzyżyk, złoto próby 585 ROD-5288', 'md' => 'Złoty krzyżyk ROD-5288 ze złota próby 585, waga {waga} g. Klasyczny symbol wiary na co dzień i na prezent. Zamów w Superpromocja.pl.',
   's' => 'Złoty krzyżyk ze złota próby 585.',
   'lead' => 'Złoty krzyżyk ROD-5288 ze złota próby 585 to niewielki, klasyczny wisiorek do noszenia na łańcuszku. Dobry pomysł na prezent z okazji chrztu, komunii lub bierzmowania.',
   'c' => $P585 + ['Waga' => '{waga} g']],
 'ROD-54296' => ['t' => 'Złote kolczyki koła z dmuchanej rurki ROD-54296', 'md' => 'Złote kolczyki koła z dmuchanej rurki ROD-54296, złoto próby 585. Średnica 48,4 mm, szerokość 2 mm, waga {waga} g.',
   'lead' => 'Złote kolczyki koła ROD-54296 wykonane z dmuchanej rurki ze złota próby 585. Dzięki dmuchanej rurce duże koła o średnicy 48,4 mm pozostają lekkie i wygodne w noszeniu.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Średnica' => '48,4 mm', 'Szerokość' => '2 mm']],
 'ROD-54451' => ['t' => 'Złoty krzyżyk z białym złotem 42 mm ROD-54451', 'md' => 'Złoty krzyżyk ROD-54451 z połączenia żółtego i białego złota próby 585. Wymiary 27 x 42,4 mm, pełny tył, waga {waga} g.',
   's' => 'Złoty krzyżyk z połączenia żółtego i białego złota próby 585, pełny tył, 27 x 42,4 mm.'],
 'ROD-55319' => ['t' => 'Złota obrączka płaska 4 mm, próba 585 ROD-55319', 'md' => 'Złota obrączka płaska ROD-55319, złoto próby 585, szerokość 4 mm, rozmiar 21. Bez lutowania, możliwy grawer. Pudełko w komplecie.'],
 'ROD-55353' => ['t' => 'Złota obrączka półokrągła 4 mm ROD-55353', 'md' => 'Złota obrączka półokrągła (beczka) ROD-55353, złoto próby 585, szerokość 4 mm, rozmiar 26. Możliwy grawer. Pudełko w komplecie.'],
 'ROD-57238' => ['t' => 'Złote kolczyki 12 mm, złoto próby 585 ROD-57238', 'md' => 'Złote kolczyki ROD-57238 ze złota próby 585: wysokość 12 mm, szerokość 2 mm, waga {waga} g. Zamów w Superpromocja.pl.',
   's' => 'Złote kolczyki ze złota próby 585, wysokość 12 mm.',
   'lead' => 'Niewielkie złote kolczyki ROD-57238 ze złota próby 585, o wysokości 12 mm i szerokości 2 mm. Delikatny rozmiar sprawdzi się na co dzień. Wzór i zapięcie widać na zdjęciach.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Wysokość' => '12 mm', 'Szerokość' => '2 mm']],
 'ROD-57876' => ['t' => 'Złoty pierścionek obrączka z cyrkoniami Ren-57876', 'md' => 'Złoty pierścionek obrączka z białymi cyrkoniami Ren-57876, złoto próby 585, waga {waga} g. Państwowa cecha probiercza.',
   's' => 'Złoty pierścionek obrączka z białymi cyrkoniami, złoto próby 585.',
   'lead' => 'Złoty pierścionek Ren-57876 w formie obrączki, zdobiony białymi cyrkoniami. Wykonany ze złota próby 585, posiada państwową cechę probierczą. Sprawdzi się na co dzień i w zestawie z innymi pierścionkami.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Kamienie' => 'białe cyrkonie', 'Cecha probiercza' => 'państwowa']],
 'ROD-57952' => ['t' => 'Złoty pierścionek obrączka z białymi cyrkoniami Ren-57952', 'md' => 'Pierścionek ze złota próby 585 w formie obrączki z białymi cyrkoniami, Ren-57952. Waga {waga} g, państwowa cecha probiercza.',
   's' => 'Złoty pierścionek obrączka z białymi cyrkoniami, złoto próby 585.',
   'lead' => 'Pierścionek Ren-57952 ze złota próby 585 w formie obrączki wysadzanej białymi cyrkoniami. Cyrkonie dodają mu blasku, a prosta forma pasuje do wielu stylizacji. Wyrób posiada państwową cechę probierczą.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Kamienie' => 'białe cyrkonie', 'Cecha probiercza' => 'państwowa']],
 'ROD-58035' => ['t' => 'Złoty pierścionek obrączka z czarnymi cyrkoniami Ren-58035', 'md' => 'Złoty pierścionek obrączka z czarnymi cyrkoniami Ren-58035, złoto próby 585, waga {waga} g. Państwowa cecha probiercza.',
   's' => 'Złoty pierścionek obrączka z czarnymi cyrkoniami, złoto próby 585.',
   'lead' => 'Złoty pierścionek Ren-58035 w formie obrączki z czarnymi cyrkoniami. Kontrast czarnych kamieni i żółtego złota próby 585 daje wyrazisty, nowoczesny efekt. Wyrób posiada państwową cechę probierczą.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Kamienie' => 'czarne cyrkonie', 'Cecha probiercza' => 'państwowa']],
 'ROD-58389' => ['t' => 'Złote kolczyki koła z grawerem Ren-58389', 'md' => 'Złote kolczyki kółeczka zdobione błyszczącym grawerem, Ren-58389. Złoto próby 585, waga {waga} g, państwowa cecha probiercza.',
   's' => 'Złote kolczyki kółeczka z błyszczącym grawerem, złoto próby 585.',
   'lead' => 'Złote kolczyki Ren-58389 w formie kółeczek, zdobione błyszczącym grawerem, który pięknie odbija światło. Wykonane ze złota próby 585, z państwową cechą probierczą.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Zdobienie' => 'błyszczący grawer', 'Cecha probiercza' => 'państwowa']],
 'ROD-59054' => ['t' => 'Złoty krzyżyk z Chrystusem z białego złota ROD-59054', 'md' => 'Złoty krzyżyk ROD-59054 z wizerunkiem Chrystusa z białego złota, próba 585. Wymiary 24,1 x 40,5 mm, pełny tył, waga {waga} g.',
   's' => 'Złoty krzyżyk z wizerunkiem Chrystusa z białego złota, próba 585, pełny tył.'],
 'ROD-59057' => ['t' => 'Złoty ażurowy krzyżyk z Chrystusem ROD-59057', 'md' => 'Ażurowy złoty krzyżyk ROD-59057 z wizerunkiem Chrystusa z białego złota, próba 585. Wymiary 19 x 26,6 mm, waga {waga} g.',
   's' => 'Ażurowy złoty krzyżyk z wizerunkiem Chrystusa z białego złota, próba 585.'],
 'ROD-59211' => ['t' => 'Złoty sygnet matowany, rozmiar 22 ROD-59211', 'md' => 'Złoty sygnet ROD-59211 z matowaniem i zdobieniem w formie kreseczek. Złoto próby 585, rozmiar 22, waga {waga} g. Pudełko w komplecie.',
   's' => 'Złoty sygnet z matowaniem i zdobieniem w kreseczki, złoto próby 585, rozmiar 22.'],
 'ROD-59212' => ['t' => 'Złota obrączka płaska ze ściętymi krawędziami ROD-59212', 'md' => 'Złota obrączka płaska ze ściętymi krawędziami ROD-59212, złoto 585, szerokość 4 mm, rozmiar 10. Możliwy grawer, pudełko w komplecie.'],
 'ROD-59631' => ['t' => 'Złote kolczyki kółeczka z diamencikami ROD-59631', 'md' => 'Małe złote kolczyki kółeczka z diamencikami ROD-59631, złoto próby 585, 7 x 10 mm, waga {waga} g. Pudełko w komplecie.',
   's' => 'Złote kolczyki kółeczka z diamencikami, złoto próby 585.'],
 'ROD-60025' => ['n' => 'Złoty medalik Święty Michał Archanioł ROD-60025', 't' => 'Złoty medalik Święty Michał Archanioł ROD-60025', 'md' => 'Złoty medalik ze Świętym Michałem Archaniołem ROD-60025, złoto próby 585, waga {waga} g. Piękny prezent na chrzest lub komunię.',
   's' => 'Złoty medalik ze Świętym Michałem Archaniołem, złoto próby 585.',
   'lead' => 'Złoty medalik ROD-60025 z wizerunkiem Świętego Michała Archanioła, wykonany ze złota próby 585. Święty Michał Archanioł jest w tradycji chrześcijańskiej obrońcą przed złem, dlatego jego medalik to częsty prezent z okazji chrztu, komunii lub bierzmowania.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Wizerunek' => 'Święty Michał Archanioł']],
 'ROD-62407' => ['t' => 'Złoty łańcuszek z owalnych i okrągłych blaszek ROD-62407', 'md' => 'Złoty łańcuszek ROD-62407 z połączonych owalnych i okrągłych blaszek. Złoto próby 585, długość 19 cm z przedłużką do 20 cm, waga {waga} g.',
   'lead' => 'Złoty łańcuszek ROD-62407 złożony z połączonych owalnych i okrągłych blaszek, wykonany ze złota próby 585. Ma długość 19 cm i przedłużkę, która pozwala wydłużyć go do 20 cm.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Długość' => '19 cm, z przedłużką do 20 cm']],
 'ROD-62408' => ['t' => 'Złote kolczyki koła z okrągłej rurki 54,5 mm ROD-62408', 'md' => 'Złote kolczyki koła z okrągłej rurki ROD-62408, złoto próby 585. Średnica 54,5 mm, szerokość 2 mm, waga {waga} g.',
   's' => 'Złote kolczyki koła z okrągłej rurki, średnica 54,5 mm, złoto próby 585.',
   'lead' => 'Złote kolczyki koła ROD-62408 wykonane z okrągłej rurki ze złota próby 585. Duże koła o średnicy 54,5 mm to wyrazisty dodatek do codziennych i wieczorowych stylizacji.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Średnica' => '54,5 mm', 'Szerokość' => '2 mm']],
 'ROD-62409' => ['t' => 'Złote kolczyki szerokie koła zatrzaskowe ROD-62409', 'md' => 'Złote kolczyki szerokie koła na zatrzask ROD-62409, złoto próby 585. Średnica 15,35 mm, szerokość 6,2 mm, waga {waga} g.',
   's' => 'Złote kolczyki szerokie koła z zapięciem zatrzaskowym, złoto próby 585.',
   'lead' => 'Złote kolczyki ROD-62409 w formie szerokich kół z wygodnym zapięciem zatrzaskowym. Wykonane ze złota próby 585, przy średnicy 15,35 mm i szerokości 6,2 mm wyglądają efektownie, a jednocześnie dobrze przylegają do ucha.',
   'c' => $P585 + ['Waga' => '{waga} g', 'Średnica' => '15,35 mm', 'Szerokość' => '6,2 mm', 'Zapięcie' => 'zatrzaskowe']],
 'ROD-9635' => ['t' => 'Mała złota przywieszka, próba 585 ROD-9635', 'md' => 'Mała złota przywieszka ROD-9635 ze złota próby 585, waga {waga} g. Delikatny dodatek do łańcuszka i drobny złoty prezent.',
   's' => 'Mała złota przywieszka ze złota próby 585.',
   'lead' => 'Mała złota przywieszka ROD-9635 ze złota próby 585. Delikatna i lekka, dobrze wygląda na cienkim łańcuszku. Szczegóły wzoru widać na zdjęciach.',
   'c' => $P585 + ['Waga' => '{waga} g']],
 // oznaczone jako "smieci w opisie" / bledy
 'ROD-38622' => ['t' => 'Pierścionek z białego złota z cyrkoniami REN-38622', 'md' => 'Pierścionek z białego złota próby 585 REN-38622 z kółeczkiem wysadzanym cyrkoniami. Rozmiar 15, waga {waga} g. Pudełko w komplecie.',
   's' => 'Pierścionek z białego złota próby 585 z cyrkoniami.', 'fix' => ['|Białe' => 'Białe', 'mnimalistycznej' => 'minimalistycznej']],
 'ROD-17129' => ['t' => 'Złote kolczyki na sztyft z sercem i cyrkoniami Ren-17129', 'md' => 'Złote kolczyki na sztyft Ren-17129 z sercem w kolorze szafiru i cyrkoniami. Złoto próby 585, waga {waga} g. Pudełko w komplecie.'],
 'ROD-59812' => ['t' => 'Złota bransoleta unisex, żółte i białe złoto ROD-59812', 'md' => 'Złota bransoleta unisex ROD-59812 z łączonych dmuchanych elementów, żółte i białe złoto 585. Długość 22 cm, waga {waga} g.',
   's' => 'Złota bransoleta unisex z dmuchanych elementów, żółte i białe złoto próby 585, długość 22 cm.'],
 'ROD-18495' => ['t' => 'Złoty medalik Święty Benedykt Ren-18495', 'md' => 'Złoty medalik Święty Benedykt Ren-18495, złoto próby 585, średnica 7,7 mm, waga {waga} g. Państwowa cecha probiercza, pudełko w komplecie.',
   's' => 'Złoty medalik ze Świętym Benedyktem, złoto próby 585, średnica 7,7 mm.'],
 'REN-21843' => ['t' => 'Złoty medalik Matka Boska Nieustającej Pomocy REN-21843', 'md' => 'Złoty medalik Matka Boska Nieustającej Pomocy REN-21843, złoto 585, 15 x 18 mm, waga {waga} g. Pełny tył, pudełko w komplecie.',
   's' => 'Złoty medalik Matka Boska Nieustającej Pomocy, złoto próby 585, 15 x 18 mm.'],
 'REN-22202' => ['t' => 'Złoty łańcuszek pancerka dmuchany 50 cm Ren-22202', 'md' => 'Złoty łańcuszek pancerka dmuchany Ren-22202, złoto próby 585, długość 50 cm, waga {waga} g. Państwowa cecha probiercza.',
   's' => 'Złoty łańcuszek pancerka, dmuchany, długość 50 cm, złoto próby 585.'],
 'REN-00012' => ['t' => 'Złota przywieszka serduszko z cyrkoniami Ren-00012', 'md' => 'Złota przywieszka serduszko z cyrkoniami Ren-00012, ażurowa, wzór szachownica. Złoto próby 585, szerokość 15 mm, waga {waga} g.',
   's' => 'Złota ażurowa przywieszka serduszko z cyrkoniami, wzór szachownica, złoto próby 585.', 'fix' => ['<Niezależnie' => 'Niezależnie']],
];

$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password']);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$A = []; foreach (['name' => 'varchar', 'meta_title' => 'varchar', 'meta_description' => 'varchar', 'short_description' => 'text', 'description' => 'text', 'weight' => 'decimal'] as $k => $t)
    $A[$k] = [(int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='$k'")->fetchColumn(), $t];
$dir = dirname(__FILE__);

if (in_array('cofnij', $arg)) {
    $pl = glob("$dir/seo-reczne-*.json"); sort($pl); if (!$pl) exit("Brak kopii.\n");
    $f = end($pl); $n = 0;
    foreach (json_decode(file_get_contents($f), true) as $r) {
        if ($r['stara'] === null) $p->prepare("DELETE FROM catalog_product_entity_{$r['typ']} WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$r['id'], $r['attr'], $r['store']]);
        else $p->prepare("UPDATE catalog_product_entity_{$r['typ']} SET value=? WHERE entity_id=? AND attribute_id=? AND store_id=?")->execute([$r['stara'], $r['id'], $r['attr'], $r['store']]);
        $n++;
    }
    rename($f, $f . '.cofniete'); exit("Przywrocono $n wartosci z " . basename($f) . "\n");
}

$KON = ' | Superpromocja.pl'; $zmiany = []; $bledy = [];
$q = $p->prepare("SELECT entity_id FROM catalog_product_entity WHERE sku=?");
foreach ($D as $sku => $d) {
    $q->execute([$sku]); $eid = (int)$q->fetchColumn(); if (!$eid) { $bledy[] = "$sku: brak produktu"; continue; }
    $w = $p->query("SELECT value FROM catalog_product_entity_decimal WHERE entity_id=$eid AND attribute_id={$A['weight'][0]} AND store_id=0")->fetchColumn();
    $waga = $w ? rtrim(rtrim(number_format((float)$w, 2, ',', ''), '0'), ',') : null;
    $nazwa = $d['n'] ?? $p->query("SELECT value FROM catalog_product_entity_varchar WHERE entity_id=$eid AND attribute_id={$A['name'][0]} AND store_id=0")->fetchColumn();
    $nowe = [];
    if (isset($d['n'])) $nowe['name'] = $d['n'];
    $t = $d['t']; if (mb_strlen($t . $KON) <= 65) $t .= $KON; $nowe['meta_title'] = $t;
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
    if (mb_strlen($nowe['meta_title'] ?? '') > 65) $bledy[] = "$sku: tytul > 65";
    if (isset($nowe['meta_description']) && (mb_strlen($nowe['meta_description']) > 160 || mb_strlen($nowe['meta_description']) < 70)) $bledy[] = "$sku: meta opis " . mb_strlen($nowe['meta_description']) . " zn.";
    foreach ($nowe + (isset($d['fix']) ? ['description' => null] : []) as $k => $v) {
        [$aid, $typ] = $A[$k];
        $wiersze = $p->query("SELECT store_id, value FROM catalog_product_entity_$typ WHERE entity_id=$eid AND attribute_id=$aid", PDO::FETCH_ASSOC)->fetchAll();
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
$f = "$dir/seo-reczne-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($zmiany, JSON_UNESCAPED_UNICODE));
echo "ZAPISANO. Kopia: " . basename($f) . "\nNa stronie po nocnym odswiezeniu (23:10).\n";
