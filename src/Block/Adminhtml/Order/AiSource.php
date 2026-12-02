<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Block\Adminhtml\Order;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Model\Assistants;
use Infrangible\AiTraffic\Observer\MarkOrder;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;

/**
 * Shows in the order view from which AI assistant the customer came.
 */
class AiSource extends Template
{
    /**
     * @param Context $context
     * @param OrderRepositoryInterface $orderRepository
     * @param Assistants $assistants
     * @param Variables $variables
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected OrderRepositoryInterface $orderRepository,
        protected Assistants $assistants,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the name of the assistant of the order of the page.
     *
     * @return string|null null if the customer did not come from an AI assistant
     */
    public function getAssistantName(): ?string
    {
        $orderId = $this->variables->intValue($this->getRequest()->getParam('order_id'));

        if ($orderId <= 0) {
            return null;
        }

        // the order view loads the order before, so it exists
        $order = $this->orderRepository->get($orderId);

        $code = $order instanceof Order ? $order->getData(MarkOrder::COLUMN) : null;

        if (! is_string($code) || $code === '') {
            return null;
        }

        return $this->assistants->getNames()[ $code ] ?? $code;
    }
}
