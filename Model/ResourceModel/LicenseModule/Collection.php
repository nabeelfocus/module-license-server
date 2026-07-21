<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model\ResourceModel\LicenseModule;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Focus\LicenseServer\Model\LicenseModule;
use Focus\LicenseServer\Model\ResourceModel\LicenseModule as LicenseModuleResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(LicenseModule::class, LicenseModuleResource::class);
    }
}
