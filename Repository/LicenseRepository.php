<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Repository;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Focus\LicenseServer\Api\Data\LicenseSearchResultsInterface;
use Focus\LicenseServer\Api\Data\LicenseSearchResultsInterfaceFactory;
use Focus\LicenseServer\Api\LicenseRepositoryInterface;
use Focus\LicenseServer\Model\LicenseFactory;
use Focus\LicenseServer\Model\ResourceModel\License as LicenseResource;
use Focus\LicenseServer\Model\ResourceModel\License\CollectionFactory;
use Focus\LicenseServer\Service\SecretCipher;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Focus\LicenseServer\Logger\Logger;

/**
 * License repository implementation.
 */
class LicenseRepository implements LicenseRepositoryInterface
{
    /**
     * In-memory identity map: license_id → LicenseInterface
     *
     * @var LicenseInterface[]
     */
    private array $cache = [];

    /**
     * @param LicenseFactory $licenseFactory
     * @param LicenseResource $resource
     * @param CollectionFactory $collectionFactory
     * @param LicenseSearchResultsInterfaceFactory $searchResultsFactory
     * @param CollectionProcessorInterface $collectionProcessor
     * @param SecretCipher $secretCipher
     * @param Logger $logger
     */
    public function __construct(
        private readonly LicenseFactory $licenseFactory,
        private readonly LicenseResource $resource,
        private readonly CollectionFactory $collectionFactory,
        private readonly LicenseSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly SecretCipher $secretCipher,
        private readonly Logger $logger
    ) {}

    /**
     * @param int $licenseId
     * @return LicenseInterface
     */
    public function getById(int $licenseId): LicenseInterface
    {
        if (isset($this->cache[$licenseId])) {
            return $this->cache[$licenseId];
        }

        $license = $this->licenseFactory->create();
        $this->resource->load($license, $licenseId, 'license_id');

        if (!$license->getLicenseId()) {
            throw NoSuchEntityException::singleField('license_id', $licenseId);
        }

        $this->cache[$licenseId] = $license;
        return $license;
    }

    /**
     * @param string $licenseKey
     * @return LicenseInterface
     */
    public function getByKey(string $licenseKey): LicenseInterface
    {
        $license = $this->licenseFactory->create();
        $this->resource->load($license, $licenseKey, 'license_key');

        if (!$license->getLicenseId()) {
            throw NoSuchEntityException::singleField('license_key', $licenseKey);
        }

        $this->cache[$license->getLicenseId()] = $license;
        return $license;
    }

    /**
     * @param LicenseInterface $license
     * @return LicenseInterface
     */
    public function save(LicenseInterface $license): LicenseInterface
    {
        try {

            $secret = $license->getSecret();
            if ($secret !== null && $secret !== '') {
                $license->setSecret((string) $this->secretCipher->encryptIfPlain($secret));
            }

            // The resource model persists the entity AND its allowed-modules
            // relation (_afterSave) inside one transaction — no direct SQL here.
            $this->resource->save($license);

            if ($license->getLicenseId()) {
                unset($this->cache[(int) $license->getLicenseId()]);
            }
        } catch (\Exception $e) {
            $this->logger->error('Focus_LicenseServer: could not save license', [
                'exception' => $e->getMessage(),
                'license_id' => $license->getLicenseId(),
            ]);
            throw new CouldNotSaveException(__('Could not save license: %1', $e->getMessage()), $e);
        }
        return $license;
    }

    /**
     * @param SearchCriteriaInterface $searchCriteria
     * @return LicenseSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): LicenseSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        /** @var LicenseSearchResultsInterface $results */
        $results = $this->searchResultsFactory->create();
        $results->setSearchCriteria($searchCriteria);
        $results->setItems($collection->getItems());
        $results->setTotalCount($collection->getSize());

        return $results;
    }
}
