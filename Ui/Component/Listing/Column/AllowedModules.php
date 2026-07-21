<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Renders the allowed-modules column as a compact summary (count + first few
 * names) with a "View All" link that opens the complete list in a modal.
 *
 * A license can cover 40+ modules; printing them all in the cell destroys the
 * grid layout, so the full list lives in the popup instead.
 */
class AllowedModules extends Column
{
    /** How many module names to show inline before collapsing into "+N more" */
    private const PREVIEW_LIMIT = 2;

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
            $raw = (string) ($item[$name] ?? '');

            $modules = array_values(array_filter(array_map('trim', explode(',', $raw))));
            sort($modules);

            $item[$name . '_list']  = $modules;
            $item[$name . '_count'] = count($modules);
            $item[$name . '_preview'] = implode(', ', array_slice($modules, 0, self::PREVIEW_LIMIT));
            $item[$name . '_more']  = max(0, count($modules) - self::PREVIEW_LIMIT);
        }

        return $dataSource;
    }
}
