<?php
// test-baza-en.php - probuje polaczyc sie z baza angielskiego bloga haslem zapisanym w Magento (widok en). NIC NIE ZMIENIA.
// Uruchamiane w public_html sklepu: php ../private_html/test-baza-en.php
require getcwd() . '/app/bootstrap.php';
$o = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$c = $o->get(\Magento\Framework\App\Config\ScopeConfigInterface::class);
$pw = $o->get(\Magento\Framework\Encryption\EncryptorInterface::class)->decrypt((string)$c->getValue('wordpress/mode_external_db/password', 'store', 'en'));
$db = $c->getValue('wordpress/mode_external_db', 'store', 'en');
echo 'ustawienia en: host=' . $db['host'] . ' baza=' . $db['dbname'] . ' uzytkownik=' . $db['username'] . ' odcisk hasla=' . substr(sha1($pw), 0, 8) . "\n";
foreach (['mysql:host=127.0.0.1', 'mysql:host=localhost', 'mysql:unix_socket=/run/mysqld/mysqld.sock'] as $dsn) {
    try { new PDO("$dsn;dbname=ppnnyyuthq", 'ppnnyyuthq', $pw); echo "$dsn: POLACZONO\n"; }
    catch (Exception $e) { echo "$dsn: " . $e->getMessage() . "\n"; }
}
