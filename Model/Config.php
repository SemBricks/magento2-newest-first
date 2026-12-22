<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Module configuration (Stores > Configuration > Catalog > Newest First). Global scope only:
 * category positions are not store specific.
 */
class Config
{
    public const XML_PATH_ENABLED = 'sembricks_newestfirst/general/enabled';
    public const XML_PATH_REFRESH_NEW_PRODUCTS = 'sembricks_newestfirst/new_products/refresh';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Give new category assignments a "newest first" position?
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Refresh the New Products widget caches on product changes?
     *
     * @return bool
     */
    public function isNewProductsRefreshEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_REFRESH_NEW_PRODUCTS);
    }
}
