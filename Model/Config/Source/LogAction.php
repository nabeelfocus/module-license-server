<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Log action dropdown for the validation log grid filter.
 */
class LogAction implements OptionSourceInterface
{
    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'activate',   'label' => __('Activate')],
            ['value' => 'validate',   'label' => __('Validate')],
            ['value' => 'deactivate', 'label' => __('Deactivate')],
            ['value' => 'renew',      'label' => __('Renew')],
            ['value' => 'test_connection', 'label' => __('Test Connection')],
        ];
    }
}
