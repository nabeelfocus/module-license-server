<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Ui\Component\Listing\Column;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Renders the license status value as a colour-coded badge, matching the
 * treatment already used for result codes: green = active, red = suspended
 * or expired (a store on that licence is or will soon be restricted),
 * amber = archived (a deliberate end state, not a problem).
 */
class LicenseStatusColumn extends Column
{
    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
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
            $status = (string) ($item[$name] ?? '');
            if ($status === '') {
                continue;
            }

            $item[$name] = sprintf(
                '<span class="focus-result-badge focus-result-badge--%s">%s</span>',
                htmlspecialchars($this->severity($status), ENT_QUOTES),
                htmlspecialchars(strtoupper($status), ENT_QUOTES)
            );
        }

        return $dataSource;
    }

    /**
     * @param string $status
     * @return string
     */
    private function severity(string $status): string
    {
        return match ($status) {
            LicenseInterface::STATUS_ACTIVE => 'ok',
            LicenseInterface::STATUS_ARCHIVED => 'warning',
            default => 'critical',
        };
    }
}
