<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\ViewModel;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Focus\LicenseServer\Model\ResourceModel\LicenseDomain\CollectionFactory;
use Focus\LicenseServer\Model\ResourceModel\ValidationLog\CollectionFactory as ValidationLogCollectionFactory;
use Focus\LicenseServer\Model\ResultCodeRegistry;
use Focus\LicenseServer\Service\KeyPairManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * View the model for the read-only "License Status" panel on the license edit page:
 * revision, registered domains, last validation activity, signing a key version.
 */
class LicenseDetails implements ArgumentInterface
{
    private const RECENT_LOG_LIMIT = 10;

    private ?LicenseInterface $license = null;
    private bool $licenseLoaded = false;
    private ?array $recentValidations = null;

    /**
     * @param RequestInterface $request
     * @param LicenseRepositoryInterface $licenseRepository
     * @param CollectionFactory $domainCollectionFactory
     * @param ValidationLogCollectionFactory $logCollectionFactory
     * @param KeyPairManager $keyPairManager
     * @param ResultCodeRegistry $resultCodeRegistry
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        private readonly RequestInterface               $request,
        private readonly LicenseRepositoryInterface     $licenseRepository,
        private readonly CollectionFactory              $domainCollectionFactory,
        private readonly ValidationLogCollectionFactory $logCollectionFactory,
        private readonly KeyPairManager                 $keyPairManager,
        private readonly ResultCodeRegistry              $resultCodeRegistry,
        private readonly TimezoneInterface               $timezone
    )
    {
    }

    /**
     * Registry used by the template to badge-colour result codes in the
     * "Recent Validation Activity" table.
     */
    public function getResultCodeRegistry(): ResultCodeRegistry
    {
        return $this->resultCodeRegistry;
    }

    /**
     * @return array[] Rows from focus_license_domain, newest first
     */
    public function getDomains(): array
    {
        $license = $this->getLicense();
        if ($license === null) {
            return [];
        }

        $collection = $this->domainCollectionFactory->create();
        $collection->addFieldToFilter('license_id', (int)$license->getLicenseId())
            ->setOrder('activated_at', 'DESC');

        $rows = [];
        foreach ($collection as $item) {
            $rows[] = $item->getData();
        }

        return $rows;
    }

    /**
     * @return ?LicenseInterface
     */
    public function getLicense(): ?LicenseInterface
    {
        if (!$this->licenseLoaded) {
            $this->licenseLoaded = true;
            $licenseId = (int)$this->request->getParam('license_id');
            if ($licenseId > 0) {
                try {
                    $this->license = $this->licenseRepository->getById($licenseId);
                } catch (NoSuchEntityException) {
                    $this->license = null;
                }
            }
        }

        return $this->license;
    }

    /**
     * Colour bucket for the Status badge: ok | critical | warning.
     *
     * Active is the only state a merchant should read as "working"; every
     * other state means a store on this licence is (or will soon be)
     * restricted, so it reads as critical rather than a neutral grey.
     * Archived is a deliberate end state rather than a problem, so it gets
     * the softer warning colour instead of critical.
     *
     * @return string
     */
    public function getStatusSeverity(): string
    {
        $status = (string) ($this->getLicense()?->getStatus() ?? '');

        return match ($status) {
            LicenseInterface::STATUS_ACTIVE => 'ok',
            LicenseInterface::STATUS_ARCHIVED => 'warning',
            default => 'critical',
        };
    }

    /**
     * Render a server-stored UTC datetime string in the admin's own
     * configured timezone, labelled with the real zone abbreviation (e.g.
     * "BST") rather than a hard-coded "UTC" — every date on this page was
     * previously printed as the raw database value.
     *
     * @param string|null $utcDateTime
     * @return string
     */
    public function formatDate(?string $utcDateTime): string
    {
        if ($utcDateTime === null || $utcDateTime === '') {
            return '—';
        }

        try {
            $date = $this->timezone->date(new \DateTime($utcDateTime, new \DateTimeZone('UTC')));
        } catch (\Exception) {
            return '—';
        }

        return $date->format('j M Y, H:i') . ' ' . $date->format('T');
    }

    /**
     * Timestamp of the last successful validate/activate call, or null.
     */
    public function getLastSuccessfulValidation(): ?string
    {
        foreach ($this->getRecentValidations() as $row) {
            if (($row['result_code'] ?? '') === 'OK') {
                return (string)$row['created_at'];
            }
        }

        return null;
    }

    /**
     * The most recent validation log rows for this license, the newest first.
     *
     * @return array[]
     */
    public function getRecentValidations(): array
    {
        if ($this->recentValidations !== null) {
            return $this->recentValidations;
        }

        $license = $this->getLicense();
        if ($license === null) {
            return $this->recentValidations = [];
        }

        $collection = $this->logCollectionFactory->create();
        $collection->addFieldToFilter('license_id', (int)$license->getLicenseId())
            ->setOrder('created_at', 'DESC')
            ->setPageSize(self::RECENT_LOG_LIMIT);

        $rows = [];
        foreach ($collection as $log) {
            $rows[] = $log->getData();
        }

        return $this->recentValidations = $rows;
    }

    /**
     * @return string
     */
    public function getSigningKeyId(): string
    {
        return $this->keyPairManager->getKeyId();
    }
}
