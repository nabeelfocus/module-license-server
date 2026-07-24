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

class MassStatus extends Action implements HttpPostActionInterface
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
        $redirect = $this->resultRedirectFactory->create();
        $action   = (string) $this->getRequest()->getParam('action');
        $adminUser = $this->_auth->getUser()->getUserName();

        $updated = 0;
        $skipped = 0;

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());

            foreach ($collection as $license) {
                try {
                    if ($action === 'unsuspend') {
                        $this->licenseManagement->unsuspend((int) $license->getLicenseId(), $adminUser, 'Bulk action via admin grid');
                    } else {
                        $this->licenseManagement->suspend((int) $license->getLicenseId(), $adminUser, 'Bulk action via admin grid');
                    }
                    $updated++;
                } catch (LocalizedException) {

                    $skipped++;
                }
            }

            $label = $action === 'unsuspend' ? 'activated' : 'suspended';
            if ($updated > 0) {
                $this->messageManager->addSuccessMessage(__('%1 license(s) have been %2.', $updated, $label));
            }
            if ($skipped > 0) {
                $this->messageManager->addWarningMessage(
                    __('%1 license(s) were skipped — their current status cannot transition directly to this state.', $skipped)
                );
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong while updating the selected licenses.'));
        }

        return $redirect->setPath('*/*/index');
    }
}
