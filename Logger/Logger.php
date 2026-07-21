<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Logger;

/**
 * Dedicated channel for the license server. Validation traffic, repository
 * errors, state transitions and cron sweeps land in
 * var/log/focus_license_server.log instead of the shared system.log.
 */
class Logger extends \Monolog\Logger
{
}
