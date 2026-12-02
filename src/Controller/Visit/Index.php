<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Controller\Visit;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Model\Assistants;
use Infrangible\AiTraffic\Model\Config;
use Infrangible\AiTraffic\Model\Counter;
use Infrangible\AiTraffic\Model\Source;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\SessionException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Receives the visits of people coming from an AI assistant, sent by the script of the storefront: counts the visit
 * once per session and remembers the assistant for the order.
 */
class Index implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @param RequestInterface $request
     * @param RawFactory $rawFactory
     * @param Config $config
     * @param Assistants $assistants
     * @param Counter $counter
     * @param Source $source
     * @param StoreManagerInterface $storeManager
     * @param Variables $variables
     */
    public function __construct(
        protected RequestInterface $request,
        protected RawFactory $rawFactory,
        protected Config $config,
        protected Assistants $assistants,
        protected Counter $counter,
        protected Source $source,
        protected StoreManagerInterface $storeManager,
        protected Variables $variables
    ) {
    }

    /**
     * Counts the visit and answers without content.
     *
     * @return Raw
     */
    public function execute(): Raw
    {
        $result = $this->rawFactory->create();

        $result->setHttpResponseCode(204);
        $result->setContents('');

        $assistant = $this->request->getParam('source');

        if (! is_string($assistant) || ! $this->assistants->isAssistant($assistant)) {
            return $result;
        }

        try {
            $storeId = $this->variables->intValue($this->storeManager->getStore()->getId());
        } catch (NoSuchEntityException) {
            return $result;
        }

        // a reload or a second tab with the same answer is no new visit
        if (! $this->config->isEnabled($storeId) || $this->source->get() === $assistant) {
            return $result;
        }

        try {
            $this->source->set($assistant);
        } catch (SessionException) {
            return $result;
        }

        $this->counter->count(Counter::KIND_VISIT, $assistant, Counter::PAGE_OTHER, $storeId);

        return $result;
    }

    /**
     * Accepts the request without form key.
     *
     * The script runs on pages from the page cache, which have no form key. A forged request can only count a visit.
     *
     * @param RequestInterface $request
     *
     * @return InvalidRequestException|null
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * Needs no form key, see createCsrfValidationException().
     *
     * @param RequestInterface $request
     *
     * @return bool
     */
    public function validateForCsrf(RequestInterface $request): bool
    {
        return true;
    }
}
