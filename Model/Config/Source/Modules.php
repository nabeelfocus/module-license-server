<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\Config\Source;

use Exception;
use Focus\LicenseServer\Model\ResourceModel\LicenseModule\CollectionFactory as LicenseModuleCollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Module\ModuleListInterface;

/**
 * Options for the "Allowed Modules" multiselect on the license form.
 *
 * Union of:
 *   1. Focus_* modules installed on THIS (license server) instance, and
 *   2. every module name ever assigned to any license (focus_license_module).
 *
 * (2) matters in production: a dedicated license server does not have the
 * customers' commercial modules installed, and a multiselect that omits an
 * assigned name would silently drop it from the form — re-saving the license
 * would then delete the assignment. Brand-new module names enter the pool
 * through the "Additional Module Names" field on the license form.
 */
class Modules implements OptionSourceInterface
{
    private const EXCLUDED_MODULES = [
        'Focus_Licensing',
        'Focus_LicenseServer'
    ];

    /**
     * @param ModuleListInterface $moduleList
     * @param LicenseModuleCollectionFactory $moduleCollectionFactory
     */
    public function __construct(
        private readonly ModuleListInterface $moduleList,
        private readonly LicenseModuleCollectionFactory $moduleCollectionFactory
    ) {}

    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        $names = [];

        foreach ($this->moduleList->getNames() as $moduleName) {
            if (str_starts_with($moduleName, 'Focus_')
                && !in_array($moduleName, self::EXCLUDED_MODULES, true)
            ) {
                $names[] = $moduleName;
            }
        }

        try {
            $collection = $this->moduleCollectionFactory->create();
            $collection->getSelect()->group('module_name');
            foreach ($collection as $item) {
                $names[] = $item->getData('module_name');
            }
        } catch (Exception) {

        }

        $names = array_unique($names);
        sort($names);

        return array_map(
            static fn (string $name): array => ['value' => $name, 'label' => $name],
            $names
        );
    }
}
