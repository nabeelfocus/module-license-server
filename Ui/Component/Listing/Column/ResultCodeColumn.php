<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Ui\Component\Listing\Column;

use Focus\LicenseServer\Model\ResultCodeRegistry;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

class ResultCodeColumn extends Column
{
    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param ResultCodeRegistry $registry
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly ResultCodeRegistry $registry,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        $name = $this->getData('name');

        foreach ($dataSource['data']['items'] as &$item) {
            $code = (string) ($item[$name] ?? '');
            if ($code === '') {
                continue;
            }

            $item[$name] = sprintf(
                '<span class="focus-result-badge focus-result-badge--%s" title="%s">%s</span>',
                htmlspecialchars($this->registry->getSeverity($code), ENT_QUOTES),
                htmlspecialchars($this->registry->getDescription($code), ENT_QUOTES),
                htmlspecialchars($this->registry->getOptionLabel($code), ENT_QUOTES)
            );
        }

        return $dataSource;
    }
}
