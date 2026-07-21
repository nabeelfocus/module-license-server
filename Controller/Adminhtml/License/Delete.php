<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Controller\Adminhtml\License;

use Focus\LicenseServer\Api\LicenseManagementInterface;
use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Archive (soft-delete) a license. Non-reversible via the UI.
 * GET is allowed because the grid actions column navigates via location.href.
 */
class Delete extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::licenses_manage';

    /**
     * @param Context $context
     * @param LicenseRepositoryInterface $licenseRepository
     * @param LicenseManagementInterface $licenseManagement
     */
    public function __construct(
        Context $context,
        private readonly LicenseRepositoryInterface $licenseRepository,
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
        $licenseId = (int) $this->getRequest()->getParam('license_id');

        if (!$licenseId) {
            $this->messageManager->addErrorMessage(__('Please specify a license to archive.'));
            return $redirect->setPath('*/*/index');
        }

        try {
            $adminUser = $this->_auth->getUser()->getUserName();
            $this->licenseManagement->archive($licenseId, $adminUser, 'Archived via admin UI');
            $this->messageManager->addSuccessMessage(__('License #%1 has been archived.', $licenseId));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Could not archive license #%1.', $licenseId));
        }

        return $redirect->setPath('*/*/index');
    }
}
