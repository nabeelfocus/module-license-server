<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class LicenseModule extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('focus_license_module', 'id');
    }
}
