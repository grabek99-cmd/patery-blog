<?php
// opinie-google.php - TYLKO ODCZYT (patery). Sprawdza produkty z zatwierdzonymi opiniami:
// czy produkt jest wlaczony i widoczny, oraz czy jego strona przekazuje Google oceny (aggregateRating w JSON-LD lub mikrodanych).
//   php ../private_html/opinie-google.php     -> wynik na ekranie i w var/log/opinie-google.txt
ob_start(fn($b) => strtr($b, ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'A','Ć'=>'C','Ę'=>'E','Ł'=>'L','Ń'=>'N','Ó'=>'O','Ś'=>'S','Ź'=>'Z','Ż'=>'Z','–'=>'-']), 1);
$c = (include 'app/etc/env.php')['db']['connection']['default'];
$p = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$a = fn($k) => (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE attribute_code='$k' AND entity_type_id=4")->fetchColumn();
$ST = $a('status'); $VI = $a('visibility');
$baza = rtrim((string)$p->query("SELECT value FROM core_config_data WHERE path='web/secure/base_url' AND scope='default'")->fetchColumn(), '/') ?: 'https://www.patery.com.pl';
$rows = $p->query("SELECT r.entity_pk_value e, TRIM(pe.sku) sku, COUNT(*) n,
    (SELECT value FROM catalog_product_entity_int WHERE entity_id=r.entity_pk_value AND attribute_id=$ST AND store_id=0) st,
    (SELECT value FROM catalog_product_entity_int WHERE entity_id=r.entity_pk_value AND attribute_id=$VI AND store_id=0) vi,
    (SELECT request_path FROM url_rewrite WHERE entity_type='product' AND entity_id=r.entity_pk_value AND store_id=1 AND redirect_type=0 AND metadata IS NULL LIMIT 1) url
    FROM review r JOIN catalog_product_entity pe ON pe.entity_id=r.entity_pk_value
    WHERE r.status_id=1 AND r.entity_id=1 GROUP BY r.entity_pk_value, pe.sku ORDER BY n DESC")->fetchAll(PDO::FETCH_ASSOC);
$out = ''; $s = ['razem' => 0, 'opinii' => 0, 'niewidoczne' => 0, 'ok' => 0, 'brak' => 0, 'blad' => 0];
foreach ($rows as $r) {
    $s['razem']++; $s['opinii'] += $r['n'];
    $lin = "{$r['sku']} | opinii: {$r['n']} | ";
    if ((int)$r['st'] !== 1 || !in_array((int)$r['vi'], [2, 4], true) || !$r['url']) { $s['niewidoczne']++; $out .= $lin . "PRODUKT NIEWIDOCZNY (wylaczony lub bez adresu) - opinie nie trafia do Google\n"; continue; }
    $u = "$baza/{$r['url']}";
    $ch = curl_init($u); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'Mozilla/5.0 (opinie-google test)']);
    $h = (string)curl_exec($ch); $kod = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($kod !== 200) { $s['blad']++; $out .= $lin . "BLAD strony HTTP $kod | $u\n"; continue; }
    $jsonld = preg_match('~"aggregateRating"~', $h); $micro = preg_match('~itemprop=["\']aggregateRating["\']~', $h);
    $wart = preg_match('~"ratingValue"\s*:\s*"?([\d.,]+)~', $h, $m) ? $m[1] : (preg_match('~itemprop=["\']ratingValue["\'][^>]*content=["\']([\d.,]+)~', $h, $m) ? $m[1] : '?');
    $ile = preg_match('~"(reviewCount|ratingCount)"\s*:\s*"?(\d+)~', $h, $m) ? $m[2] : (preg_match('~itemprop=["\'](reviewCount|ratingCount)["\'][^>]*content=["\'](\d+)~', $h, $m) ? $m[2] : '?');
    if ($jsonld || $micro) { $s['ok']++; $out .= $lin . "OK (" . ($jsonld ? 'JSON-LD' : 'mikrodane') . ", ocena $wart, liczba $ile) | $u\n"; }
    else { $s['brak']++; $out .= $lin . "BRAK ocen dla Google na stronie | $u\n"; }
}
@mkdir('var/log', 0775, true); file_put_contents('var/log/opinie-google.txt', $out);
echo "Produktow z opiniami: {$s['razem']} (opinii: {$s['opinii']})\n";
echo "  oceny widoczne dla Google: {$s['ok']}\n  strona BEZ ocen dla Google: {$s['brak']}\n  produkt niewidoczny: {$s['niewidoczne']}\n  blad strony: {$s['blad']}\n\n";
echo implode("\n", array_slice(explode("\n", trim($out)), 0, 12)) . "\n\nCalosc: var/log/opinie-google.txt (tylko odczyt, nic nie zmieniono)\n";
