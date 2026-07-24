<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class LicenseDomain extends AbstractDb
{
    public const STATUS_ACTIVE  = 'active';
    public const STATUS_REVOKED = 'revoked';

    /** Domain types that consume a max_domains slot */
    private const SLOT_CONSUMING_TYPES = ['production', 'ip'];

    /**
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('focus_license_domain', 'domain_id');
    }
}
