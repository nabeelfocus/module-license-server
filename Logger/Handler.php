<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Logger;

use Magento\Framework\Logger\Handler\Base;
use Monolog\Logger;

/**
 * Writes the Focus_LicenseServer channel to var/log/focus_license_server.log.
 */
class Handler extends Base
{
    /**
     * @var int
     */
    protected $loggerType = Logger::DEBUG;

    /**
     * @var string
     */
    protected $fileName = '/var/log/focus_license_server.log';
}
