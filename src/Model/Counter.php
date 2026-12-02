<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Psr\Log\LoggerInterface;

/**
 * Counts the visits of AI crawlers and of people coming from AI assistants per day, store view, source and page type.
 * Only the numbers are saved, nothing about the visitors.
 */
class Counter
{
    /** The table with the numbers. */
    public const TABLE = 'infrangible_aitraffic';

    /** Visits of AI crawlers, the source is the user agent of the crawler. */
    public const KIND_CRAWLER = 'crawler';

    /** Visits of people coming from an AI assistant, the source is the code of the assistant. */
    public const KIND_VISIT = 'visit';

    /** llms.txt and llms-full.txt */
    public const PAGE_LLMS = 'llms';

    /** The Markdown versions of pages. */
    public const PAGE_MARKDOWN = 'markdown';

    /** robots.txt */
    public const PAGE_ROBOTS = 'robots';

    /** All other pages. */
    public const PAGE_OTHER = 'page';

    /**
     * @param ResourceConnection $resourceConnection
     * @param TimezoneInterface $timezone
     * @param LoggerInterface $logger
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected TimezoneInterface $timezone,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * Returns the page type of a path.
     *
     * The type is taken from the path because pages from Magento's page cache are not dispatched to a controller.
     *
     * @param string $path the path of the request, e.g. "/llms.txt"
     *
     * @return string one of the PAGE_* constants
     */
    public function getPageType(string $path): string
    {
        $path = trim($path, '/');

        if ($path === 'llms.txt' || $path === 'llms-full.txt') {
            return self::PAGE_LLMS;
        }

        if ($path === 'robots.txt') {
            return self::PAGE_ROBOTS;
        }

        return str_ends_with($path, '.md') ? self::PAGE_MARKDOWN : self::PAGE_OTHER;
    }

    /**
     * Adds a visit to the number of the current day in the time zone of the store view.
     *
     * Errors are only logged: counting must never break the page.
     *
     * @param string $kind one of the KIND_* constants
     * @param string $source the user agent of the crawler or the code of the assistant
     * @param string $pageType one of the PAGE_* constants
     * @param int $storeId
     *
     * @return void
     */
    public function count(string $kind, string $source, string $pageType, int $storeId): void
    {
        try {
            $connection = $this->resourceConnection->getConnection();

            $connection->insertOnDuplicate(
                $this->resourceConnection->getTableName(self::TABLE),
                [
                    'day'       => $this->timezone->scopeDate($storeId)->format('Y-m-d'),
                    'store_id'  => $storeId,
                    'kind'      => $kind,
                    'source'    => $source,
                    'page_type' => $pageType,
                    'hits'      => 1
                ],
                ['hits' => new Expression('hits + 1')]
            );
        } catch (\Exception $exception) {
            $this->logger->error($exception);
        }
    }
}
