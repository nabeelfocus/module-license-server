<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Api;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\Data\LicenseSearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;

/**
 * License repository.
 *
 * Licenses are never hard-deleted. Use LicenseStateManagerInterface::transition()
 * to archive a license, and LicenseManagementInterface::suspend() to suspend it.
 */
interface LicenseRepositoryInterface
{
    /**
     * Get license by primary key.
     *
     * @param int $licenseId
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getById(int $licenseId): LicenseInterface;

    /**
     * Get license by license key (UUID).
     *
     * @param string $licenseKey
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getByKey(string $licenseKey): LicenseInterface;

    /**
     * Save a license record. Use this for create/update.
     * For status transitions use LicenseStateManagerInterface to ensure audit logging.
     *
     * @param \Focus\LicenseServer\Api\Data\LicenseInterface $license
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function save(LicenseInterface $license): LicenseInterface;

    /**
     * Return a pageable, filterable list of licenses.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Focus\LicenseServer\Api\Data\LicenseSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): LicenseSearchResultsInterface;
}
