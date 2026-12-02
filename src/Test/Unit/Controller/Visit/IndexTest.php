<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Test\Unit\Controller\Visit;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Controller\Visit\Index;
use Infrangible\AiTraffic\Model\Assistants;
use Infrangible\AiTraffic\Model\Counter;
use Infrangible\AiTraffic\Model\Source;
use Infrangible\AiTraffic\Test\Unit\ConfigTestCase;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the visits sent by the script of the storefront.
 */
class IndexTest extends ConfigTestCase
{
    /**
     * A new visit from an assistant is counted and remembered for the order.
     */
    public function testCountsANewVisit(): void
    {
        $counter = $this->createMock(Counter::class);
        $counter->expects($this->once())->method('count')->with(
            Counter::KIND_VISIT,
            'perplexity',
            Counter::PAGE_OTHER,
            1
        );

        $source = $this->createMock(Source::class);
        $source->method('get')->willReturn('chatgpt');
        $source->expects($this->once())->method('set')->with('perplexity');

        $this->createController('perplexity', $counter, $source, '1')->execute();
    }

    /**
     * The same assistant in the same session, an unknown source and a disabled counting count nothing.
     */
    public function testIgnoresRepeatedAndUnknownVisits(): void
    {
        foreach ([['chatgpt', '1'], ['example', '1'], [null, '1'], ['claude', '0']] as [$param, $enabled]) {
            $counter = $this->createMock(Counter::class);
            $counter->expects($this->never())->method('count');

            $source = $this->createMock(Source::class);
            $source->method('get')->willReturn('chatgpt');
            $source->expects($this->never())->method('set');

            $this->createController($param, $counter, $source, $enabled)->execute();
        }
    }

    /**
     * Creates the controller for a request with the parameter source.
     *
     * @param string|null $param
     * @param Counter&MockObject $counter
     * @param Source&MockObject $source
     * @param string $enabled
     *
     * @return Index
     */
    private function createController(?string $param, Counter $counter, Source $source, string $enabled): Index
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn($param);

        $rawFactory = $this->createStub(RawFactory::class);
        $rawFactory->method('create')->willReturn($this->createStub(Raw::class));

        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn('1');

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return new Index(
            $request,
            $rawFactory,
            $this->createConfig(['general/enable' => $enabled]),
            new Assistants(),
            $counter,
            $source,
            $storeManager,
            new Variables()
        );
    }
}
