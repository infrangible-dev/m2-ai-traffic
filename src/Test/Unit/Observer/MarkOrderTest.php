<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Test\Unit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Model\Source;
use Infrangible\AiTraffic\Observer\MarkOrder;
use Infrangible\AiTraffic\Test\Unit\ConfigTestCase;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;

/**
 * Tests the AI assistant on orders.
 */
class MarkOrderTest extends ConfigTestCase
{
    /**
     * The assistant of the session is saved on the order.
     */
    public function testMarksTheOrder(): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getStoreId')->willReturn('1');
        $order->expects($this->once())->method('setData')->with('ai_source', 'chatgpt');

        $this->createObserver('chatgpt', '1')->execute($this->createEvent($order));
    }

    /**
     * Without assistant in the session or with disabled counting, the order stays as it is.
     */
    public function testKeepsOtherOrders(): void
    {
        foreach ([[null, '1'], ['chatgpt', '0']] as [$assistant, $enabled]) {
            $order = $this->createMock(Order::class);
            $order->method('getStoreId')->willReturn('1');
            $order->expects($this->never())->method('setData');

            $this->createObserver($assistant, $enabled)->execute($this->createEvent($order));
        }
    }

    /**
     * Creates the observer with the assistant of the session.
     *
     * @param string|null $assistant
     * @param string $enabled
     *
     * @return MarkOrder
     */
    private function createObserver(?string $assistant, string $enabled): MarkOrder
    {
        $source = $this->createStub(Source::class);
        $source->method('get')->willReturn($assistant);

        return new MarkOrder($source, $this->createConfig(['general/enable' => $enabled]), new Variables());
    }

    /**
     * Creates the observer argument of the event with the order.
     *
     * @param Order $order
     *
     * @return Observer
     */
    private function createEvent(Order $order): Observer
    {
        return new Observer(['event' => new Event(['order' => $order])]);
    }
}
