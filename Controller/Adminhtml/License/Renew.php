<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Controller\Adminhtml\License;

use Focus\LicenseServer\Api\LicenseManagementInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Renew a license by +1 year (or specified years param).
 * GET is allowed because the grid actions column navigates via location.href.
 */
class Renew extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::licenses_manage';

    /**
     * @param Context $context
     * @param LicenseManagementInterface $licenseManagement
     */
    public function __construct(
        Context $context,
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
        $years     = max(1, (int) $this->getRequest()->getParam('years', 1));

        try {
            $adminUser = $this->_auth->getUser()->getUserName();
            $license   = $this->licenseManagement->renew($licenseId, $adminUser, $years);
            $this->messageManager->addSuccessMessage(
                __('License #%1 renewed. New expiry: %2', $licenseId, $license->getExpiresAt())
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Could not renew license #%1.', $licenseId));
        }

        return $redirect->setPath('*/*/edit', ['license_id' => $licenseId]);
    }
}
