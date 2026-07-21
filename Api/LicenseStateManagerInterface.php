<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Api;

use Focus\LicenseServer\Api\Data\LicenseInterface;

/**
 * The ONLY authorised way to change a license status.
 *
 * Enforces the allowed-transition map, writes a status history audit row,
 * and dispatches the focus_license_status_changed event.
 *
 * Allowed transitions:
 *   active    → suspended | expired | archived
 *   suspended → active    | archived
 *   expired   → active    (on renew)
 *   expired   → archived
 *   archived  → (none — terminal state)
 */
interface LicenseStateManagerInterface
{
    /**
     * Whether transitioning the given license to $toStatus is permitted.
     *
     * @param \Focus\LicenseServer\Api\Data\LicenseInterface $license
     * @param string $toStatus
     * @return bool
     */
    public function canTransition(LicenseInterface $license, string $toStatus): bool;

    /**
     * Perform the status transition.
     * Writes a history row and fires focus_license_status_changed.
     *
     * @param \Focus\LicenseServer\Api\Data\LicenseInterface $license
     * @param string $toStatus
     * @param string $actor  Admin username, "cron", or "api"
     * @param string $reason Human-readable reason (stored in history)
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface  Updated license
     * @throws \Magento\Framework\Exception\LocalizedException  When the transition is not allowed
     */
    public function transition(
        LicenseInterface $license,
        string $toStatus,
        string $actor,
        string $reason = ''
    ): LicenseInterface;
}
