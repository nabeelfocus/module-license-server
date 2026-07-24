<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\ResourceModel\License;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

class GridCollection extends SearchResult
{
    /**
     * @return void
     */
    protected function _initSelect()
    {
        $moduleExpr = new \Zend_Db_Expr(sprintf(
            '(SELECT GROUP_CONCAT(flm.module_name ORDER BY flm.module_name SEPARATOR ", ")'
            . ' FROM %s AS flm WHERE flm.license_id = main_table.license_id)',
            $this->getTable('focus_license_module')
        ));

        $this->addFilterToMap('license_id', 'main_table.license_id');
        $this->addFilterToMap('module_name', $moduleExpr);
        $this->getSelect()->from(
            ['main_table' => $this->getMainTable()],
            [
                'license_id',
                'license_key',
                'licensee_name',
                'licensee_email',
                'plan',
                'status',
                'expires_at',
                'max_domains',
                'license_revision',
                'created_at',
                'updated_at',
            ]
        );
        $this->getSelect()->columns(['module_name' => $moduleExpr]);

        return $this;
    }
}
