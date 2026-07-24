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

        if ($license->getStatus() === LicenseInterface::STATUS_SUSPENDED) {
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_SUSPENDED);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_SUSPENDED, 'License is suspended. Contact Focus support.', $normalizedDomain, $license);
        }

        if ($license->getStatus() === LicenseInterface::STATUS_ARCHIVED) {
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_UNKNOWN_KEY);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_UNKNOWN_KEY, 'License is no longer valid.', $normalizedDomain, $license);
        }

        if ($license->getStatus() === LicenseInterface::STATUS_EXPIRED || !$license->isActive()) {
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'activate', ValidationResultInterface::CODE_EXPIRED);
            return $this->errorResult($requestId, ValidationResultInterface::CODE_EXPIRED, 'License has expired. Please renew.', $normalizedDomain, $license);
        }

        $domainType = $this->domainNormalizer->classify($normalizedDomain);
        $ip         = $this->getClientIp();
        
        $domainCollection = $this->domainCollectionFactory->create();
        $domainCollection->addFieldToFilter('license_id', (int) $license->getLicenseId())
                         ->addFieldToFilter('domain_normalized', $normalizedDomain)
                         ->setPageSize(1);
        $domainModel = $domainCollection->getFirstItem();
        $hasDomain = $domainModel && $domainModel->getId();

        if (!$hasDomain || $domainModel->getData('status') !== 'active') {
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
                $domainModel->addData([
                    'status'       => 'active',
                    'revoked_at'   => null,
                    'first_ip'     => $ip,
                    'activated_at' => $this->dateTime->gmtDate('Y-m-d H:i:s')
                ]);
                $domainModel->save();
            }
        }

        $allowedModules = $license->getResource()->getAllowedModules((int)$license->getLicenseId());
        $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, $allowedModules, $normalizedDomain, 'activate', ValidationResultInterface::CODE_OK);

        $result = $this->successResult($requestId, $license, $normalizedDomain, $allowedModules);
        $result->setDomainType($domainType);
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
            $revokeCollection = $this->domainCollectionFactory->create();
            $revokeCollection->addFieldToFilter('license_id', (int) $license->getLicenseId())
                             ->addFieldToFilter('domain_normalized', $normalizedDomain);
            foreach ($revokeCollection as $revokeModel) {
                $revokeModel->addData([
                    'status'     => 'revoked',
                    'revoked_at' => $this->dateTime->gmtDate('Y-m-d H:i:s')
                ]);
                $revokeModel->save();
            }
            $this->writeLog($keyPrefix, $license->getLicenseId(), $modules, [], $normalizedDomain, 'deactivate', ValidationResultInterface::CODE_OK);
        } catch (NoSuchEntityException) {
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
