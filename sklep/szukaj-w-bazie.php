<?php
// szukaj-w-bazie.php - szuka tekstu we wszystkich kolumnach tekstowych tabel o nazwach zwiazanych z menu, kategoriami, CMS i widgetami.
// Uruchamiane w public_html sklepu: php ../private_html/szukaj-w-bazie.php "sztucce1.jpg"
// NIC NIE ZMIENIA. Pomija tabele zamowien, klientow, koszykow i logow.
$szuk = $argv[1] ?? ''; if ($szuk === '') { exit("Podaj tekst do wyszukania\n"); }
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$kol = $p->prepare("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND DATA_TYPE IN ('varchar','text','mediumtext','longtext')
  AND (TABLE_NAME REGEXP 'navpro|navigation|menu|category|cms_|widget|swissup|easybanner|slider|core_config|design_config|layout')
  AND TABLE_NAME NOT REGEXP '^(sales|quote|customer)|(^|_)log(_|$)|report|search_query|_index|_idx|_tmp|_replica|_cl$'");
$kol->execute([$d['dbname']]); $n = 0;
foreach ($kol->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
    $pk = $p->query("SHOW KEYS FROM `$t` WHERE Key_name='PRIMARY'")->fetch(PDO::FETCH_ASSOC)['Column_name'] ?? null;
    $s = $p->prepare("SELECT " . ($pk ? "`$pk` AS id, " : "'' AS id, ") . "`$c` AS v FROM `$t` WHERE `$c` LIKE ? LIMIT 20");
    $s->execute(['%' . $szuk . '%']);
    foreach ($s as $r) {
        $n++; $v = (string)$r['v']; $i = mb_stripos($v, $szuk);
        echo "$t.$c (id {$r['id']}): ..." . str_replace(["\n", "\r"], ' ', mb_substr($v, max(0, $i - 250), 450)) . "...\n\n";
    }
}
echo "Znaleziono: $n\n";
