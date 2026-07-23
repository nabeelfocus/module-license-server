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

/**
 * The authoritative list of modules Focus sells.
 *
 * The client cannot be trusted to know which of its modules are commercial —
 * that declaration lives in files on the customer's own disk, and deleting one
 * used to be enough to slip a module past enforcement. This list is built
 * server-side and travels inside the Ed25519-signed payload, so a customer can
 * neither shorten it nor forge it.
 *
 * Source of truth: every distinct module name that appears on any licence.
 * A module Focus has sold to somebody is, by definition, commercial.
 */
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
     *
     * Fails soft: an empty list means the client falls back to its own
     * namespace rule, which is the safer direction — never an exception that
     * would break a validation request.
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
