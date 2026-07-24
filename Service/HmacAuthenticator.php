<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Webapi\Rest\Request as RestRequest;

class HmacAuthenticator
{
    /** Accepted clock skew in seconds */
    private const TIMESTAMP_WINDOW = 300;

    /** Nonce single-use retention (must exceed the timestamp window) */
    private const NONCE_TTL = 600;

    private const NONCE_CACHE_PREFIX = 'focus_license_nonce_';

    /**
     * @param LicenseRepositoryInterface $licenseRepository
     * @param SecretCipher $secretCipher
     * @param RestRequest $request
     * @param CacheInterface $cache
     */
    public function __construct(
        private readonly LicenseRepositoryInterface $licenseRepository,
        private readonly SecretCipher $secretCipher,
        private readonly RestRequest $request,
        private readonly CacheInterface $cache
    ) {}

    /**
     * Verify the current REST request.
     *
     * @param string $action     "validate" | "deactivate" | "renew"
     * @param string $licenseKey License key from the request body
     * @return string|null       null when authentic, otherwise BL-4010 / BL-4011
     */
    public function authenticate(string $action, string $licenseKey): ?string
    {
        $timestamp = (string) $this->request->getHeader('X-Focus-Timestamp');
        $nonce = (string) $this->request->getHeader('X-Focus-Nonce');
        $signature = (string) $this->request->getHeader('X-Focus-Signature');

        if ($timestamp === '' || $nonce === '' || $signature === '') {
            return 'BL-4010';
        }

        if (abs(time() - (int) $timestamp) > self::TIMESTAMP_WINDOW) {
            return 'BL-4011';
        }
        $nonceKey = self::NONCE_CACHE_PREFIX . hash('sha256', $licenseKey . '|' . $nonce);
        if ($this->cache->load($nonceKey) !== false) {
            return 'BL-4011';
        }
        $this->cache->save('1', $nonceKey, [], self::NONCE_TTL);

        try {
            $license = $this->licenseRepository->getByKey($licenseKey);
        } catch (NoSuchEntityException) {

            return null;
        }

        $secret = $this->secretCipher->decrypt($license->getSecret());
        if ($secret === '') {
            return 'BL-4010';
        }

        $expected = hash_hmac('sha256', $this->buildStringToSign($action), $secret);

        return hash_equals($expected, $signature) ? null : 'BL-4010';
    }

    /**
     * @param string $action
     * @return string
     */
    private function buildStringToSign(string $action): string
    {
        return implode('|', [
            strtoupper($this->request->getMethod()),
            $action,
            (string) $this->request->getHeader('X-Focus-Timestamp'),
            (string) $this->request->getHeader('X-Focus-Nonce'),
            hash('sha256', (string) $this->request->getContent()),
        ]);
    }
}
