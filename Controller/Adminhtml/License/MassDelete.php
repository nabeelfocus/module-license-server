<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Controller\Adminhtml\License;

use Focus\LicenseServer\Api\LicenseManagementInterface;
use Focus\LicenseServer\Model\ResourceModel\License\CollectionFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Bulk-archive selected licenses from the grid massaction toolbar.
 *
 * "Delete" in the UI maps to the same soft-delete (archive) behaviour as the
 * single-row Delete controller — licenses are never hard-deleted so the
 * status-history audit trail (focus_license_status_history) is preserved.
 * A license already archived has nowhere left to transition to and is skipped.
 */
class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::licenses_manage';

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param LicenseManagementInterface $licenseManagement
     */
    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly LicenseManagementInterface $licenseManagement
    ) {
        parent::__construct($context);
    }

    /**
     * @return void
     */
    public function execute()
    {
        $redirect  = $this->resultRedirectFactory->create();
        $adminUser = $this->_auth->getUser()->getUserName();

        $archived = 0;
        $skipped  = 0;

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());

            foreach ($collection as $license) {
                try {
                    $this->licenseManagement->archive((int) $license->getLicenseId(), $adminUser, 'Archived via bulk action in admin grid');
                    $archived++;
                } catch (LocalizedException) {

                    $skipped++;
                }
            }

            if ($archived > 0) {
                $this->messageManager->addSuccessMessage(__('%1 license(s) have been archived.', $archived));
            }
            if ($skipped > 0) {
                $this->messageManager->addWarningMessage(__('%1 license(s) were already archived and were skipped.', $skipped));
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong while archiving the selected licenses.'));
        }

        return $redirect->setPath('*/*/index');
    }
}
