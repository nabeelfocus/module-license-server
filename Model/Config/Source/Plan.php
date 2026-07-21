<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\Config\Source;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Magento\Framework\Data\OptionSourceInterface;

class Plan implements OptionSourceInterface
{
    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => LicenseInterface::PLAN_YEARLY,     'label' => __('Yearly')],
            ['value' => LicenseInterface::PLAN_MONTHLY,    'label' => __('Monthly')],
            ['value' => LicenseInterface::PLAN_LIFETIME,   'label' => __('Lifetime')],
            ['value' => LicenseInterface::PLAN_ENTERPRISE, 'label' => __('Enterprise')],
        ];
    }
}
