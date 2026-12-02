<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Controller\Adminhtml\Report;

use Magento\Backend\App\Action;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Shows the report of the AI traffic (Reports > Marketing > AI Traffic).
 */
class Index extends Action implements HttpGetActionInterface
{
    /** The permission for the report. */
    public const ADMIN_RESOURCE = 'Infrangible_AiTraffic::report';

    /**
     * Returns the page of the report.
     *
     * @return Page
     */
    public function execute(): Page
    {
        /** @var Page $page */
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);

        $page->setActiveMenu('Infrangible_AiTraffic::ai_traffic_report');
        $page->getConfig()->getTitle()->prepend(__('AI Traffic')->render());

        return $page;
    }
}
