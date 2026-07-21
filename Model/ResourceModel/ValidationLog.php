<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * ValidationLog resource model — maps to focus_validation_log table.
 */
class ValidationLog extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('focus_validation_log', 'log_id');
    }
}
