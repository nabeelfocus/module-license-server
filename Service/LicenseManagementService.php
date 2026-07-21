<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\LicenseManagementInterface;
use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Focus\LicenseServer\Api\LicenseStateManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * License renewal, suspension, and archiving operations.
 * All state changes go through LicenseStateManagerInterface to guarantee audit history.
 */
class LicenseManagementService implements LicenseManagementInterface
{
    /**
     * @param LicenseRepositoryInterface $licenseRepository
     * @param LicenseStateManagerInterface $stateManager
     * @param DateTime $dateTime
     */
    public function __construct(
        private readonly LicenseRepositoryInterface $licenseRepository,
        private readonly LicenseStateManagerInterface $stateManager,
        private readonly DateTime $dateTime
    ) {}

    /**
     * @inheritDoc
     */
    public function renew(int $licenseId, string $actor, int $years = 1): LicenseInterface
    {
        $license = $this->licenseRepository->getById($licenseId);

        $currentExpiry = $license->getExpiresAt();
        $baseTimestamp = $currentExpiry !== null
            ? max(time(), strtotime($currentExpiry))
            : time();

        $newExpiry = date('Y-m-d H:i:s', strtotime("+{$years} years", $baseTimestamp));
        $license->setExpiresAt($newExpiry);

        /** Reactivate from expired → active if needed */
        if ($license->getStatus() === LicenseInterface::STATUS_EXPIRED) {
            $license = $this->stateManager->transition(
                $license,
                LicenseInterface::STATUS_ACTIVE,
                $actor,
                "Renewed for {$years} year(s); new expiry: {$newExpiry}"
            );
        } else {
            /** Still active — just persist the new expiry without a status transition */
            $this->licenseRepository->save($license);
        }

        return $license;
    }

    /**
     * @inheritDoc
     */
    public function suspend(int $licenseId, string $actor, string $reason = ''): LicenseInterface
    {
        $license = $this->licenseRepository->getById($licenseId);
        return $this->stateManager->transition($license, LicenseInterface::STATUS_SUSPENDED, $actor, $reason);
    }

    /**
     * @inheritDoc
     */
    public function unsuspend(int $licenseId, string $actor, string $reason = ''): LicenseInterface
    {
        $license = $this->licenseRepository->getById($licenseId);
        return $this->stateManager->transition($license, LicenseInterface::STATUS_ACTIVE, $actor, $reason);
    }

    /**
     * @inheritDoc
     */
    public function archive(int $licenseId, string $actor, string $reason = ''): LicenseInterface
    {
        $license = $this->licenseRepository->getById($licenseId);
        return $this->stateManager->transition($license, LicenseInterface::STATUS_ARCHIVED, $actor, $reason);
    }
}
