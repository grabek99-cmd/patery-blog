<?php
// kolor-zlota.php - uzupelnia PUSTY atrybut kolor_zlota produktow z wybranych kategorii (z podkategoriami).
// Zrodla: 1) XML Rodium (var/rodium/products.xml, pole kolor_zlota, SKU = ROD-<nr>), 2) nazwa i opis produktu.
// Istniejacych wartosci NIE zmienia. Produkty bez rozpoznanego koloru zostaja puste.
// Uruchamiane w public_html superpromocji:
//   php ../private_html/kolor-zlota.php 6          -> podglad (NIC NIE ZMIENIA)
//   php ../private_html/kolor-zlota.php 6 tak      -> zapis (lista w private_html)
//   php ../private_html/kolor-zlota.php cofnij     -> usuwa wartosci wpisane ostatnim zapisem
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html'; $a1 = $argv[1] ?? ''; $zapis = ($argv[2] ?? '') === 'tak';
$tP = (int)$p->query("SELECT entity_type_id FROM {$x}eav_entity_type WHERE entity_type_code='catalog_product'")->fetchColumn();
$at = function ($kod) use ($p, $x, $tP) { $s = $p->prepare("SELECT attribute_id, backend_type, frontend_input FROM {$x}eav_attribute WHERE attribute_code=? AND entity_type_id=?"); $s->execute([$kod, $tP]); return $s->fetch(PDO::FETCH_ASSOC); };
$ak = $at('kolor_zlota'); if (!$ak) exit("Brak atrybutu kolor_zlota\n");
$tab = "{$x}catalog_product_entity_" . ($ak['backend_type'] === 'varchar' ? 'varchar' : 'int');
$rel = $p->query("SHOW COLUMNS FROM {$x}catalog_product_entity LIKE 'row_id'")->fetch() ? 'row_id' : 'entity_id';

if ($a1 === 'cofnij') {
    $k = glob("$priv/kolor-zlota-wpisane-*.json"); sort($k); $f = end($k); if (!$f) exit("Brak zapisu do cofniecia\n");
    $n = 0; $del = $p->prepare("DELETE FROM $tab WHERE attribute_id=? AND store_id=0 AND $rel=?");
    foreach (json_decode(file_get_contents($f), true) as $rid) { $del->execute([$ak['attribute_id'], $rid]); $n += $del->rowCount(); }
    rename($f, "$f.cofniete"); exit("Usunieto wartosci: $n (z $f)\n");
}
$kat = array_filter(array_map('intval', explode(',', $a1))); if (!$kat) exit("Podaj ID kategorii, np. 6\n");

// opcje atrybutu
$opcje = [];
foreach ($p->query("SELECT o.option_id, v.value FROM {$x}eav_attribute_option o JOIN {$x}eav_attribute_option_value v ON v.option_id=o.option_id AND v.store_id=0 WHERE o.attribute_id=" . (int)$ak['attribute_id']) as $o) $opcje[(int)$o['option_id']] = $o['value'];
echo "Opcje atrybutu kolor_zlota: " . implode(', ', array_map(fn($id, $v) => "$v (#$id)", array_keys($opcje), $opcje)) . "\n";
$norm = function ($s) { $s = mb_strtolower(trim($s)); return strtr($s, ['ż' => 'z', 'ź' => 'z', 'ó' => 'o', 'ł' => 'l', 'ą' => 'a', 'ę' => 'e', 'ś' => 's', 'ć' => 'c', 'ń' => 'n']); };
// rozpoznanie koloru z tekstu -> klucz: zolty / bialy / rozowy / dwukolor
$klucz = function ($t) use ($norm) {
    $t = $norm($t); $z = (bool)preg_match('~zolt|yellow~', $t); $b = (bool)preg_match('~bial|white~', $t); $r = (bool)preg_match('~rozow|rose|pink|czerwon~', $t);
    if (preg_match('~dwukolor|dwu-kolor|bicolor|trzykolor|trojkolor|tricolor~', $t) || ($z + $b + $r) > 1) return 'dwukolor';
    return $z ? 'zolty' : ($b ? 'bialy' : ($r ? 'rozowy' : ''));
};
$opcjaDla = [];
foreach ($opcje as $id => $v) { $k = $klucz($v); if ($k !== '' && !isset($opcjaDla[$k])) $opcjaDla[$k] = $id; }
echo "Dopasowanie: " . json_encode(array_map(fn($id) => $opcje[$id], $opcjaDla), JSON_UNESCAPED_UNICODE) . "\n";

// XML Rodium
$xml = [];
$parser = getcwd() . '/app/code/Hurtownia/Rodium/Model/Feed/Parser.php'; $plik = getcwd() . '/var/rodium/products.xml';
if (is_file($parser) && is_file($plik)) {
    require_once $parser; $r = (new Hurtownia\Rodium\Model\Feed\Parser)->parse(file_get_contents($plik));
    foreach ($r as $nr => $it) { $v = trim((string)($it['kolor_zlota'] ?? '')); if ($v !== '') $xml['ROD-' . ($it['nr_kat'] ?? $nr)] = $v; }
    echo "XML Rodium: produktow z kolorem zlota: " . count($xml) . " (plik z " . date('Y-m-d H:i', filemtime($plik)) . ")\n";
} else echo "UWAGA: brak XML Rodium lub parsera - kolor tylko z nazwy/opisu\n";

