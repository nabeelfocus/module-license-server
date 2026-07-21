<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model;

use Focus\LicenseServer\Api\Data\LicenseSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * Concrete search results for LicenseRepository::getList().
 */
class LicenseSearchResults extends SearchResults implements LicenseSearchResultsInterface
{
}
