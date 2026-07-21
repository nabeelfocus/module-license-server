<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Ui\DataProvider;

use Focus\LicenseServer\Model\ResourceModel\License\CollectionFactory;
use Magento\Ui\DataProvider\AbstractDataProvider;

/**
 * Data provider for the license admin grid and form.
 */
class LicenseDataProvider extends AbstractDataProvider
{
    private array $loadedData = [];

    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collectionFactory->create();
    }

    public function getData(): array
    {
        if (!empty($this->loadedData)) {
            return $this->loadedData;
        }

        foreach ($this->collection->getItems() as $license) {
            // Never expose the secret via the data provider
            $row = $license->getData();
            unset($row['secret']);
            
            // Fetch allowed modules as an array for the multiselect component
            $allowedModules = $license->getResource()->getAllowedModules((int)$license->getLicenseId());
            $row['allowed_modules'] = $allowedModules;
            
            $this->loadedData[$license->getLicenseId()] = $row;
        }

        return $this->loadedData;
    }
}
