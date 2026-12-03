<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Test\Unit\Block\Adminhtml;

use Infrangible\AiTraffic\Block\Adminhtml\Report;
use Magento\Framework\Locale\ResolverInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the formats of the report.
 */
class ReportTest extends TestCase
{
    /**
     * The conversion rate has the decimal separator of the admin locale, and a dash without visits.
     *
     * @throws \ReflectionException
     */
    public function testFormatsTheConversionRateInTheAdminLocale(): void
    {
        $this->assertSame('25.0%', $this->createReport('en_US')->formatConversionRate(1, 4));
        $this->assertSame("12,5\u{a0}%", $this->createReport('de_DE')->formatConversionRate(1, 8));
        $this->assertSame('–', $this->createReport('de_DE')->formatConversionRate(0, 0));
    }

    /**
     * Creates the block with the given admin locale.
     *
     * @param string $locale
     *
     * @return Report
     * @throws \ReflectionException
     */
    private function createReport(string $locale): object
    {
        $localeResolver = $this->createStub(ResolverInterface::class);
        $localeResolver->method('getLocale')->willReturn($locale);

        $class = new \ReflectionClass(Report::class);
        $report = $class->newInstanceWithoutConstructor();

        $class->getProperty('localeResolver')->setValue($report, $localeResolver);

        return $report;
    }
}
