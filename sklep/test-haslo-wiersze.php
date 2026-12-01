<?php
// test-haslo-wiersze.php - pokazuje wszystkie zapisy hasla FishPig w bazie sklepu (tylko odciski). NIC NIE ZMIENIA.
require getcwd() . '/app/bootstrap.php';
$o = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$enc = $o->get(\Magento\Framework\Encryption\EncryptorInterface::class);
$r = $o->get(\Magento\Framework\App\ResourceConnection::class); $db = $r->getConnection();
$rows = $db->fetchAll("SELECT config_id, scope, scope_id, path, value, updated_at FROM " . $r->getTableName('core_config_data') . " WHERE path LIKE 'wordpress/%' ORDER BY path, scope, scope_id");
foreach ($rows as $w) {
    $v = (string)$w['value'];
    $pok = strpos($w['path'], 'password') !== false ? 'odcisk=' . substr(sha1($enc->decrypt($v)), 0, 8) . ' (zaszyfr. dl ' . strlen($v) . ')' : $v;
    echo "{$w['scope']}/{$w['scope_id']}  {$w['path']}  $pok  {$w['updated_at']}\n";
}
$s = $o->get(\Magento\Store\Model\StoreManagerInterface::class)->getStore('en');
echo "widok en: id=" . $s->getId() . "\n";
$env = include getcwd() . '/app/etc/env.php';
echo isset($env['system']) ? "UWAGA: env.php ma sekcje 'system' z ustawieniami: " . json_encode(array_keys($env['system'])) . "\n" : "env.php: brak zablokowanych ustawien\n";
