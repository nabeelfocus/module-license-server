<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\Data\ValidationResultInterface;
use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Focus\LicenseServer\Api\LicenseValidationInterface;
use Focus\LicenseServer\Model\DomainInfoFactory;
use Focus\LicenseServer\Model\ValidationResultFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Focus\LicenseServer\Logger\Logger;

/**
 * Implements the four machine-facing license API endpoints.
 *
 * Security model (Phase 2 full implementation):
 *   - activate()   : authenticated by license key only. Rate limited.
 *   - validate()   : requires HMAC-SHA256 headers (X-Focus-Key, X-Focus-Timestamp, X-Focus-Nonce, X-Focus-Signature).
 *   - deactivate() : requires HMAC headers.
 *   - renew()      : requires HMAC headers.
 *
 * Phase 1 ships the full domain logic; HMAC enforcement is wired in Phase 2
 * when the HmacAuthenticator and ResponseSigner services are added.
 *
 * WHY THIS MODULE MUST EXIST (architecture review, 2026-07-23): the client
 * (Focus_Licensing) can only ever VERIFY a signature — it holds no secret
 * capable of producing one. Everything a signature attests to is decided
 * here, and only here:
 *   - which modules a licence covers (allowed_modules, protected_modules)
 *   - whether the licence is active, suspended, or expired
 *   - how many production domains it may activate, and which ones have
 *   - the Ed25519 private key that makes a client trust any of the above
 * Removing this module would leave the client with a signature scheme and
 * nothing to sign with — there would be no way to revoke access, distinguish
 * one customer's entitlement from another's, or issue a licence at all. It is
 * not legacy scaffolding; it is the system's sole source of authority.
 */
class LicenseValidationService implements LicenseValidationInterface
{
    /** Revalidation interval in seconds (24 hours) */
    private const CHECK_AGAIN_IN = 86400;

    /** Expiry warning threshold in days */
    private const EXPIRY_WARNING_DAYS = 30;

    /**
     * @param LicenseRepositoryInterface $licenseRepository
     * @param ValidationResultFactory $resultFactory
     * @param DomainInfoFactory $domainInfoFactory
     * @param \Focus\LicenseServer\Model\ValidationLogFactory $validationLogFactory
     * @param \Focus\LicenseServer\Model\LicenseDomainFactory $licenseDomainFactory
     * @param \Focus\LicenseServer\Model\ResourceModel\LicenseDomain\CollectionFactory $domainCollectionFactory
     * @param DomainNormalizerService $domainNormalizer
     * @param ResponseSigner $responseSigner
     * @param SecretCipher $secretCipher
     * @param DateTime $dateTime
     * @param Random $random
     * @param RequestInterface $request
     * @param Logger $logger
     * @param CommercialModuleCatalog $commercialModuleCatalog
     */
    public function __construct(
        private readonly LicenseRepositoryInterface $licenseRepository,
        private readonly ValidationResultFactory $resultFactory,
        private readonly DomainInfoFactory $domainInfoFactory,
        private readonly \Focus\LicenseServer\Model\ValidationLogFactory $validationLogFactory,
        private readonly \Focus\LicenseServer\Model\LicenseDomainFactory $licenseDomainFactory,
        private readonly \Focus\LicenseServer\Model\ResourceModel\LicenseDomain\CollectionFactory $domainCollectionFactory,
        private readonly DomainNormalizerService $domainNormalizer,
        private readonly ResponseSigner $responseSigner,
        private readonly SecretCipher $secretCipher,
        private readonly DateTime $dateTime,
        private readonly Random $random,
        private readonly RequestInterface $request,
        private readonly Logger $logger,
        private readonly CommercialModuleCatalog $commercialModuleCatalog
    ) {}

    /**
     * @inheritDoc
     */
    public function activate(
        string $licenseKey,
        string $domain,
        array $modules = [],
        string $magentoVersion = '',
        string $phpVersion = ''
    ): ValidationResultInterface {
        $requestId       = $this->generateRequestId();
        $normalizedDomain = $this->domainNormalizer->normalize($domain);
        $keyPrefix       = substr($licenseKey, 0, 8);

        try {
            $license = $this->licenseRepository->getByKey($licenseKey);
        } catch (NoSuchEntityException) {
            $this->writeLog($keyPrefix, null, $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_UNKNOWN_KEY);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_UNKNOWN_KEY, 'License key not found.', $normalizedDomain);
        }

