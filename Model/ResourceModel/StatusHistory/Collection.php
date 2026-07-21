<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model\ResourceModel\StatusHistory;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Focus\LicenseServer\Model\StatusHistory;
use Focus\LicenseServer\Model\ResourceModel\StatusHistory as StatusHistoryResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(StatusHistory::class, StatusHistoryResource::class);
    }
}
