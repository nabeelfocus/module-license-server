<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\Config\Source;

use Focus\LicenseServer\Model\ResultCodeRegistry;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * "Result Code" filter dropdown on the validation log grid — every option
 * shows the code AND its meaning (e.g. "BL-4032 — Domain Not Registered"),
 * so admins can filter without needing to remember what each code means.
 */
class ResultCode implements OptionSourceInterface
{
    /**
     * @param ResultCodeRegistry $registry
     */
    public function __construct(
        private readonly ResultCodeRegistry $registry
    ) {}

    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (array_keys($this->registry->getAll()) as $code) {
            $options[] = [
                'value' => $code,
                'label' => $this->registry->getOptionLabel($code),
            ];
        }

        return $options;
    }
}
