<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Controller\Adminhtml\License;

use Focus\LicenseServer\Api\LicenseManagementInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Toggle a license between suspended and active.
 * GET is allowed because the grid actions column navigates via location.href.
 */
class Suspend extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::licenses_manage';

    public function __construct(
        Context $context,
        private readonly LicenseManagementInterface $licenseManagement
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $redirect   = $this->resultRedirectFactory->create();
        $licenseId  = (int) $this->getRequest()->getParam('license_id');
        $action     = (string) $this->getRequest()->getParam('action', 'suspend'); // suspend | unsuspend
        $reason     = (string) $this->getRequest()->getParam('reason', '');
        $adminUser  = $this->_auth->getUser()->getUserName();

        try {
            if ($action === 'unsuspend') {
                $this->licenseManagement->unsuspend($licenseId, $adminUser, $reason);
                $this->messageManager->addSuccessMessage(__('License #%1 has been reactivated.', $licenseId));
            } else {
                $this->licenseManagement->suspend($licenseId, $adminUser, $reason);
                $this->messageManager->addSuccessMessage(__('License #%1 has been suspended.', $licenseId));
            }
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Could not update license #%1.', $licenseId));
        }

        return $redirect->setPath('*/*/edit', ['license_id' => $licenseId]);
    }
}
