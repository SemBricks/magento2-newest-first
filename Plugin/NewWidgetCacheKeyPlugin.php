<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Plugin;

use Magento\Catalog\Block\Product\Widget\NewWidget;
use Sembricks\NewestFirst\Model\Config;

/**
 * Safety net: NewProduct::_construct() hard-codes a cache lifetime of 86400 seconds (layout and widget arguments
 * are overwritten). An hourly bucket in the cache key limits a stale widget to one hour for changes that bypass
 * the observers (imports, direct database edits).
 */
class NewWidgetCacheKeyPlugin
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * Add the current hour to the cache key.
     *
     * @param NewWidget $subject
     * @param array $result
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetCacheKeyInfo(NewWidget $subject, array $result): array
    {
        if ($this->config->isNewProductsRefreshEnabled()) {
            $result['sembricks_hour'] = intdiv(time(), 3600);
        }
        return $result;
    }
}
