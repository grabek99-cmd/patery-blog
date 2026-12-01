<?php
// haslo-en.php - zapisuje ZASZYFROWANE haslo bazy angielskiego bloga dla widoku "en" (FishPig, tryb External).
// (bin/magento config:set zapisal haslo bez szyfrowania - FishPig odszyfrowywal je na smieci.)
// Uruchamiane w public_html sklepu: php ../private_html/haslo-en.php   - haslo wpisuje sie niewidocznie.
require getcwd() . '/app/bootstrap.php';
$o = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
$enc = $o->get(\Magento\Framework\Encryption\EncryptorInterface::class);
echo 'Haslo bazy blog-en: ';
system('stty -echo'); $pw = rtrim((string)fgets(STDIN), "\r\n"); system('stty echo'); echo "\n";
if ($pw === '') { echo "Puste haslo - nic nie zmieniono.\n"; exit(1); }
$o->get(\Magento\Framework\App\Config\Storage\WriterInterface::class)
  ->save('wordpress/mode_external_db/password', $enc->encrypt($pw), 'stores', 4);
$r = $o->get(\Magento\Framework\App\ResourceConnection::class);
$v = (string)$r->getConnection()->fetchOne("SELECT value FROM " . $r->getTableName('core_config_data') . " WHERE path='wordpress/mode_external_db/password' AND scope='stores' AND scope_id=4");
echo 'Zapisano. Odcisk po odszyfrowaniu: ' . substr(sha1($enc->decrypt($v)), 0, 8) . ' (zaszyfr. dl ' . strlen($v) . ")\n";
unset($pw);
