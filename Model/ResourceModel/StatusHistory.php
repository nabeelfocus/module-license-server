<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * StatusHistory resource model — append-only audit of license state transitions.
 * Maps to focus_license_status_history table.
 */
class StatusHistory extends AbstractDb
{
    /**
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('focus_license_status_history', 'history_id');
    }
}
