<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Controller\Adminhtml\License;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Focus\LicenseServer\Model\LicenseFactory;
use Focus\LicenseServer\Service\LicenseGeneratorService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Save a new or existing license.
 *
 * On create: auto-generates the license key and HMAC secret.
 * On update: only editable fields (licensee name/email, module, plan, max_domains, notes, expiry) are persisted.
 * Status is never changed here — use renew/suspend actions.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Focus_LicenseServer::licenses_manage';

    /**
     * @param Context $context
     * @param LicenseRepositoryInterface $licenseRepository
     * @param LicenseFactory $licenseFactory
     * @param LicenseGeneratorService $generator
     */
    public function __construct(
        Context $context,
        private readonly LicenseRepositoryInterface $licenseRepository,
        private readonly LicenseFactory $licenseFactory,
        private readonly LicenseGeneratorService $generator
    ) {
        parent::__construct($context);
    }

    /**
     * @return void
     */
    public function execute()
    {
        $redirect  = $this->resultRedirectFactory->create();
        $post      = $this->getRequest()->getPostValue();
        $licenseId = (int) ($post['license_id'] ?? 0);

        try {
            if ($licenseId) {
                $license = $this->licenseRepository->getById($licenseId);
            } else {
                $license = $this->licenseFactory->create();
                $license->setLicenseKey($this->generator->generateKey());
                $license->setSecret($this->generator->generateSecret());
                $license->setStatus(LicenseInterface::STATUS_ACTIVE);
                $license->setPlan(LicenseInterface::PLAN_YEARLY);

                // Default: expires 1 year from today
                $license->setExpiresAt(date('Y-m-d H:i:s', strtotime('+1 year')));
            }

            $license->setLicenseeName((string) ($post['licensee_name'] ?? ''));
            $license->setLicenseeEmail((string) ($post['licensee_email'] ?? ''));
            $license->setAllowedModules($this->collectAllowedModules($post));
            $license->setNotes((string) ($post['notes'] ?? '') ?: null);
            $license->setMaxDomains((int) ($post['max_domains'] ?? 1));

            if (!empty($post['plan'])) {
                $license->setPlan((string) $post['plan']);
            }
            if (!empty($post['expires_at'])) {
                $license->setExpiresAt((string) $post['expires_at']);
            }

            $this->licenseRepository->save($license);

            $this->messageManager->addSuccessMessage(
                $licenseId
                    ? __('License #%1 has been saved.', $license->getLicenseId())
                    : __('License created. Key: %1', $license->getLicenseKey())
            );

            return $redirect->setPath('*/*/edit', ['license_id' => $license->getLicenseId()]);

        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('An error occurred while saving the license.'));
        }

        return $redirect->setPath('*/*/index');
    }

    /**
     * Merge the multiselect with the free-text "Additional Module Names"
     * field (for modules not installed on this license server). Names are
     * validated so a typo can't silently create an unusable assignment.
     *
     * @param array $post
     * @return string[]
     * @throws LocalizedException
     */
    private function collectAllowedModules(array $post): array
    {
        $modules = (array) ($post['allowed_modules'] ?? []);

        $custom = preg_split('/[\r\n,]+/', (string) ($post['custom_modules'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($custom as $name) {
            $name = trim($name);
            if ($name === '') {
                continue;
            }
            if (!preg_match('/^Focus_[A-Za-z0-9]+$/', $name)) {
                throw new LocalizedException(__(
                    'Invalid module name "%1" — expected the form Focus_ModuleName (letters and digits only).',
                    $name
                ));
            }
            $modules[] = $name;
        }

        $modules = array_values(array_unique(array_filter(array_map('strval', $modules))));
        if (empty($modules)) {
            throw new LocalizedException(__('Select at least one allowed module (or add one under Additional Module Names).'));
        }

        return $modules;
    }
}
