<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Search results for license grid and API listing.
 */
interface LicenseSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \Focus\LicenseServer\Api\Data\LicenseInterface[]
     */
    public function getItems();

    /**
     * @param \Focus\LicenseServer\Api\Data\LicenseInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
