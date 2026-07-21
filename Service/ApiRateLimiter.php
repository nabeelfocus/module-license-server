<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Magento\Framework\App\CacheInterface;

/**
 * Cache-backed rate limiting for the license REST API.
 *
 * Two protections:
 *  1. Brute force: repeated unknown-key results from one IP earn an
 *     escalating block (key guessing / scanning).
 *  2. Flood: activate() calls per IP are capped per window — a legitimate
 *     client activates once, not hundreds of times a minute.
 */
class ApiRateLimiter
{
    private const PREFIX_BLOCK = 'focus_license_rl_block_';
    private const PREFIX_UNKNOWN = 'focus_license_rl_unknown_';
    private const PREFIX_ACTIVATE = 'focus_license_rl_activate_';

    /** Unknown-key attempts per window before the IP is blocked */
    private const UNKNOWN_KEY_LIMIT = 10;
    private const UNKNOWN_KEY_WINDOW = 60;

    /** activate() calls per IP per window */
    private const ACTIVATE_LIMIT = 30;
    private const ACTIVATE_WINDOW = 3600;

    /** Block duration once a limit is exceeded */
    private const BLOCK_SECONDS = 600;

    /**
     * @param CacheInterface $cache
     */
    public function __construct(
        private readonly CacheInterface $cache
    ) {}

    /**
     * Whether this IP is currently blocked or over the activate budget.
     */
    public function isActivateAllowed(?string $ip): bool
    {
        if ($ip === null || $ip === '') {
            return true; // cannot key a limit — nginx-level limits still apply
        }
        if ($this->cache->load(self::PREFIX_BLOCK . $this->ipKey($ip)) !== false) {
            return false;
        }
        return $this->increment(self::PREFIX_ACTIVATE, $ip, self::ACTIVATE_WINDOW) <= self::ACTIVATE_LIMIT;
    }

    /**
     * Whether this IP is currently blocked (checked on every endpoint).
     */
    public function isBlocked(?string $ip): bool
    {
        return $ip !== null && $ip !== ''
            && $this->cache->load(self::PREFIX_BLOCK . $this->ipKey($ip)) !== false;
    }

    /**
     * Record an unknown-license-key result; block the IP when the budget is spent.
     */
    public function penalizeUnknownKey(?string $ip): void
    {
        if ($ip === null || $ip === '') {
            return;
        }
        $count = $this->increment(self::PREFIX_UNKNOWN, $ip, self::UNKNOWN_KEY_WINDOW);
        if ($count >= self::UNKNOWN_KEY_LIMIT) {
            $this->cache->save('1', self::PREFIX_BLOCK . $this->ipKey($ip), [], self::BLOCK_SECONDS);
        }
    }

    /**
     * @param string $prefix
     * @param string $ip
     * @param int $window
     * @return int
     */
    private function increment(string $prefix, string $ip, int $window): int
    {
        $key = $prefix . $this->ipKey($ip);
        $count = (int) $this->cache->load($key) + 1;
        $this->cache->save((string) $count, $key, [], $window);

        return $count;
    }

    /**
     * @param string $ip
     * @return string
     */
    private function ipKey(string $ip): string
    {
        return hash('sha256', $ip);
    }
}
