<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model\ResourceModel\LicenseDomain;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Focus\LicenseServer\Model\LicenseDomain;
use Focus\LicenseServer\Model\ResourceModel\LicenseDomain as LicenseDomainResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(LicenseDomain::class, LicenseDomainResource::class);
    }
}
