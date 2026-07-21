<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * License resource model — maps to focus_license table.
 */
class License extends AbstractDb
{
    private \Focus\LicenseServer\Model\LicenseModuleFactory $licenseModuleFactory;
    private \Focus\LicenseServer\Model\ResourceModel\LicenseModule\CollectionFactory $licenseModuleCollectionFactory;

    /**
     * @param \Magento\Framework\Model\ResourceModel\Db\Context $context
     * @param \Focus\LicenseServer\Model\LicenseModuleFactory $licenseModuleFactory
     * @param \Focus\LicenseServer\Model\ResourceModel\LicenseModule\CollectionFactory $licenseModuleCollectionFactory
     * @param mixed $connectionName
     */
    public function __construct(
        \Magento\Framework\Model\ResourceModel\Db\Context $context,
        \Focus\LicenseServer\Model\LicenseModuleFactory $licenseModuleFactory,
        \Focus\LicenseServer\Model\ResourceModel\LicenseModule\CollectionFactory $licenseModuleCollectionFactory,
        $connectionName = null
    ) {
        $this->licenseModuleFactory = $licenseModuleFactory;
        $this->licenseModuleCollectionFactory = $licenseModuleCollectionFactory;
        parent::__construct($context, $connectionName);
    }

    /**
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('focus_license', 'license_id');
    }

    /**
     * Populate allowed_modules on every load so callers (state transitions,
     * secret rotation, crowns) always hold the full entity — otherwise a
     * repository save after a plain load would wipe focus_license_module.
     */
    protected function _afterLoad(AbstractModel $object)
    {
        if ($object->getId()) {
            $object->setData('allowed_modules', $this->getAllowedModules((int) $object->getId()));
        }

        return parent::_afterLoad($object);
    }

    /**
     * Bump license_revision on every writing. Clients cache the revision from
     * validation responses, so any admin change (modules, expiry, status,
     * secret rotation) is detectable on their next scheduled validation.
     */
    protected function _beforeSave(AbstractModel $object)
    {
        if ($object->isObjectNew()) {
            $object->setData('license_revision', 1);
        } else {
            $object->setData('license_revision', max(1, (int) $object->getData('license_revision')) + 1);
        }

        return parent::_beforeSave($object);
    }

    /**
     * Persist the allowed-modules relation as part of the entity save (inside
     * the same transaction). Only runs when the caller actually provided the
     * module set — a license loaded without it must not wipe existing rows.
     */
    protected function _afterSave(AbstractModel $object)
    {
        if ($object->getId() && $object->getData('allowed_modules') !== null) {
            $this->replaceAllowedModules((int) $object->getId(), (array) $object->getData('allowed_modules'));
        }

        return parent::_afterSave($object);
    }

    /**
     * Replace the focus_license_module rows for a license.
     *
     * @param int $licenseId
     * @param string[] $modules
     */
    private function replaceAllowedModules(int $licenseId, array $modules): void
    {
        $collection = $this->licenseModuleCollectionFactory->create();
        $collection->addFieldToFilter('license_id', $licenseId);

        foreach ($collection as $item) {
            $item->delete();
        }

        foreach (array_unique(array_filter(array_map('strval', $modules))) as $module) {
            $model = $this->licenseModuleFactory->create();
            $model->setData([
                'license_id' => $licenseId,
                'module_name' => $module
            ]);
            $model->save();
        }
    }




    /**
     * @param int $licenseId
     * @return string[]
     */
    public function getAllowedModules(int $licenseId): array
    {
        $collection = $this->licenseModuleCollectionFactory->create();
        $collection->addFieldToFilter('license_id', $licenseId);

        $names = [];
        foreach ($collection as $item) {
            $names[] = $item->getData('module_name');
        }

        return $names;
    }
}
