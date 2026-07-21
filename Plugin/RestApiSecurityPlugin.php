<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Plugin;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;
use Focus\LicenseServer\Api\LicenseValidationInterface;
use Focus\LicenseServer\Model\ValidationResultFactory;
use Focus\LicenseServer\Service\ApiRateLimiter;
use Focus\LicenseServer\Service\HmacAuthenticator;
use Focus\LicenseServer\Service\ResponseSigner;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Webapi\Rest\Request as RestRequest;

/**
 * REST-layer security for the license API. Registered ONLY in
 * etc/webapi_rest/di.xml so it wraps real HTTP calls:
 *
 *   - activate    : IP rate limiting + brute-force penalty on unknown keys
 *   - validate    : HMAC request-signature enforcement
 *   - deactivate  : HMAC enforcement
 *   - renew       : HMAC enforcement
 *
 * Direct PHP calls (admin controllers, cron, the test harness) are not
 * intercepted — they are already inside the trust boundary and carry no
 * HTTP headers to verify. Keeping enforcement out of the service keeps the
 * domain logic pure and independently testable.
 */
class RestApiSecurityPlugin
{
    /**
     * @param HmacAuthenticator $hmacAuthenticator
     * @param ApiRateLimiter $rateLimiter
     * @param ValidationResultFactory $resultFactory
     * @param ResponseSigner $responseSigner
     * @param RestRequest $request
     * @param DateTime $dateTime
     * @param Random $random
     */
    public function __construct(
        private readonly HmacAuthenticator $hmacAuthenticator,
        private readonly ApiRateLimiter $rateLimiter,
        private readonly ValidationResultFactory $resultFactory,
        private readonly ResponseSigner $responseSigner,
        private readonly RestRequest $request,
        private readonly DateTime $dateTime,
        private readonly Random $random
    ) {}

    /**
     * @param LicenseValidationInterface $subject
     * @param callable $proceed
     * @param string $licenseKey
     * @param string $domain
     * @param string[] $modules
     * @param string $magentoVersion
     * @param string $phpVersion
     * @return ValidationResultInterface
     */
    public function aroundActivate(
        LicenseValidationInterface $subject,
        callable $proceed,
        string $licenseKey,
        string $domain,
        array $modules = [],
        string $magentoVersion = '',
        string $phpVersion = ''
    ): ValidationResultInterface {
        $ip = $this->getClientIp();

        if (!$this->rateLimiter->isActivateAllowed($ip)) {
            return $this->errorResult('BL-4290', 'Too many requests. Try again later.', $domain);
        }

        $result = $proceed($licenseKey, $domain, $modules, $magentoVersion, $phpVersion);

        if ($result->getCode() === ValidationResultInterface::CODE_UNKNOWN_KEY) {
            $this->rateLimiter->penalizeUnknownKey($ip);
        }

        return $result;
    }

    /**
     * @param LicenseValidationInterface $subject
     * @param callable $proceed
     * @param string $licenseKey
     * @param string $domain
     * @param string[] $modules
     * @param int $licenseRevision
     * @param string $source
     * @return ValidationResultInterface
     */
    public function aroundValidate(
        LicenseValidationInterface $subject,
        callable $proceed,
        string $licenseKey,
        string $domain,
        array $modules = [],
        int $licenseRevision = 0,
        string $source = ''
    ): ValidationResultInterface {
        return $this->guarded('validate', $licenseKey, $domain)
            ?? $proceed($licenseKey, $domain, $modules, $licenseRevision, $source);
    }

    /**
     * @param LicenseValidationInterface $subject
     * @param callable $proceed
     * @param string $licenseKey
     * @param string $domain
     * @param string[] $modules
     * @return ValidationResultInterface
     */
    public function aroundDeactivate(
        LicenseValidationInterface $subject,
        callable $proceed,
        string $licenseKey,
        string $domain,
        array $modules = []
    ): ValidationResultInterface {
        return $this->guarded('deactivate', $licenseKey, $domain)
            ?? $proceed($licenseKey, $domain, $modules);
    }

    /**
     * @param LicenseValidationInterface $subject
     * @param callable $proceed
     * @param string $licenseKey
     * @param string $domain
     * @param string[] $modules
     * @return ValidationResultInterface
     */
    public function aroundRenew(
        LicenseValidationInterface $subject,
        callable $proceed,
        string $licenseKey,
        string $domain,
        array $modules = []
    ): ValidationResultInterface {
        return $this->guarded('renew', $licenseKey, $domain)
            ?? $proceed($licenseKey, $domain, $modules);
    }

    /**
     * Shared block/HMAC gate. Returns an error result to short-circuit with,
     * or null when the request may proceed.
     */
    private function guarded(
        string $action,
        string $licenseKey,
        string $domain
    ): ?ValidationResultInterface {
        if ($this->rateLimiter->isBlocked($this->getClientIp())) {
            return $this->errorResult('BL-4290', 'Too many requests. Try again later.', $domain);
        }

        $errorCode = $this->hmacAuthenticator->authenticate($action, $licenseKey);
        if ($errorCode !== null) {
            $message = $errorCode === 'BL-4011'
                ? 'Request timestamp/nonce rejected (replay protection). Check the server clock and retry.'
                : 'Request signature missing or invalid. Re-activate to obtain a fresh secret.';
            return $this->errorResult($errorCode, $message, $domain);
        }

        return null;
    }

    /**
     * @param string $code
     * @param string $message
     * @param string $domain
     * @return ValidationResultInterface
     */
    private function errorResult(
        string $code,
        string $message,
        string $domain
    ): ValidationResultInterface {
        /** @var ValidationResultInterface $result */
        $result = $this->resultFactory->create();
        $result->setSuccess(false)
            ->setCode($code)
            ->setMessage($message)
            ->setStatus('invalid')
            // Never echo the client's requested modules back as granted ones
            ->setAllowedModules([])
            ->setDomain($domain)
            ->setCheckAgainIn(86400)
            ->setIssuedAt($this->dateTime->gmtDate('Y-m-d H:i:s'))
            ->setRequestId($this->generateRequestId());

        return $this->responseSigner->sign($result);
    }

    /**
     * @return string
     */
    private function generateRequestId(): string
    {
        try {
            return $this->random->getUniqueHash();
        } catch (\Exception) {
            return uniqid('req_', true);
        }
    }

    /**
     * @return ?string
     */
    private function getClientIp(): ?string
    {
        if (!method_exists($this->request, 'getClientIp')) {
            return null;
        }
        $ip = $this->request->getClientIp();

        return $ip ? (string) $ip : null;
    }
}
