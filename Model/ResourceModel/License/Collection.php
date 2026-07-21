<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model\ResourceModel\License;

use Focus\LicenseServer\Model\License;
use Focus\LicenseServer\Model\ResourceModel\License as LicenseResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * License collection.
 */
class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(License::class, LicenseResource::class);
    }
}
