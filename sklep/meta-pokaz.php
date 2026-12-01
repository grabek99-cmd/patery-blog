<?php
// meta-pokaz.php - pokazuje losowe opisy meta produktow (z bazy i ze strony) do sprawdzenia.
// Uruchamiane w public_html sklepu: php ../private_html/meta-pokaz.php [STORE=4] [ILE=8]
// Nic nie zmienia. Strona pobierana z ?t=... (z pominieciem pamieci podrecznej strony).
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default'];
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password']);
$S = (int)($argv[1] ?? 4); $ile = (int)($argv[2] ?? 8);
$aMeta = (int)$p->query("SELECT attribute_id FROM eav_attribute WHERE entity_type_id=4 AND attribute_code='meta_description'")->fetchColumn();
$baza = $p->query("SELECT value FROM core_config_data WHERE path='web/secure/base_url' AND ((scope='stores' AND scope_id=$S) OR scope='default') ORDER BY scope='stores' DESC LIMIT 1")->fetchColumn();
$wiersze = $p->query("SELECT e.sku, v.value, u.request_path FROM catalog_product_entity_varchar v JOIN catalog_product_entity e ON e.entity_id=v.entity_id
  JOIN url_rewrite u ON u.entity_type='product' AND u.entity_id=v.entity_id AND u.store_id=$S AND u.redirect_type=0 AND u.metadata IS NULL
  WHERE v.attribute_id=$aMeta AND v.store_id=$S ORDER BY RAND() LIMIT $ile")->fetchAll(PDO::FETCH_NUM);
$ctx = stream_context_create(['http' => ['timeout' => 20, 'header' => "User-Agent: Mozilla/5.0 meta-pokaz\r\n"]]);
foreach ($wiersze as [$sku, $opis, $url]) {
    $adres = rtrim($baza, '/') . '/' . $url;
    $html = @file_get_contents($adres . '?t=' . mt_rand(), false, $ctx);
    $strona = ($html && preg_match('/<meta\s+name="description"\s+content="([^"]*)"/i', $html, $m)) ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') : '(nie odczytano)';
    echo "$sku  $adres\n  baza   (" . mb_strlen($opis) . " zn): $opis\n  strona: " . ($strona === $opis ? 'TAK SAMO' : $strona) . "\n\n";
}
