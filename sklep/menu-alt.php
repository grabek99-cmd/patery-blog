<?php
// menu-alt.php - dodaje opis ALT (nazwa kategorii) do obrazka kategorii w rozwijanym menu Swissup Navigationpro.
// Szablon w swissup_navigationpro_menu.dropdown_settings: <img class="xs-hide sm-hide md-show" src="..."> -> + alt="{{var remote_entity.name}}"
// Uruchamiane w public_html sklepu:
//   php ../private_html/menu-alt.php         -> podglad, NIC NIE ZMIENIA
//   php ../private_html/menu-alt.php tak     -> zapis (kopia w private_html)
//   php ../private_html/menu-alt.php cofnij  -> przywraca z ostatniej kopii
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$tryb = $argv[1] ?? ''; $dir = dirname(__DIR__) . '/private_html';
if ($tryb === 'cofnij') {
    $k = glob("$dir/menu-alt-kopia-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak kopii\n");
    foreach (json_decode(file_get_contents($f), true) as $id => $v) { $p->prepare("UPDATE {$x}swissup_navigationpro_menu SET dropdown_settings=? WHERE menu_id=?")->execute([$v, $id]); echo "Przywrocono menu $id z $f\n"; }
    exit;
}
$pk = $p->query("SHOW KEYS FROM {$x}swissup_navigationpro_menu WHERE Key_name='PRIMARY'")->fetch(PDO::FETCH_ASSOC)['Column_name'];
$rows = $p->query("SELECT `$pk` AS id, dropdown_settings AS v FROM {$x}swissup_navigationpro_menu")->fetchAll(PDO::FETCH_ASSOC);
$kopia = []; $suma = 0;
foreach ($rows as $r) {
    $v = (string)$r['v'];
    // cudzyslow moze byc zapisany z ukosnikami (JSON w JSON) - bierzemy ten sam zapis co w class=
    $nowy = preg_replace_callback('~class=((?:\\\\)*")xs-hide sm-hide md-show\1(?![^>]*\balt=)~', function ($m) {
        return 'class=' . $m[1] . 'xs-hide sm-hide md-show' . $m[1] . ' alt=' . $m[1] . '{{var remote_entity.name}}' . $m[1];
    }, $v, -1, $n);
    if (!$n) { echo "Menu {$r['id']}: brak obrazkow bez ALT\n"; continue; }
    $okPrzed = json_decode($v) !== null; $okPo = json_decode($nowy) !== null;
    if ($okPrzed && !$okPo) { echo "Menu {$r['id']}: ZMIANA PSULABY JSON - pomijam\n"; continue; }
    $i = strpos($nowy, 'alt='); echo "Menu {$r['id']}: obrazkow do poprawy: $n\n  po zmianie: ..." . substr($nowy, max(0, $i - 80), 170) . "...\n";
    $suma += $n;
    if ($tryb === 'tak') { $kopia[$r['id']] = $v; $p->prepare("UPDATE {$x}swissup_navigationpro_menu SET dropdown_settings=? WHERE `$pk`=?")->execute([$nowy, $r['id']]); }
}
if ($tryb === 'tak' && $kopia) { $f = "$dir/menu-alt-kopia-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($kopia, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); echo "\nZapisano. Kopia: $f\n"; }
elseif ($suma) echo "\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n";
