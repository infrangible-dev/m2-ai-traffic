<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Model;

use Infrangible\AiVisibility\Model\Crawlers as RobotsCrawlers;

/**
 * Recognizes the AI crawlers of Infrangible AI Visibility, whose groups are the groups of its rules for robots.txt.
 */
class Crawlers
{
    /** Crawlers that collect content to train AI models. */
    public const GROUP_TRAINING = RobotsCrawlers::GROUP_TRAINING;

    /** Crawlers of AI search engines and assistants that index pages to answer questions. */
    public const GROUP_SEARCH = RobotsCrawlers::GROUP_SEARCH;

    /** Crawlers that read a page because a user asked an assistant about it. */
    public const GROUP_USER = RobotsCrawlers::GROUP_USER;

    /**
     * Returns the crawler in a user agent header.
     *
     * Google-Extended and Applebot-Extended are only names for robots.txt: Google and Apple crawl with their search
     * engine crawlers, so their visits are not recognized.
     *
     * @param string $userAgent the User-Agent header of a request
     *
     * @return string|null the user agent of the crawler as in the list of AI Visibility, null if it is no AI crawler
     */
    public function findCrawler(string $userAgent): ?string
    {
        if ($userAgent === '') {
            return null;
        }

        foreach (RobotsCrawlers::USER_AGENTS as $userAgents) {
            foreach ($userAgents as $crawler) {
                if (stripos($userAgent, $crawler) !== false) {
                    return $crawler;
                }
            }
        }

        return null;
    }

    /**
     * Returns the group of a crawler.
     *
     * @param string $crawler the user agent of the crawler as in the list of AI Visibility
     *
     * @return string|null one of the groups, null for an unknown crawler
     */
    public function getGroup(string $crawler): ?string
    {
        foreach (RobotsCrawlers::USER_AGENTS as $group => $userAgents) {
            if (in_array($crawler, $userAgents, true)) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Returns a regular expression that matches the user agent headers of all crawlers, for the VCL of Varnish.
     *
     * @return string e.g. "(?i)(GPTBot|ClaudeBot|...)"
     */
    public function getUserAgentPattern(): string
    {
        $userAgents = array_merge(...array_values(RobotsCrawlers::USER_AGENTS));

        // the user agents contain only letters and hyphens, no characters with a meaning in regular expressions
        return '(?i)(' . implode('|', $userAgents) . ')';
    }
}
