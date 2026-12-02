<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Plugin\Framework\App;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Model\Config;
use Infrangible\AiTraffic\Model\Counter;
use Infrangible\AiTraffic\Model\Crawlers;
use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Counts the visits of AI crawlers on the storefront. Runs before Magento's built-in page cache, so that pages from
 * the cache are counted as well; pages that Varnish answers from its cache do not reach Magento.
 */
class CountCrawler
{
    /**
     * @param Config $config
     * @param Crawlers $crawlers
     * @param Counter $counter
     * @param StoreManagerInterface $storeManager
     * @param Variables $variables
     */
    public function __construct(
        protected Config $config,
        protected Crawlers $crawlers,
        protected Counter $counter,
        protected StoreManagerInterface $storeManager,
        protected Variables $variables
    ) {
    }

    /**
     * Counts the request if it comes from an AI crawler.
     *
     * @param FrontControllerInterface $subject
     * @param RequestInterface $request
     *
     * @return void
     * @noinspection PhpUnusedParameterInspection
     */
    public function beforeDispatch(FrontControllerInterface $subject, RequestInterface $request): void
    {
        if (! $request instanceof Http) {
            return;
        }

        $crawler = $this->crawlers->findCrawler((string)$request->getHeader('User-Agent'));

        if ($crawler === null) {
            return;
        }

        try {
            $storeId = $this->variables->intValue($this->storeManager->getStore()->getId());
        } catch (NoSuchEntityException) {
            return;
        }

        if ($this->config->isEnabled($storeId)) {
            $this->counter->count(
                Counter::KIND_CRAWLER,
                $crawler,
                $this->counter->getPageType($request->getPathInfo()),
                $storeId
            );
        }
    }
}