        // Status checks
        if ($license->getStatus() === LicenseInterface::STATUS_SUSPENDED) {
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_SUSPENDED);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_SUSPENDED, 'License is suspended. Contact Focus support.', $normalizedDomain, $license);
        }

        if ($license->getStatus() === LicenseInterface::STATUS_ARCHIVED) {
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_UNKNOWN_KEY);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_UNKNOWN_KEY, 'License is no longer valid.', $normalizedDomain, $license);
        }

        // Covers both status=expired and status=active with a past expires_at
        // (the nightly cron may not have swept the row yet).
        if ($license->getStatus() === LicenseInterface::STATUS_EXPIRED || !$license->isActive()) {
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_EXPIRED);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_EXPIRED, 'License has expired. Please renew.', $normalizedDomain, $license);
        }

        // ── Domain binding ──
        $domainType = $this->domainNormalizer->classify($normalizedDomain);
        $ip         = $this->getClientIp();
        
        $domainCollection = $this->domainCollectionFactory->create();
        $domainCollection->addFieldToFilter('license_id', (int) $license->getLicenseId())
                         ->addFieldToFilter('domain_normalized', $normalizedDomain)
                         ->setPageSize(1);
        $domainModel = $domainCollection->getFirstItem();
        $hasDomain = $domainModel && $domainModel->getId();

        if (!$hasDomain || $domainModel->getData('status') !== 'active') {
            // New (or previously revoked) domain — enforce max_domains for production/ip only.
            // local and staging domains never consume a slot.
            if (in_array($domainType, ['production', 'ip'], true)) {
                $activeSlotsCollection = $this->domainCollectionFactory->create();
                $activeSlotsCollection->addFieldToFilter('license_id', (int) $license->getLicenseId())
                                      ->addFieldToFilter('status', 'active')
                                      ->addFieldToFilter('domain_type', ['in' => ['production', 'ip']]);
                $activeSlots = $activeSlotsCollection->getSize();
                
                if ($activeSlots >= $license->getMaxDomains()) {
                    $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_DOMAIN_LIMIT);
                    return $this->errorResult(
                        $requestId,
                        ValidationResultInterface::CODE_DOMAIN_LIMIT,
                        sprintf('Domain limit reached (%d). Deactivate another domain first or contact Focus.', $license->getMaxDomains()),
                        $normalizedDomain,
                        $license
                    );
                }
            }

            if (!$hasDomain) {
                $newDomain = $this->licenseDomainFactory->create();
                $newDomain->setData([
                    'license_id'        => $license->getLicenseId(),
                    'domain_raw'        => $domain,
                    'domain_normalized' => $normalizedDomain,
                    'domain_type'       => $domainType,
                    'first_ip'          => $ip,
                    'status'            => 'active'
                ]);
                $newDomain->save();
            } else {
                // addData() MERGES into the already-loaded model; setData() with
                // an array argument REPLACES the entire data set (including the
                // primary key), which turns this save() into a broken INSERT.
                $domainModel->addData([
                    'status'       => 'active',
                    'revoked_at'   => null,
                    'first_ip'     => $ip,
                    'activated_at' => $this->dateTime->gmtDate('Y-m-d H:i:s')
                ]);
                $domainModel->save();
            }
        }
        // Existing active row → idempotent re-activation, return current state.

        $allowedModules = $license->getResource()->getAllowedModules((int)$license->getLicenseId());
        $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, $allowedModules, $normalizedDomain, 'activate', ValidationResultInterface::CODE_OK);

        $result = $this->successResult($requestId, $license, $normalizedDomain, $allowedModules);
        $result->setDomainType($domainType);
        // Return secret only on activation so client can store it (decrypted for
        // transport over TLS; it is encrypted at rest on both sides). The secret
        // is outside the signed field set, so setting it here keeps the signature valid.
        $result->setSecret($this->secretCipher->decrypt($license->getSecret()));

        return $result;
    }

    /**
     * @inheritDoc
     */
    public function validate(
        string $licenseKey,
        string $domain,
        array $modules = [],
        int $licenseRevision = 0,
        string $source = ''
    ): ValidationResultInterface {
        $requestId        = $this->generateRequestId();
        $normalizedDomain = $this->domainNormalizer->normalize($domain);
        $keyPrefix        = substr($licenseKey, 0, 8);
        // The admin "Test Connection" probe is logged under its own action and
        // must be read-only — it never stamps last_validated_at.
        $isTest    = $source === 'test_connection';
        $logAction = $isTest ? 'test_connection' : 'validate';

        try {
            $license = $this->licenseRepository->getByKey($licenseKey);
        } catch (NoSuchEntityException) {
            $this->writeLog($keyPrefix, null, $modules, [], $normalizedDomain, $logAction, ValidationResultInterface::CODE_UNKNOWN_KEY, $licenseRevision);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_UNKNOWN_KEY, 'License key not found.', $normalizedDomain);
        }

        if (!$license->isActive()) {
            $code = $license->getStatus() === LicenseInterface::STATUS_EXPIRED
                ? ValidationResultInterface::CODE_EXPIRED
                : ValidationResultInterface::CODE_SUSPENDED;
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, $logAction, $code, $licenseRevision);
            return $this->errorResult($requestId, $code, 'License is ' . $license->getStatus() . '.', $normalizedDomain, $license);
        }

        // Domain must have been registered via activate() and still be active
        $domainCollection = $this->domainCollectionFactory->create();
        $domainCollection->addFieldToFilter('license_id', (int) $license->getLicenseId())
                         ->addFieldToFilter('domain_normalized', $normalizedDomain)
                         ->setPageSize(1);
        $domainModel = $domainCollection->getFirstItem();
        
        if (!$domainModel->getId() || $domainModel->getData('status') !== 'active') {
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, $logAction, ValidationResultInterface::CODE_DOMAIN_NOT_FOUND, $licenseRevision);
            return $this->errorResult(
                $requestId,
                ValidationResultInterface::CODE_DOMAIN_NOT_FOUND,
                'Domain ' . $normalizedDomain . ' is not registered to this license. Please activate first.',
                $normalizedDomain,
                $license
            );
        }

        if (!$isTest) {
            $domainModel->setData('last_validated_at', $this->dateTime->gmtDate('Y-m-d H:i:s'));
            $domainModel->save();
        }

        $allowedModules = $license->getResource()->getAllowedModules((int)$license->getLicenseId());
        $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, $allowedModules, $normalizedDomain, $logAction, ValidationResultInterface::CODE_OK, $licenseRevision);

        $result  = $this->successResult($requestId, $license, $normalizedDomain, $allowedModules);
        $result->setDomainType((string) $domainModel->getData('domain_type'));
        $message = $this->buildExpiryMessage($license);
        if ($message) {
            $result->setMessage($message);
        }

        return $result;
    }

    /**
     * @inheritDoc
     */
    public function deactivate(
        string $licenseKey,
        string $domain,
        array $modules = []
    ): ValidationResultInterface {
        $requestId        = $this->generateRequestId();
        $normalizedDomain = $this->domainNormalizer->normalize($domain);
        $keyPrefix        = substr($licenseKey, 0, 8);

        try {
            $license = $this->licenseRepository->getByKey($licenseKey);
            // Release the domain slot
            $revokeCollection = $this->domainCollectionFactory->create();
            $revokeCollection->addFieldToFilter('license_id', (int) $license->getLicenseId())
                             ->addFieldToFilter('domain_normalized', $normalizedDomain);
            foreach ($revokeCollection as $revokeModel) {
                // addData() merges; setData() with an array would wipe the rest
                // of this already-loaded row (including its primary key) and
                // turn the save() into a broken INSERT — see the identical fix
                // in activate() above.
                $revokeModel->addData([
                    'status'     => 'revoked',
                    'revoked_at' => $this->dateTime->gmtDate('Y-m-d H:i:s')
                ]);
                $revokeModel->save();
            }
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'deactivate', ValidationResultInterface::CODE_OK);
        } catch (NoSuchEntityException) {
            // Idempotent — deactivating an unknown key is not an error for the client
            $this->writeLog($keyPrefix, null, $modules, [], $normalizedDomain, 'deactivate', ValidationResultInterface::CODE_OK);
        }

        /** @var ValidationResultInterface $result */
        $result = $this->resultFactory->create();
        $result->setSuccess(true)
               ->setCode(ValidationResultInterface::CODE_OK)
               ->setMessage('Domain deactivated successfully.')
               ->setStatus('deactivated')
               ->setAllowedModules([])
               ->setDomain($normalizedDomain)
               ->setCheckAgainIn(0)
               ->setIssuedAt($this->dateTime->gmtDate('Y-m-d H:i:s'))
               ->setRequestId($requestId);

        return $this->responseSigner->sign($result);
    }

    /**
     * @inheritDoc
     */
    public function renew(
        string $licenseKey,
        string $domain,
        array $modules = []
    ): ValidationResultInterface {

        return $this->validate($licenseKey, $domain, $modules);
    }

    /**
     * @param string $requestId
     * @param LicenseInterface $license
     * @param string $domain
     * @param array $allowedModules
     * @return ValidationResultInterface
     */
    private function successResult(
        string $requestId,
        LicenseInterface $license,
        string $domain,
        array $allowedModules
    ): ValidationResultInterface {
        /** @var ValidationResultInterface $result */
        $result = $this->resultFactory->create();
        $result->setSuccess(true)
               ->setCode(ValidationResultInterface::CODE_OK)
               ->setMessage('License is valid.')
               ->setStatus($license->getStatus())
               ->setAllowedModules($allowedModules)
               ->setExpiresAt($license->getExpiresAt())
               ->setLicenseRevision($license->getLicenseRevision())
               ->setPlan($license->getPlan())
               ->setMaxDomains((int) $license->getMaxDomains())
               ->setProtectedModules($this->commercialModuleCatalog->getModules())
               ->setDomains($this->buildDomainInfos((int) $license->getLicenseId()))
               ->setDomain($domain)
               ->setCheckAgainIn(self::CHECK_AGAIN_IN)
               ->setIssuedAt($this->dateTime->gmtDate('Y-m-d H:i:s'))
               ->setRequestId($requestId);

        return $this->responseSigner->sign($result);
    }

    /**
     * Informational (unsigned, display-only) list of the license's domains.
     *
     * @return \Focus\LicenseServer\Api\Data\DomainInfoInterface[]
     */
    private function buildDomainInfos(int $licenseId): array
    {
        $infos = [];
        try {
            $collection = $this->domainCollectionFactory->create();
            $collection->addFieldToFilter('license_id', $licenseId)
                       ->setOrder('activated_at', 'DESC');
            
            foreach ($collection as $rowModel) {
                $info = $this->domainInfoFactory->create();
                $info->setDomain((string) $rowModel->getData('domain_normalized'))
                     ->setDomainType((string) $rowModel->getData('domain_type'))
                     ->setStatus((string) $rowModel->getData('status'))
                     ->setActivatedAt($rowModel->getData('activated_at'))
                     ->setLastValidatedAt($rowModel->getData('last_validated_at'));
                $infos[] = $info;
            }
        } catch (\Exception $e) {
            // Display data must never break a validation response
            $this->logger->warning('Focus_LicenseServer: could not build domain list', ['exception' => $e->getMessage()]);
        }

        return $infos;
    }

    /**
     * @param string $requestId
     * @param string $code
     * @param string $message
     * @param string $domain
     * @param ?LicenseInterface $license
     * @return ValidationResultInterface
     */
    private function errorResult(
        string $requestId,
        string $code,
        string $message,
        string $domain,
        ?LicenseInterface $license = null
    ): ValidationResultInterface {
        /** @var ValidationResultInterface $result */
        $result = $this->resultFactory->create();
        $result->setSuccess(false)
               ->setCode($code)
               ->setMessage($message)
               ->setStatus('invalid')
               ->setAllowedModules([])
               ->setLicenseRevision($license !== null ? $license->getLicenseRevision() : 0)
               ->setDomain($domain)
               ->setCheckAgainIn(self::CHECK_AGAIN_IN)
               ->setIssuedAt($this->dateTime->gmtDate('Y-m-d H:i:s'))
               ->setRequestId($requestId);

        return $this->responseSigner->sign($result);
    }

    /**
     * @param LicenseInterface $license
     * @return string
     */
    private function buildExpiryMessage(LicenseInterface $license): string
    {
        $days = $license->daysUntilExpiry();
        if ($days === null) {
            return '';
        }
        if ($days <= 0) {
            return 'License has expired. Please contact Focus to renew.';
        }
        if ($days <= self::EXPIRY_WARNING_DAYS) {
            return sprintf(
                'License expires in %d day(s) on %s. Please renew soon.',
                $days,
                $license->getExpiresAt()
            );
        }
        return '';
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

    /**
     * @param string[] $requestedModules Installed Focus modules reported by the client
     * @param string[] $allowedModules  Modules the server granted — [] on any non-OK result
     */
    private function writeLog(
        string $keyPrefix,
        ?int $licenseId,
        array $requestedModules,
        array $allowedModules,
        string $domain,
        string $action,
        string $resultCode,
        int $clientRevision = 0
    ): void {
        try {
            $ip = $this->getClientIp();
            
            $logModel = $this->validationLogFactory->create();
            $logModel->setData([
                'license_key_prefix' => $keyPrefix,
                'license_id'         => $licenseId,
                'requested_modules'  => $requestedModules ? implode(',', $requestedModules) : null,
                'allowed_modules'    => $allowedModules ? implode(',', $allowedModules) : null,
                'client_revision'    => $clientRevision > 0 ? $clientRevision : null,
                'domain_normalized'  => $domain,
                'action'             => $action,
                'result_code'        => $resultCode,
                'ip'                 => $ip,
            ]);
            $logModel->save();
        } catch (\Exception $e) {
            // Log write must never abort the API response
            $this->logger->error('Focus_LicenseServer: validation log write failed', ['exception' => $e->getMessage()]);
        }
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
}
