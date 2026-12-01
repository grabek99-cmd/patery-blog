<?php
declare(strict_types=1);

namespace Patery\FishPigStoreDb\Model;

use Magento\Store\Model\ScopeInterface;

/**
 * Dane bazy WordPressa (tryb External) czytane z ustawien BIEZACEGO widoku sklepu.
 * Widoki bez wlasnych ustawien dziedzicza ustawienia ogolne - dzialaja jak dotad.
 */
class ExternalConfig extends \FishPig\WordPress\App\Integration\Mode\External\Config
{
    private $storeManager;
    private $scopeConfigStore;
    private $encryptorStore;

    public function __construct(
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Framework\Encryption\EncryptorInterface $encryptor,
        \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
        parent::__construct($scopeConfig, $encryptor);
        $this->scopeConfigStore = $scopeConfig;
        $this->encryptorStore = $encryptor;
        $this->storeManager = $storeManager;
    }

    public function getDatabaseConfig(): array
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        $config = (array)$this->scopeConfigStore->getValue('wordpress/mode_external_db', ScopeInterface::SCOPE_STORE, $storeId);
        if (!$config) {
            return parent::getDatabaseConfig();
        }
        if (!empty($config['password'])) {
            $config['password'] = $this->encryptorStore->decrypt($config['password']);
        }
        return $config;
    }
}
