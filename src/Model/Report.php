<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Model;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Observer\MarkOrder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Sales\Model\Order;

/**
 * The numbers of the report of the AI traffic for a period and optionally a store view.
 */
class Report
{
    /**
     * @param ResourceConnection $resourceConnection
     * @param Assistants $assistants
     * @param Crawlers $crawlers
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected Assistants $assistants,
        protected Crawlers $crawlers,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the visits, orders and revenue per AI assistant, all assistants in their order, also without visits.
     *
     * @param string $from the first day, e.g. "2026-11-01"
     * @param string $to the last day
     * @param int|null $storeId null for all store views
     * @param string $fromUtc the start of the first day in UTC, for the orders, e.g. "2026-10-31 23:00:00"
     * @param string $toUtc the end of the last day in UTC
     *
     * @return array<string, array{name: string, visits: int, orders: int, revenue: float}>
     */
    public function getAssistantRows(string $from, string $to, ?int $storeId, string $fromUtc, string $toUtc): array
    {
        $rows = array_map(
            static fn(string $name): array => ['name' => $name, 'visits' => 0, 'orders' => 0, 'revenue' => 0.0],
            $this->assistants->getNames()
        );

        $visits = $this->getTrafficSelect(Counter::KIND_VISIT, $from, $to, $storeId)
            ->columns(['source', 'hits' => 'SUM(hits)'])
            ->group('source');

        foreach ($this->resourceConnection->getConnection()->fetchPairs($visits) as $source => $hits) {
            if (isset($rows[ $source ])) {
                $rows[ $source ][ 'visits' ] = $this->variables->intValue($hits);
            }
        }

        $connection = $this->resourceConnection->getConnection('sales');

        $orders = $connection->select()
            ->from(
                $this->resourceConnection->getTableName('sales_order', 'sales'),
                [
                    'source'  => MarkOrder::COLUMN,
                    'orders'  => 'COUNT(*)',
                    'revenue' => 'SUM(base_grand_total * base_to_global_rate)'
                ]
            )
            ->where(MarkOrder::COLUMN . ' IS NOT NULL')
            ->where('state <> ?', Order::STATE_CANCELED)
            ->where('created_at >= ?', $fromUtc)
            ->where('created_at <= ?', $toUtc)
            ->group(MarkOrder::COLUMN);

        if ($storeId !== null) {
            $orders->where('store_id = ?', $storeId);
        }

        foreach ($connection->fetchAll($orders) as $order) {
            $source = $order[ 'source' ] ?? null;

            if (is_string($source) && isset($rows[ $source ])) {
                $rows[ $source ][ 'orders' ] = $this->variables->intValue($order[ 'orders' ] ?? 0);
                $revenue = $order[ 'revenue' ] ?? 0;
                $rows[ $source ][ 'revenue' ] = is_numeric($revenue) ? (float)$revenue : 0.0;
            }
        }

        return $rows;
    }

    /**
     * Returns the visits of the AI crawlers per page type, the crawlers with visits only, the most visits first.
     *
     * @param string $from the first day, e.g. "2026-11-01"
     * @param string $to the last day
     * @param int|null $storeId null for all store views
     *
     * @return array<string, array{group: string, total: int, pages: array<string, int>}>
     */
    public function getCrawlerRows(string $from, string $to, ?int $storeId): array
    {
        $select = $this->getTrafficSelect(Counter::KIND_CRAWLER, $from, $to, $storeId)
            ->columns(['source', 'page_type', 'hits' => 'SUM(hits)'])
            ->group(['source', 'page_type']);

        $rows = [];

        foreach ($this->resourceConnection->getConnection()->fetchAll($select) as $row) {
            $crawler = (string)($row[ 'source' ] ?? '');
            $pageType = (string)($row[ 'page_type' ] ?? '');
            $hits = $this->variables->intValue($row[ 'hits' ] ?? 0);

            $rows[ $crawler ] ??= [
                'group' => (string)$this->crawlers->getGroup($crawler),
                'total' => 0,
                'pages' => []
            ];

            $rows[ $crawler ][ 'pages' ][ $pageType ] = ($rows[ $crawler ][ 'pages' ][ $pageType ] ?? 0) + $hits;
            $rows[ $crawler ][ 'total' ] += $hits;
        }

        uasort($rows, static fn(array $a, array $b): int => $b[ 'total' ] <=> $a[ 'total' ]);

        return $rows;
    }

    /**
     * Returns the select of the numbers of a kind in a period, without columns.
     *
     * @param string $kind
     * @param string $from
     * @param string $to
     * @param int|null $storeId
     *
     * @return Select
     */
    private function getTrafficSelect(string $kind, string $from, string $to, ?int $storeId): Select
    {
        $select = $this->resourceConnection->getConnection()->select()
            ->from($this->resourceConnection->getTableName(Counter::TABLE), [])
            ->where('kind = ?', $kind)
            ->where('day >= ?', $from)
            ->where('day <= ?', $to);

        if ($storeId !== null) {
            $select->where('store_id = ?', $storeId);
        }

        return $select;
    }
}
