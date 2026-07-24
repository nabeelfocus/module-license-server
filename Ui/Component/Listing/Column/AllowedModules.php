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
 * Renders a module-list column as a compact summary (count + first few names)
 * with a "View All" link that opens the complete list in a modal.
 *
 * A license can cover 40+ modules; printing them all in the cell destroys the
 * grid layout, so the full list lives in the popup instead.
 *
 * The `allowed_modules` column specifically is also cross-checked against its
 * sibling `requested_modules` column on the same row, and any module present
 * in "allowed" but absent from "requested" is flagged in `allowed_modules_missing`
 * — surfaced by the modal as "not installed". A licence can legitimately cover
 * a module the store hasn't installed yet, but an admin who accidentally added
 * the wrong module to a licence otherwise has no way to notice that from the
 * allowed list alone. Fixed to this one column name rather than a configurable
 * comparison field: it is the only pairing that exists today, and it needs no
 * XML wiring to work.
 */
class AllowedModules extends Column
{
    /** How many module names to show inline before collapsing into "+N more" */
    private const PREVIEW_LIMIT = 2;

    /** The only column this cross-check currently applies to. */
    private const COMPARE_COLUMN = 'allowed_modules';
    private const COMPARE_AGAINST = 'requested_modules';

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

            if ($name === self::COMPARE_COLUMN) {
                $compareRaw = (string) ($item[self::COMPARE_AGAINST] ?? '');
                $compareSet = array_flip(array_filter(array_map('trim', explode(',', $compareRaw))));
                $item[$name . '_missing'] = array_values(array_filter(
                    $modules,
                    static fn (string $module): bool => !isset($compareSet[$module])
                ));
            }
        }

        return $dataSource;
    }
}
