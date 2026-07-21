<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Actions column for the license grid: Edit | Renew | Suspend | Archive
 */
class LicenseActions extends Column
{
    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $urlBuilder,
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

        foreach ($dataSource['data']['items'] as &$item) {
            $id = $item['license_id'];
            $item[$this->getData('name')] = [
                'edit' => [
                    'href'  => $this->urlBuilder->getUrl('focus_license/license/edit', ['license_id' => $id]),
                    'label' => __('Edit'),
                ],
                'renew' => [
                    'href'    => $this->urlBuilder->getUrl('focus_license/license/renew', ['license_id' => $id]),
                    'label'   => __('Renew +1yr'),
                    'confirm' => ['title' => __('Renew License'), 'message' => __('Extend this license by 1 year?')],
                ],
                'suspend' => [
                    'href'    => $this->urlBuilder->getUrl('focus_license/license/suspend', ['license_id' => $id, 'action' => 'suspend']),
                    'label'   => __('Suspend'),
                    'confirm' => ['title' => __('Suspend License'), 'message' => __('Suspend this license? The store will enter restricted mode after the grace period.')],
                ],
                'delete' => [
                    'href'    => $this->urlBuilder->getUrl('focus_license/license/delete', ['license_id' => $id]),
                    'label'   => __('Archive'),
                    'confirm' => ['title' => __('Archive License'), 'message' => __('Archive this license? This cannot be undone.')],
                ],
            ];
        }

        return $dataSource;
    }
}
