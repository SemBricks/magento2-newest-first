<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Model;

use Magento\Catalog\Block\Product\NewProduct;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\CacheContextFactory;

/**
 * Cleans the cat_p_new tag in both caches:
 * - block cache: the New Products widget HTML is cached for 24 hours and carries no product tags;
 * - full page cache: pages that contain the widget.
 * Cleaning only the full page cache is not enough: the page would be rebuilt with the stale block inside.
 */
class NewProductsCacheCleaner
{
    /**
     * @param CacheInterface $cache
     * @param CacheContextFactory $cacheContextFactory
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly CacheContextFactory $cacheContextFactory,
        private readonly ManagerInterface $eventManager
    ) {
    }

    /**
     * Clean the New Products widget from the block cache and the full page cache.
     *
     * @return void
     */
    public function clean(): void
    {
        $this->cache->clean([NewProduct::CACHE_TAG]);
        $context = $this->cacheContextFactory->create();
        $context->registerTags([NewProduct::CACHE_TAG]);
        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $context]);
    }
}
