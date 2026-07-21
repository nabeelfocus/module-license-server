<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Controller\Adminhtml\License;

use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;

/**
 * Show the license create / edit form.
 */
class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::licenses_manage';

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param LicenseRepositoryInterface $licenseRepository
     */
    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
        private readonly LicenseRepositoryInterface $licenseRepository
    ) {
        parent::__construct($context);
    }

    /**
     * @return void
     */
    public function execute()
    {
        $licenseId = (int) $this->getRequest()->getParam('license_id');
        $isNew     = ($licenseId === 0);

        if (!$isNew) {
            try {
                $this->licenseRepository->getById($licenseId);
            } catch (NoSuchEntityException) {
                $this->messageManager->addErrorMessage(__('License with ID %1 does not exist.', $licenseId));
                return $this->resultRedirectFactory->create()->setPath('*/*/index');
            }
        }

        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->prepend(
            $isNew ? __('New License') : __('Edit License #%1', $licenseId)
        );

        return $page;
    }
}
