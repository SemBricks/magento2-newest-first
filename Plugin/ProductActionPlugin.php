<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Plugin;

use Magento\Catalog\Model\Product\Action;
use Sembricks\NewestFirst\Model\Config;
use Sembricks\NewestFirst\Model\NewProductsCacheCleaner;

/**
 * Product grid mass actions ("Update attributes", "Change status") go through Product\Action::updateAttributes():
 * no product save event, and Magento cleans no cat_p_new.
 */
class ProductActionPlugin
{
    private const RELEVANT = ['status', 'visibility', 'news_from_date', 'news_to_date'];

    /**
     * @param Config $config
     * @param NewProductsCacheCleaner $cleaner
     */
    public function __construct(
        private readonly Config $config,
        private readonly NewProductsCacheCleaner $cleaner
    ) {
    }

    /**
     * Refresh the New Products widget after a mass action that changes its contents.
     *
     * @param Action $subject
     * @param mixed $result
     * @param array $productIds
     * @param array $attrData
     * @return mixed
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterUpdateAttributes(Action $subject, $result, $productIds, $attrData)
    {
        if ($this->config->isNewProductsRefreshEnabled()
            && is_array($attrData)
            && array_intersect(self::RELEVANT, array_keys($attrData))
        ) {
            $this->cleaner->clean();
        }
        return $result;
    }
}
