<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Cron;

use Focus\LicenseServer\Model\ResourceModel\ValidationLog\CollectionFactory as ValidationLogCollectionFactory;
use Focus\LicenseServer\Logger\Logger;

/**
 * Weekly cron: purge validation log rows older than the retention window.
 * The log is the highest-growth table in the system; without retention it
 * grows unbounded.
 */
class PurgeValidationLogs
{
    /** Retention window in days */
    private const RETENTION_DAYS = 180;

    /**
     * @param ValidationLogCollectionFactory $logCollectionFactory
     * @param Logger $logger
     */
    public function __construct(
        private readonly ValidationLogCollectionFactory $logCollectionFactory,
        private readonly Logger $logger
    ) {}

    /**
     * @return void
     */
    public function execute(): void
    {
        try {
            $cutoff = date('Y-m-d H:i:s', strtotime('-' . self::RETENTION_DAYS . ' days'));
            $collection = $this->logCollectionFactory->create();
            $collection->addFieldToFilter('created_at', ['lt' => $cutoff]);
            
            $purged = 0;
            foreach ($collection as $item) {
                $item->delete();
                $purged++;
            }
            
            $this->logger->info('Focus_LicenseServer: purged old validation logs.', [
                'purged' => $purged,
                'retention_days' => self::RETENTION_DAYS,
            ]);
        } catch (\Exception $e) {
            // A cron job must swallow its own exceptions or it can stall the group
            $this->logger->error('Focus_LicenseServer: validation log purge failed', [
                'exception' => $e->getMessage(),
            ]);
        }
    }
}
