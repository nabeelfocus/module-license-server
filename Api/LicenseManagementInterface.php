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
 * Admin-facing license lifecycle operations.
 *
 * All methods go through LicenseStateManagerInterface internally,
 * ensuring audit history rows are always written.
 */
interface LicenseManagementInterface
{
    /**
     * Extend license expiry by N years from max(now, current expiry).
     * Re-activates the license if it is currently expired.
     *
     * @param int    $licenseId
     * @param string $actor  Admin username, "cron", or "api"
     * @param int    $years
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function renew(int $licenseId, string $actor, int $years = 1): LicenseInterface;

    /**
     * Suspend an active license.
     * The client store will enter restricted mode after its grace window expires.
     *
     * @param int    $licenseId
     * @param string $actor
     * @param string $reason
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function suspend(int $licenseId, string $actor, string $reason = ''): LicenseInterface;

    /**
     * Reactivate a suspended license.
     *
     * @param int    $licenseId
     * @param string $actor
     * @param string $reason
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function unsuspend(int $licenseId, string $actor, string $reason = ''): LicenseInterface;

    /**
     * Archive a license permanently. Cannot be undone via the API.
     *
     * @param int    $licenseId
     * @param string $actor
     * @param string $reason
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function archive(int $licenseId, string $actor, string $reason = ''): LicenseInterface;
}