// produkty
$ids = [];
foreach ($kat as $k) { $s = $p->prepare("SELECT entity_id FROM {$x}catalog_category_entity WHERE entity_id=? OR path LIKE ?"); $s->execute([$k, "%/$k/%"]); foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) $ids[$id] = 1; }
$in = implode(',', array_keys($ids)) ?: '0';
$prod = $p->query("SELECT DISTINCT e.entity_id, e.$rel AS rid, e.sku FROM {$x}catalog_category_product cp JOIN {$x}catalog_product_entity e ON e.entity_id=cp.product_id WHERE cp.category_id IN ($in) ORDER BY e.entity_id")->fetchAll(PDO::FETCH_ASSOC);
$aN = $at('name')['attribute_id']; $aD = $at('description')['attribute_id']; $aS = $at('short_description')['attribute_id'];
$sN = $p->prepare("SELECT value FROM {$x}catalog_product_entity_varchar WHERE $rel=? AND attribute_id=? AND store_id IN (0,1) ORDER BY store_id DESC LIMIT 1");
$sO = $p->prepare("SELECT GROUP_CONCAT(value SEPARATOR ' ') FROM {$x}catalog_product_entity_text WHERE $rel=? AND attribute_id IN (?,?) AND store_id IN (0,1)");
$sJ = $p->prepare("SELECT COUNT(*) FROM $tab WHERE $rel=? AND attribute_id=? AND value IS NOT NULL AND value<>''");
$ins = $p->prepare("INSERT INTO $tab (attribute_id, store_id, $rel, value) VALUES (?,0,?,?) ON DUPLICATE KEY UPDATE value=IF(value IS NULL OR value='', VALUES(value), value)");
$stat = ['juz ma' => 0]; $wpisane = []; $xmlWart = []; $przyk = []; $brak = 0;
foreach ($prod as $r) {
    $sJ->execute([$r['rid'], $ak['attribute_id']]); if ($sJ->fetchColumn()) { $stat['juz ma']++; continue; }
    $zr = ''; $k = '';
    if (isset($xml[$r['sku']])) { $xmlWart[$xml[$r['sku']]] = ($xmlWart[$xml[$r['sku']]] ?? 0) + 1; $k = $klucz($xml[$r['sku']]); $zr = 'XML'; }
    if ($k === '') {
        $sN->execute([$r['rid'], $aN]); $naz = (string)$sN->fetchColumn();
        if (preg_match('~(bia[łl]|[żz][óo][łl]t|r[óo][żz]ow)\w*\s+z[łl]o~iu', $naz, $m)) { $k = $klucz($naz); $zr = 'nazwa'; }
        if ($k === '') { $sO->execute([$r['rid'], $aD, $aS]); $op = html_entity_decode(strip_tags((string)$sO->fetchColumn()), ENT_QUOTES, 'UTF-8');
            preg_match_all('~(bia[łl]|[żz][óo][łl]t|r[óo][żz]ow)\w*\s+z[łl]o\w*~iu', $op, $mm); if ($mm[0]) { $k = $klucz(implode(' ', array_unique(array_map('mb_strtolower', $mm[0])))); $zr = 'opis'; } }
    }
    $opt = $opcjaDla[$k] ?? null;
    if ($k === '' || !$opt) { $brak++; $et = 'nierozpoznane - zostaja puste' . ($k ? " ($k - brak takiej opcji)" : ''); $stat[$et] = ($stat[$et] ?? 0) + 1; if (count($przyk[$et] ?? []) < 5) $przyk[$et][] = $r['sku']; continue; }
    $et = $opcje[$opt] . " [$zr]"; $stat[$et] = ($stat[$et] ?? 0) + 1;
    if (count($przyk[$et] ?? []) < 3) $przyk[$et][] = $r['sku'];
    if ($zapis) { $ins->execute([$ak['attribute_id'], $r['rid'], $opt]); $wpisane[] = $r['rid']; }
}
if ($xmlWart) { arsort($xmlWart); echo "\nWartosci kolor_zlota w XML (dla tych produktow): " . json_encode($xmlWart, JSON_UNESCAPED_UNICODE) . "\n"; }
echo "\nProduktow w kategoriach: " . count($prod) . "\n"; arsort($stat);
foreach ($stat as $k => $n) echo "  $k: $n" . (isset($przyk[$k]) ? '   np. ' . implode(', ', $przyk[$k]) : '') . "\n";
if ($zapis && $wpisane) { $f = "$priv/kolor-zlota-wpisane-" . date('Ymd-His') . '.json'; file_put_contents($f, json_encode($wpisane)); echo "\nZapisano " . count($wpisane) . " wartosci. Lista: $f\n"; }
elseif (!$zapis) echo "\nPodglad - nic nie zmieniono. Zapis: dopisz tak\n";
