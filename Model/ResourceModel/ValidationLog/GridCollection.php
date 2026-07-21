<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\ResourceModel\ValidationLog;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Grid collection for focus_validation_log_listing.
 *
 * Left-joins focus_license so each log row shows the licensee ("customer")
 * behind the key. LEFT JOIN because unknown keys are logged too (license_id
 * NULL by design).
 */
class GridCollection extends SearchResult
{
    /**
     * @return void
     */
    protected function _initSelect()
    {
        parent::_initSelect();

        $this->getSelect()->joinLeft(
            ['license' => $this->getTable('focus_license')],
            'license.license_id = main_table.license_id',
            ['licensee_name' => 'license.licensee_name']
        );

        $this->addFilterToMap('license_id', 'main_table.license_id');
        $this->addFilterToMap('licensee_name', 'license.licensee_name');
        $this->addFilterToMap('created_at', 'main_table.created_at');

        return $this;
    }
}
