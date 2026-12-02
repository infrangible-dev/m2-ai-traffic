<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Test\Unit\Model;

use Infrangible\AiTraffic\Model\Crawlers;
use PHPUnit\Framework\TestCase;

/**
 * Tests the recognition of AI crawlers.
 */
class CrawlersTest extends TestCase
{
    /**
     * Crawlers are found in the user agent header regardless of case, other user agents are none.
     */
    public function testFindsCrawlers(): void
    {
        $crawlers = new Crawlers();

        $this->assertSame(
            'GPTBot',
            $crawlers->findCrawler('Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2)')
        );
        $this->assertSame('OAI-SearchBot', $crawlers->findCrawler('Mozilla/5.0 (compatible; OAI-SearchBot/1.0)'));
        $this->assertSame('ChatGPT-User', $crawlers->findCrawler('Mozilla/5.0 (compatible; ChatGPT-User/1.0)'));
        $this->assertSame('ClaudeBot', $crawlers->findCrawler('Mozilla/5.0 (compatible; claudeBot/1.0)'));
        $this->assertSame('Claude-User', $crawlers->findCrawler('Claude-User/1.0'));
        $this->assertNull($crawlers->findCrawler('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0'));
        $this->assertNull($crawlers->findCrawler('Mozilla/5.0 (Macintosh; compatible; Applebot/0.1)'));
        $this->assertNull($crawlers->findCrawler(''));
    }

    /**
     * The group of a crawler comes from the list of AI Visibility.
     */
    public function testReturnsTheGroup(): void
    {
        $crawlers = new Crawlers();

        $this->assertSame(Crawlers::GROUP_TRAINING, $crawlers->getGroup('CCBot'));
        $this->assertSame(Crawlers::GROUP_SEARCH, $crawlers->getGroup('PerplexityBot'));
        $this->assertSame(Crawlers::GROUP_USER, $crawlers->getGroup('Perplexity-User'));
        $this->assertNull($crawlers->getGroup('ExampleBot'));
    }
}
