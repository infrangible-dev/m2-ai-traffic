<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Plugin\PageCache;

use Infrangible\AiTraffic\Model\Config;
use Infrangible\AiTraffic\Model\Crawlers;
use Magento\PageCache\Model\VclGeneratorInterface;

/**
 * Sends AI crawlers past the cache in the VCL that Magento generates for Varnish (bin/magento varnish:vcl:generate and
 * the export in the admin), if their visits are counted behind Varnish.
 */
class VclGenerator
{
    /** The start of the subroutine of Magento's VCL that handles the requests. */
    public const RECV_START = 'sub vcl_recv {';

    /**
     * @param Config $config
     * @param Crawlers $crawlers
     */
    public function __construct(protected Config $config, protected Crawlers $crawlers)
    {
    }

    /**
     * Adds the rule for AI crawlers at the start of vcl_recv if the setting is enabled.
     *
     * @param VclGeneratorInterface $subject
     * @param string $result
     *
     * @return string
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGenerateVcl(VclGeneratorInterface $subject, string $result): string
    {
        if (! $this->config->isVarnishPassEnabled()) {
            return $result;
        }

        return str_replace(self::RECV_START, self::RECV_START . "\n" . $this->getCrawlerPass(), $result);
    }

    /**
     * Returns the rule that sends the requests of AI crawlers past the cache to Magento, which counts them.
     *
     * @return string
     */
    public function getCrawlerPass(): string
    {
        return sprintf(
            <<<'VCL'
    # AI crawlers past the cache, so that Magento counts their visits (Infrangible AI Traffic)
    if ((req.method == "GET" || req.method == "HEAD") &&
        req.http.User-Agent ~ "%s") {
        return (pass);
    }
VCL,
            $this->crawlers->getUserAgentPattern()
        );
    }
}
