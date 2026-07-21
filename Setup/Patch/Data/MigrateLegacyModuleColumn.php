<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Setup\Patch\Data;

use Exception;
use Focus\LicenseServer\Model\LicenseModuleFactory;
use Focus\LicenseServer\Model\ResourceModel\License\CollectionFactory as LicenseCollectionFactory;
use Focus\LicenseServer\Model\ResourceModel\LicenseModule\CollectionFactory as LicenseModuleCollectionFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Backfill focus_license_module from the legacy focus_license.module_name
 * column (pre "one global license" architecture, where one license covered
 * exactly one module). Rows already present in focus_license_module win.
 *
 * The legacy column itself is left in place — it is no longer declared in
 * db_schema.xml and can be dropped in a later release once every environment
 * has run this patch.
 */
class MigrateLegacyModuleColumn implements DataPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly LicenseCollectionFactory $licenseCollectionFactory,
        private readonly LicenseModuleCollectionFactory $licenseModuleCollectionFactory,
        private readonly LicenseModuleFactory $licenseModuleFactory
    ) {}

    /**
     * @throws Exception
     */
    public function apply(): self
    {
        $this->moduleDataSetup->startSetup();

        $connection   = $this->moduleDataSetup->getConnection();
        $licenseTable = $this->moduleDataSetup->getTable('focus_license');

        // Fresh installs never had the legacy column
        if ($connection->tableColumnExists($licenseTable, 'module_name')) {
            $licenseCollection = $this->licenseCollectionFactory->create();
            $licenseCollection->addFieldToFilter('module_name', ['neq' => '']);

            foreach ($licenseCollection as $license) {
                $licenseId  = (int) $license->getData('license_id');
                $moduleName = (string) $license->getData('module_name');

                // Check if a mapping already exists
                $existingCollection = $this->licenseModuleCollectionFactory->create();
                $existingCollection->addFieldToFilter('license_id', $licenseId)
                                   ->addFieldToFilter('module_name', $moduleName);

                if ($existingCollection->getSize() === 0) {
                    $moduleModel = $this->licenseModuleFactory->create();
                    $moduleModel->setData([
                        'license_id'  => $licenseId,
                        'module_name' => $moduleName,
                    ]);
                    $moduleModel->save();
                }
            }
        }

        $this->moduleDataSetup->endSetup();

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
