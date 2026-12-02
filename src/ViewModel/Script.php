<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\ViewModel;

use Infrangible\AiTraffic\Model\Assistants;
use Infrangible\AiTraffic\Model\Config;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The settings of the script that recognizes visits from AI assistants on the storefront.
 */
class Script implements ArgumentInterface
{
    /**
     * @param Config $config
     * @param Assistants $assistants
     * @param UrlInterface $urlBuilder
     * @param JsonHexTag $json
     */
    public function __construct(
        protected Config $config,
        protected Assistants $assistants,
        protected UrlInterface $urlBuilder,
        protected JsonHexTag $json
    ) {
    }

    /**
     * Checks whether the visits are counted in the current store view.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    /**
     * Returns the settings of the script as JSON.
     *
     * The settings are the address that receives the visits, the hosts of the assistants and their codes, which also
     * stand for themselves as value of utm_source.
     *
     * @return string
     */
    public function getConfigJson(): string
    {
        return $this->json->serialize(
            [
                'url'   => $this->urlBuilder->getUrl('aitraffic/visit'),
                'hosts' => $this->assistants->getHosts(),
                'codes' => array_keys(Assistants::ASSISTANTS)
            ]
        );
    }
}
