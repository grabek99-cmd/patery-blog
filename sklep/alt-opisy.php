<?php
// alt-opisy.php - szuka <img> bez ALT (lub z pustym ALT) w opisach kategorii i produktow z podanych adresow (sklep PL i domyslny).
// Uruchamiane w public_html sklepu:
//   php ../private_html/alt-opisy.php ../private_html/alt-adresy.txt        -> tylko podglad, NIC NIE ZMIENIA
//   php ../private_html/alt-opisy.php ../private_html/alt-adresy.txt tak    -> dodaje alt="<nazwa kategorii/produktu>" (kopia w private_html)
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$zapis = ($argv[2] ?? '') === 'tak';
$typy = ['category' => 'catalog_category', 'product' => 'catalog_product'];
$attr = function ($kod, $typ) use ($p, $x) { $s = $p->prepare("SELECT a.attribute_id FROM {$x}eav_attribute a JOIN {$x}eav_entity_type t ON t.entity_type_id=a.entity_type_id WHERE a.attribute_code=? AND t.entity_type_code=?"); $s->execute([$kod, $typ]); return (int)$s->fetchColumn(); };
$q = $p->prepare("SELECT entity_type, entity_id, target_path, redirect_type FROM {$x}url_rewrite WHERE store_id=1 AND request_path=? LIMIT 1");
$kopia = []; $zmian = 0; $znal = 0;
foreach (array_filter(array_map('trim', file($argv[1]))) as $u) {
    $rp = ltrim(parse_url($u, PHP_URL_PATH), '/');
    $q->execute([$rp]); $r = $q->fetch(PDO::FETCH_ASSOC);
    if ($r && (int)$r['redirect_type'] > 0) { $q->execute([$r['target_path']]); $r = $q->fetch(PDO::FETCH_ASSOC) ?: $r; }
    echo "\n=== $u\n";
    if (!$r || !isset($typy[$r['entity_type']])) { echo "  nie znaleziono kategorii/produktu\n"; continue; }
    $typ = $typy[$r['entity_type']]; $id = (int)$r['entity_id'];
    $tn = $typ . '_entity_varchar'; $tt = $typ . '_entity_text';
    $s = $p->prepare("SELECT value FROM {$x}$tn WHERE entity_id=? AND attribute_id=? AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1");
    $s->execute([$id, $attr('name', $typ)]); $nazwa = trim((string)$s->fetchColumn());
    echo "  " . $r['entity_type'] . " $id: $nazwa\n";
    $pola = $r['entity_type'] === 'category' ? ['description'] : ['description', 'short_description'];
    foreach ($pola as $kod) {
        $aid = $attr($kod, $typ);
        $w = $p->prepare("SELECT value_id, store_id, value FROM {$x}$tt WHERE entity_id=? AND attribute_id=?"); $w->execute([$id, $aid]);
        foreach ($w->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $h = (string)$row['value']; $n = 0;
            $nowy = preg_replace_callback('~<img\b[^>]*>~i', function ($m) use ($nazwa, &$n, $row, $kod) {
                $t = $m[0];
                if (preg_match('~\balt\s*=\s*(["\'])\s*\1~i', $t) || !preg_match('~\balt\s*=~i', $t)) {
                    $n++; preg_match('~\bsrc\s*=\s*["\']([^"\']+)~i', $t, $sm);
                    echo "  [$kod, store {$row['store_id']}] brak ALT: " . ($sm[1] ?? '(bez src)') . "\n";
                    $alt = 'alt="' . htmlspecialchars($nazwa, ENT_QUOTES, 'UTF-8') . '"';
                    $t = preg_match('~\balt\s*=~i', $t) ? preg_replace('~\balt\s*=\s*(["\'])\s*\1~i', $alt, $t, 1) : preg_replace('~^<img\b~i', '<img ' . $alt, $t, 1);
                }
                return $t;
            }, $h);
            $znal += $n;
            if ($n && $zapis) { $kopia[] = $row + ['tabela' => $tt]; $p->prepare("UPDATE {$x}$tt SET value=? WHERE value_id=?")->execute([$nowy, $row['value_id']]); $zmian += $n; }
        }
    }
}
if ($zapis && $kopia) { $f = dirname(__DIR__) . '/private_html/alt-opisy-kopia-' . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($kopia, JSON_UNESCAPED_UNICODE)); echo "\nKopia: $f\n"; }
echo "\nObrazkow bez ALT w opisach: $znal" . ($zapis ? " | poprawiono: $zmian" : " | (podglad - nic nie zmieniono; dopisz: tak)") . "\n";
if ($znal === 0) echo "Brak w opisach - obrazek bez ALT pochodzi z szablonu strony (np. baner, ikona), nie z opisu.\n";
