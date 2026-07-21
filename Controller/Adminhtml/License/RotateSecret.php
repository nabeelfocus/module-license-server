<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Controller\Adminhtml\License;

use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Focus\LicenseServer\Service\LicenseGeneratorService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;

class RotateSecret extends Action
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::licenses_manage';

    /**
     * @param Context $context
     * @param LicenseRepositoryInterface $licenseRepository
     * @param LicenseGeneratorService $generator
     */
    public function __construct(
        Context $context,
        private readonly LicenseRepositoryInterface $licenseRepository,
        private readonly LicenseGeneratorService $generator
    ) {
        parent::__construct($context);
    }

    /**
     * @return void
     */
    public function execute()
    {
        $licenseId = (int) $this->getRequest()->getParam('license_id');
        $redirect = $this->resultRedirectFactory->create();

        if (!$licenseId) {
            $this->messageManager->addErrorMessage(__('Invalid license ID.'));
            return $redirect->setPath('*/*/index');
        }

        try {
            $license = $this->licenseRepository->getById($licenseId);
            $newSecret = $this->generator->generateSecret();
            $license->setSecret($newSecret);
            $this->licenseRepository->save($license);

            $this->messageManager->addSuccessMessage(__('License HMAC secret has been rotated successfully. Client modules will need to re-activate to fetch the new secret.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('An error occurred while rotating the secret.'));
        }

        return $redirect->setPath('*/*/edit', ['license_id' => $licenseId]);
    }
}
