<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;

/**
 * Single source of truth for every result code the validation API can return
 * (OK plus every BL-xxxx error). Used to:
 *
 *   - populate the "Result Code" filter dropdown on the validation log grid
 *     (Model\Config\Source\ResultCode)
 *   - render a human label + full explanation next to any code shown in the
 *     admin UI (log grid, license edit page "Recent Validation Activity")
 *   - print the full reference table on the validation log grid page
 *
 * Add a new BL-xxxx code here whenever one is introduced in
 * ValidationResultInterface — this is the only place the mapping lives.
 */
class ResultCodeRegistry
{
    public const SEVERITY_OK       = 'ok';
    public const SEVERITY_WARNING  = 'warning';
    public const SEVERITY_CRITICAL = 'critical';

    /**
     * code => [label, description, severity]
     */
    private const CODES = [
        ValidationResultInterface::CODE_OK => [
            'label'       => 'Valid',
            'description' => 'The license is valid for this domain. The requested modules are fully functional.',
            'severity'    => self::SEVERITY_OK,
        ],
        ValidationResultInterface::CODE_INVALID_SIGNATURE => [
            'label'       => 'Invalid Signature',
            'description' => 'The request\'s HMAC signature did not match. Usually means the client is using a stale or missing per-license secret — it must re-activate to obtain a fresh one.',
            'severity'    => self::SEVERITY_CRITICAL,
        ],
        ValidationResultInterface::CODE_TIMESTAMP_SKEW => [
            'label'       => 'Timestamp/Nonce Rejected',
            'description' => 'Replay protection rejected the request — the timestamp was outside the accepted window or the nonce was already used. Usually a clock-drift issue on the client server.',
            'severity'    => self::SEVERITY_WARNING,
        ],
        ValidationResultInterface::CODE_SUSPENDED => [
            'label'       => 'Suspended',
            'description' => 'The license is suspended by an administrator. The client store enters restricted mode once its offline grace period ends.',
            'severity'    => self::SEVERITY_CRITICAL,
        ],
        ValidationResultInterface::CODE_EXPIRED => [
            'label'       => 'Expired',
            'description' => 'The license\'s expiry date has passed. Renew the license to restore access.',
            'severity'    => self::SEVERITY_CRITICAL,
        ],
        ValidationResultInterface::CODE_DOMAIN_NOT_FOUND => [
            'label'       => 'Domain Not Registered',
            'description' => 'This domain has never been activated against the license (or was deactivated). The client must call activate() before validate() will succeed.',
            'severity'    => self::SEVERITY_WARNING,
        ],
        ValidationResultInterface::CODE_DOMAIN_LIMIT => [
            'label'       => 'Domain Limit Reached',
            'description' => 'The license\'s max_domains slot count is already used by other active production/IP domains. Deactivate one first, or increase Max Production Domains on the license.',
            'severity'    => self::SEVERITY_WARNING,
        ],
        ValidationResultInterface::CODE_UNKNOWN_KEY => [
            'label'       => 'Unknown License Key',
            'description' => 'No license with this key exists on the server (or it was archived). Check for typos, or the key may belong to a different environment.',
            'severity'    => self::SEVERITY_CRITICAL,
        ],
        ValidationResultInterface::CODE_RATE_LIMITED => [
            'label'       => 'Rate Limited',
            'description' => 'This IP address has exceeded the request budget (brute-force / flood protection) and is temporarily blocked. Resolves automatically after the block window.',
            'severity'    => self::SEVERITY_WARNING,
        ],
        ValidationResultInterface::CODE_SERVER_ERROR => [
            'label'       => 'Server Error',
            'description' => 'An unexpected error occurred while processing the request on the License Server. Check var/log/focus_license_server.log for details.',
            'severity'    => self::SEVERITY_CRITICAL,
        ],
    ];

    /**
     * @return array<string, array{label: string, description: string, severity: string}>
     */
    public function getAll(): array
    {
        return self::CODES;
    }

    /**
     * @param string $code
     * @return string
     */
    public function getLabel(string $code): string
    {
        return self::CODES[$code]['label'] ?? $code;
    }

    /**
     * @param string $code
     * @return string
     */
    public function getDescription(string $code): string
    {
        return self::CODES[$code]['description'] ?? 'No description available for this code.';
    }

    /**
     * @param string $code
     * @return string
     */
    public function getSeverity(string $code): string
    {
        return self::CODES[$code]['severity'] ?? self::SEVERITY_WARNING;
    }

    /**
     * "CODE — Label", used as the option label in filters/selects.
     */
    public function getOptionLabel(string $code): string
    {
        return $code . ' — ' . $this->getLabel($code);
    }
}
