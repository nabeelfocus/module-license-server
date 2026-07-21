<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\ResourceModel\ValidationLog;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Focus\LicenseServer\Model\ValidationLog as ValidationLogModel;
use Focus\LicenseServer\Model\ResourceModel\ValidationLog as ValidationLogResource;

/**
 * Validation log collection — used in the admin log grid.
 */
class Collection extends AbstractCollection
{
    /**
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(ValidationLogModel::class, ValidationLogResource::class);
    }
}
