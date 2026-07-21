<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model\Config\Source;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Magento\Framework\Data\OptionSourceInterface;

class Status implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => LicenseInterface::STATUS_ACTIVE,    'label' => __('Active')],
            ['value' => LicenseInterface::STATUS_SUSPENDED, 'label' => __('Suspended')],
            ['value' => LicenseInterface::STATUS_EXPIRED,   'label' => __('Expired')],
            ['value' => LicenseInterface::STATUS_ARCHIVED,  'label' => __('Archived')],
        ];
    }
}
