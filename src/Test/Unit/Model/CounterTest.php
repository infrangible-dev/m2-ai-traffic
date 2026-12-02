<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Test\Unit\Model;

use Infrangible\AiTraffic\Model\Counter;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests the counting of visits.
 */
class CounterTest extends TestCase
{
    /**
     * The page type comes from the path.
     */
    public function testReturnsThePageType(): void
    {
        $counter = $this->createCounter($this->createStub(AdapterInterface::class));

        $this->assertSame(Counter::PAGE_LLMS, $counter->getPageType('/llms.txt'));
        $this->assertSame(Counter::PAGE_LLMS, $counter->getPageType('/llms-full.txt'));
        $this->assertSame(Counter::PAGE_ROBOTS, $counter->getPageType('/robots.txt'));
        $this->assertSame(Counter::PAGE_MARKDOWN, $counter->getPageType('/joust-duffle-bag.html.md'));
        $this->assertSame(Counter::PAGE_OTHER, $counter->getPageType('/joust-duffle-bag.html'));
        $this->assertSame(Counter::PAGE_OTHER, $counter->getPageType('/'));
    }

    /**
     * A visit adds one to the number of its day, store view, source and page type.
     */
    public function testAddsOne(): void
    {
        $connection = $this->createMock(AdapterInterface::class);

        $connection->expects($this->once())->method('insertOnDuplicate')->with(
            'infrangible_aitraffic',
            [
                'day'       => '2026-12-01',
                'store_id'  => 2,
                'kind'      => Counter::KIND_CRAWLER,
                'source'    => 'GPTBot',
                'page_type' => Counter::PAGE_MARKDOWN,
                'hits'      => 1
            ],
            $this->callback(
                static fn(array $fields): bool => isset($fields[ 'hits' ]) &&
                    $fields[ 'hits' ] instanceof Expression && (string)$fields[ 'hits' ] === 'hits + 1'
            )
        );

        $this->createCounter($connection)->count(Counter::KIND_CRAWLER, 'GPTBot', Counter::PAGE_MARKDOWN, 2);
    }

    /**
     * An error of the database is logged and does not break the page.
     */
    public function testLogsErrors(): void
    {
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('insertOnDuplicate')->willThrowException(new \Exception('Table is missing'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->createCounter($connection, $logger)->count(Counter::KIND_VISIT, 'chatgpt', Counter::PAGE_OTHER, 1);
    }

    /**
     * Creates the counter with a database connection.
     *
     * @param AdapterInterface $connection
     * @param LoggerInterface|null $logger
     *
     * @return Counter
     */
    private function createCounter(AdapterInterface $connection, ?LoggerInterface $logger = null): Counter
    {
        $resourceConnection = $this->createStub(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $timezone = $this->createStub(TimezoneInterface::class);
        $timezone->method('scopeDate')->willReturn(new \DateTime('2026-12-01 10:00:00'));

        return new Counter($resourceConnection, $timezone, $logger ?? $this->createStub(LoggerInterface::class));
    }
}
