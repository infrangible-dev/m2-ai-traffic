<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings of the module.
 */
class Config
{
    /** The section of the settings. */
    public const SECTION = 'infrangible_aitraffic';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(protected ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * Checks whether the visits of AI crawlers and of people coming from AI assistants are counted.
     *
     * @param int|string|null $storeId null for the current store view
     *
     * @return bool
     */
    public function isEnabled(int|string|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::SECTION . '/general/enable', ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Checks whether the VCL generated for Varnish sends AI crawlers past the cache to Magento.
     *
     * Then all their visits are counted. A global setting, like the VCL.
     *
     * @return bool
     */
    public function isVarnishPassEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::SECTION . '/general/varnish_pass');
    }
}
