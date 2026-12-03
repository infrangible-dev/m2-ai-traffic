<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Block\Adminhtml;

use FeWeDev\Base\Variables;
use Infrangible\AiTraffic\Model\Config;
use Infrangible\AiTraffic\Model\Counter;
use Infrangible\AiTraffic\Model\Crawlers;
use Infrangible\AiTraffic\Model\Report as ReportModel;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Directory\Model\Currency;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\PageCache\Model\Config as PageCacheConfig;

/**
 * The report of the AI traffic: visits from AI assistants with their orders, and visits of AI crawlers.
 */
class Report extends Template
{
    /** The periods that can be chosen, in days. */
    public const PERIODS = [7, 30, 90, 365];

    /** The period if none is chosen. */
    public const DEFAULT_PERIOD = 30;

    /** @var array{from: string, to: string, fromUtc: string, toUtc: string}|null */
    private ?array $period = null;

    /**
     * @param Context $context
     * @param ReportModel $report
     * @param Config $config
     * @param PageCacheConfig $pageCacheConfig
     * @param PriceCurrencyInterface $priceCurrency
     * @param Variables $variables
     * @param ResolverInterface $localeResolver
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected ReportModel $report,
        protected Config $config,
        protected PageCacheConfig $pageCacheConfig,
        protected PriceCurrencyInterface $priceCurrency,
        protected Variables $variables,
        protected ResolverInterface $localeResolver,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the chosen period in days.
     *
     * @return int
     */
    public function getDays(): int
    {
        $days = $this->variables->intValue($this->getRequest()->getParam('days', self::DEFAULT_PERIOD));

        return in_array($days, self::PERIODS, true) ? $days : self::DEFAULT_PERIOD;
    }

    /**
     * Returns the chosen store view.
     *
     * @return int|null null for all store views
     */
    public function getStoreId(): ?int
    {
        $storeId = $this->variables->intValue($this->getRequest()->getParam('store', 0));

        return $storeId > 0 && array_key_exists($storeId, $this->getStoreNames()) ? $storeId : null;
    }

    /**
     * Returns the names of the store views by their ID, with the name of their website.
     *
     * @return array<int, string>
     */
    public function getStoreNames(): array
    {
        $names = [];
        $websites = $this->_storeManager->getWebsites();

        foreach ($this->_storeManager->getStores() as $store) {
            $website = $websites[ $store->getWebsiteId() ] ?? null;

            $names[ $this->variables->intValue($store->getId()) ] = $website === null ?
                $store->getName() : sprintf('%s / %s', $website->getName(), $store->getName());
        }

        return $names;
    }

    /**
     * Returns the first and the last day of the period and their bounds in UTC for the orders.
     *
     * @return array{from: string, to: string, fromUtc: string, toUtc: string}
     */
    public function getPeriod(): array
    {
        if ($this->period === null) {
            // the current day in the time zone of the shop, the first day by going back (setDate handles the months)
            $end = $this->_localeDate->date()->setTime(23, 59, 59);
            $start = (clone $end)->setTime(0, 0)->setDate(
                (int)$end->format('Y'),
                (int)$end->format('n'),
                (int)$end->format('j') - $this->getDays() + 1
            );

            $this->period = [
                'from'    => $start->format('Y-m-d'),
                'to'      => $end->format('Y-m-d'),
                'fromUtc' => gmdate('Y-m-d H:i:s', $start->getTimestamp()),
                'toUtc'   => gmdate('Y-m-d H:i:s', $end->getTimestamp())
            ];
        }

        return $this->period;
    }

    /**
     * Returns the visits, orders and revenue per AI assistant.
     *
     * @return array<string, array{name: string, visits: int, orders: int, revenue: float}>
     */
    public function getAssistantRows(): array
    {
        $period = $this->getPeriod();

        return $this->report->getAssistantRows(
            $period[ 'from' ],
            $period[ 'to' ],
            $this->getStoreId(),
            $period[ 'fromUtc' ],
            $period[ 'toUtc' ]
        );
    }

    /**
     * Returns the visits of the AI crawlers per page type.
     *
     * @return array<string, array{group: string, total: int, pages: array<string, int>}>
     */
    public function getCrawlerRows(): array
    {
        $period = $this->getPeriod();

        return $this->report->getCrawlerRows($period[ 'from' ], $period[ 'to' ], $this->getStoreId());
    }

    /**
     * Returns the page types with their labels, in the order of the columns.
     *
     * @return array<string, Phrase>
     */
    public function getPageTypes(): array
    {
        return [
            Counter::PAGE_OTHER    => __('Pages'),
            Counter::PAGE_MARKDOWN => __('Markdown'),
            Counter::PAGE_LLMS     => __('llms.txt'),
            Counter::PAGE_ROBOTS   => __('robots.txt')
        ];
    }

    /**
     * Returns the label of a group of crawlers.
     *
     * @param string $group
     *
     * @return Phrase
     */
    public function getGroupLabel(string $group): Phrase
    {
        return match ($group) {
            Crawlers::GROUP_TRAINING => __('Training of AI Models'),
            Crawlers::GROUP_SEARCH   => __('AI Search'),
            Crawlers::GROUP_USER     => __('User Requests'),
            default                  => __('Other')
        };
    }

    /**
     * Returns an amount in the base currency of the shop.
     *
     * @param float $amount
     *
     * @return string
     */
    public function formatRevenue(float $amount): string
    {
        $currencyCode = $this->_scopeConfig->getValue(Currency::XML_PATH_CURRENCY_BASE);

        return $this->priceCurrency->format(
            $amount,
            false,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            null,
            is_string($currencyCode) ? $currencyCode : null
        );
    }

    /**
     * Returns the share of the visits that led to an order, as percentage in the format of the admin locale.
     *
     * @param int $orders
     * @param int $visits
     *
     * @return string "–" without visits
     */
    public function formatConversionRate(int $orders, int $visits): string
    {
        if ($visits <= 0) {
            return '–';
        }

        $formatter = new \NumberFormatter($this->localeResolver->getLocale(), \NumberFormatter::PERCENT);
        $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 1);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);

        $rate = $formatter->format($orders / $visits);

        return is_string($rate) ? $rate : sprintf('%.1f %%', 100 * $orders / $visits);
    }

    /**
     * Checks whether Varnish answers pages without Magento counting the AI crawlers.
     *
     * @return bool
     */
    public function isCrawlerCountIncomplete(): bool
    {
        return $this->pageCacheConfig->getType() === PageCacheConfig::VARNISH &&
            ! $this->config->isVarnishPassEnabled();
    }

    /**
     * Checks whether the visits are counted in the default scope.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->isEnabled(0);
    }

    /**
     * Returns the address of the settings of the module.
     *
     * @return string
     */
    public function getConfigUrl(): string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => Config::SECTION]);
    }
}
