<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model;

use Magento\Framework\Model\AbstractModel;

class LicenseModule extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(ResourceModel\LicenseModule::class);
    }
}
