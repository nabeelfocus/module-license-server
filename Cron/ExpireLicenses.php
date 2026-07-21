<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Cron;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\LicenseStateManagerInterface;
use Focus\LicenseServer\Model\ResourceModel\License\CollectionFactory;
use Focus\LicenseServer\Logger\Logger;

/**
 * Daily cron: transition active-but-expired licenses to status=expired.
 *
 * Schedule: once per day at 00:05 UTC (configurable in crontab.xml).
 * Processes in batches of 100 to avoid memory issues on large datasets.
 */
class ExpireLicenses
{
    private const BATCH_SIZE = 100;

    /**
     * @param CollectionFactory $collectionFactory
     * @param LicenseStateManagerInterface $stateManager
     * @param Logger $logger
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly LicenseStateManagerInterface $stateManager,
        private readonly Logger $logger
    ) {}

    /**
     * @return void
     */
    public function execute(): void
    {
        $this->logger->info('Focus_LicenseServer: ExpireLicenses cron started.');

        $processed = 0;
        $errors    = 0;

        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('status', LicenseInterface::STATUS_ACTIVE)
                   ->addFieldToFilter('expires_at', ['notnull' => true])
                   ->addFieldToFilter('expires_at', ['lt' => date('Y-m-d H:i:s')])
                   ->setPageSize(self::BATCH_SIZE);

        $pages = $collection->getLastPageNumber();

        for ($page = 1; $page <= $pages; $page++) {
            $collection->setCurPage($page)->load();

            foreach ($collection as $license) {
                try {
                    $this->stateManager->transition(
                        $license,
                        LicenseInterface::STATUS_EXPIRED,
                        'cron',
                        'License expired at ' . $license->getExpiresAt()
                    );
                    $processed++;
                } catch (\Exception $e) {
                    $errors++;
                    $this->logger->error('Focus_LicenseServer: could not expire license', [
                        'license_id' => $license->getLicenseId(),
                        'exception'  => $e->getMessage(),
                    ]);
                }
            }

            $collection->clear();
        }

        $this->logger->info('Focus_LicenseServer: ExpireLicenses cron finished.', [
            'expired' => $processed,
            'errors'  => $errors,
        ]);
    }
}
