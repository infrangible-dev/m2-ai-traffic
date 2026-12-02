<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Model\Config;
use Infrangible\AiTraffic\Model\Source;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;

/**
 * Saves the AI assistant from which the customer came on the order (event sales_model_service_quote_submit_before).
 */
class MarkOrder implements ObserverInterface
{
    /** The column of the order with the code of the assistant. */
    public const COLUMN = 'ai_source';

    /**
     * @param Source $source
     * @param Config $config
     * @param Variables $variables
     */
    public function __construct(protected Source $source, protected Config $config, protected Variables $variables)
    {
    }

    /**
     * Sets the assistant of the session on the order.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');

        if (! $order instanceof Order) {
            return;
        }

        $assistant = $this->source->get();

        if ($assistant !== null && $this->config->isEnabled($this->variables->intValue($order->getStoreId()))) {
            $order->setData(self::COLUMN, $assistant);
        }
    }
}
