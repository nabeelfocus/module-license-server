<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Logger\Logger;
use Focus\LicenseServer\Model\ResourceModel\LicenseModule\CollectionFactory as LicenseModuleCollectionFactory;

class CommercialModuleCatalog
{
    /** @var string[]|null */
    private ?array $modules = null;

    /**
     * @param LicenseModuleCollectionFactory $moduleCollectionFactory
     * @param Logger $logger
     */
    public function __construct(
        private readonly LicenseModuleCollectionFactory $moduleCollectionFactory,
        private readonly Logger $logger
    ) {}

    /**
     * Every module name known to be commercial, sorted and de-duplicated.
     * Fails soft (empty array) rather than throwing on a validation request.
     *
     * @return string[]
     */
    public function getModules(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }

        $names = [];

        try {
            $collection = $this->moduleCollectionFactory->create();
            $collection->addFieldToSelect('module_name')
                       ->getSelect()
                       ->group('module_name');

            foreach ($collection as $row) {
                $name = trim((string) $row->getData('module_name'));
                if ($name !== '') {
                    $names[$name] = true;
                }
            }
        } catch (\Exception $e) {
            $this->logger->warning('Focus_LicenseServer: could not build the commercial module catalogue', [
                'exception' => $e->getMessage(),
            ]);

            return $this->modules = [];
        }

        $names = array_keys($names);
        sort($names);

        return $this->modules = $names;
    }
}
