<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Focus\LicenseServer\Api\LicenseStateManagerInterface;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Exception\LocalizedException;
use Focus\LicenseServer\Model\StatusHistoryFactory;
use Focus\LicenseServer\Logger\Logger;

/**
 * Enforces the license state machine.
 *
 * Allowed transitions:
 *   active    → suspended | expired | archived
 *   suspended → active    | archived
 *   expired   → active    | archived
 *   archived  → (none — terminal)
 *
 * Every transition:
 *   1. Validates the transition is permitted.
 *   2. Updates the license status.
 *   3. Appends a row to focus_license_status_history.
 *   4. Fires the focus_license_status_changed event.
 */
class LicenseStateManager implements LicenseStateManagerInterface
{
    /**
     * Adjacency map for the state machine.
     * Key = current status, value = array of reachable statuses.
     */
    private const TRANSITIONS = [
        LicenseInterface::STATUS_ACTIVE    => [LicenseInterface::STATUS_SUSPENDED, LicenseInterface::STATUS_EXPIRED, LicenseInterface::STATUS_ARCHIVED],
        LicenseInterface::STATUS_SUSPENDED => [LicenseInterface::STATUS_ACTIVE, LicenseInterface::STATUS_ARCHIVED],
        LicenseInterface::STATUS_EXPIRED   => [LicenseInterface::STATUS_ACTIVE, LicenseInterface::STATUS_ARCHIVED],
        LicenseInterface::STATUS_ARCHIVED  => [], // terminal
    ];

    /**
     * @param LicenseRepositoryInterface $licenseRepository
     * @param StatusHistoryFactory $statusHistoryFactory
     * @param EventManager $eventManager
     * @param Logger $logger
     */
    public function __construct(
        private readonly LicenseRepositoryInterface $licenseRepository,
        private readonly StatusHistoryFactory $statusHistoryFactory,
        private readonly EventManager $eventManager,
        private readonly Logger $logger
    ) {}

    /**
     * @param LicenseInterface $license
     * @param string $toStatus
     * @return bool
     */
    public function canTransition(LicenseInterface $license, string $toStatus): bool
    {
        $allowed = self::TRANSITIONS[$license->getStatus()] ?? [];
        return in_array($toStatus, $allowed, true);
    }

    /**
     * @param LicenseInterface $license
     * @param string $toStatus
     * @param string $actor
     * @param string $reason
     * @return LicenseInterface
     */
    public function transition(
        LicenseInterface $license,
        string $toStatus,
        string $actor,
        string $reason = ''
    ): LicenseInterface {
        $fromStatus = $license->getStatus();

        if (!$this->canTransition($license, $toStatus)) {
            throw new LocalizedException(__(
                'Cannot transition license %1 from "%2" to "%3".',
                $license->getLicenseId(),
                $fromStatus,
                $toStatus
            ));
        }

        $license->setStatus($toStatus);
        $this->licenseRepository->save($license);

        $this->writeHistoryRow($license, $fromStatus, $toStatus, $actor, $reason);

        $this->eventManager->dispatch('focus_license_status_changed', [
            'license'     => $license,
            'from_status' => $fromStatus,
            'to_status'   => $toStatus,
            'actor'       => $actor,
            'reason'      => $reason,
        ]);

        $this->logger->info('Focus_LicenseServer: license status changed', [
            'license_id'  => $license->getLicenseId(),
            'license_key' => $license->getLicenseKey(),
            'from_status' => $fromStatus,
            'to_status'   => $toStatus,
            'actor'       => $actor,
        ]);

        return $license;
    }

    /**
     * @param LicenseInterface $license
     * @param string $fromStatus
     * @param string $toStatus
     * @param string $actor
     * @param string $reason
     * @return void
     */
    private function writeHistoryRow(
        LicenseInterface $license,
        string $fromStatus,
        string $toStatus,
        string $actor,
        string $reason
    ): void {
        try {
            $history = $this->statusHistoryFactory->create();
            $history->setData([
                'license_id'  => $license->getLicenseId(),
                'from_status' => $fromStatus,
                'to_status'   => $toStatus,
                'actor'       => $actor,
                'reason'      => $reason ?: null,
            ]);
            $history->save();
        } catch (\Exception $e) {
            // History write failure must not abort the transition — log and continue
            $this->logger->error('Focus_LicenseServer: failed to write status history row', [
                'exception'  => $e->getMessage(),
                'license_id' => $license->getLicenseId(),
            ]);
        }
    }
}
