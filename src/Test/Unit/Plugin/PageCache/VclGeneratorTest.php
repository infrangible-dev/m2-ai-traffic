<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Test\Unit\Plugin\PageCache;

use Infrangible\AiTraffic\Model\Crawlers;
use Infrangible\AiTraffic\Plugin\PageCache\VclGenerator;
use Infrangible\AiTraffic\Test\Unit\ConfigTestCase;
use Magento\PageCache\Model\VclGeneratorInterface;

/**
 * Tests the AI crawlers past the cache in the VCL of Varnish.
 */
class VclGeneratorTest extends ConfigTestCase
{
    /**
     * With the setting, AI crawlers are sent past the cache at the start of vcl_recv.
     */
    public function testPassesAiCrawlers(): void
    {
        $vcl = "sub vcl_recv {\n    if (req.method == \"PURGE\") {\n    }\n}\n";

        $result = $this->createPlugin(['general/varnish_pass' => '1'])->afterGenerateVcl(
            $this->createStub(VclGeneratorInterface::class),
            $vcl
        );

        $this->assertStringStartsWith(
            "sub vcl_recv {\n" .
            "    # AI crawlers past the cache, so that Magento counts their visits (Infrangible AI Traffic)\n" .
            "    if ((req.method == \"GET\" || req.method == \"HEAD\") &&\n" .
            "        req.http.User-Agent ~ \"(?i)(GPTBot|ClaudeBot|",
            $result
        );
        $this->assertStringContainsString(
            "|Perplexity-User)\") {\n        return (pass);\n    }\n    if (req.method",
            $result
        );
    }

    /**
     * Without the setting, the requests of AI crawlers stay in the cache.
     */
    public function testKeepsAiCrawlersInTheCache(): void
    {
        $vcl = "sub vcl_recv {\n}\n";

        $this->assertSame(
            $vcl,
            $this->createPlugin([])->afterGenerateVcl($this->createStub(VclGeneratorInterface::class), $vcl)
        );
    }

    /**
     * Creates the plugin with settings.
     *
     * @param array<string, string> $values
     *
     * @return VclGenerator
     */
    private function createPlugin(array $values): VclGenerator
    {
        return new VclGenerator($this->createConfig($values), new Crawlers());
    }
}
