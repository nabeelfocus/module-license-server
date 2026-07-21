<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * LicenseDomain resource model — maps to focus_license_domain table.
 *
 * Domains are managed exclusively through the validation API flow:
 *   activate()   → registers (or re-activates) a domain row
 *   validate()   → requires an active domain row; stamps last_validated_at
 *   deactivate() → marks the row revoked, freeing the slot
 *
 * Only production/ip domains consume max_domains slots — local and
 * staging domains are always allowed.
 */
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
