<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Controller\Adminhtml\Log;

use Focus\LicenseServer\Model\ResourceModel\ValidationLog\CollectionFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Bulk-delete selected validation log rows from the grid massaction toolbar.
 *
 * Unlike license records, validation logs have no audit-trail requirement —
 * the weekly PurgeValidationLogs cron already hard-deletes rows past the
 * retention window, so an admin-triggered hard delete here is consistent
 * with that existing precedent.
 */
class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::logs';

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory
    ) {
        parent::__construct($context);
    }

    /**
     * @return void
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create();

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $count = 0;

            foreach ($collection as $logRow) {
                $logRow->delete();
                $count++;
            }

            $this->messageManager->addSuccessMessage(__('A total of %1 validation log record(s) have been deleted.', $count));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong while deleting the selected log entries.'));
        }

        return $redirect->setPath('*/*/index');
    }
}
