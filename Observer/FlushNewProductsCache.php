<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Observer;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Sembricks\NewestFirst\Model\Config;
use Sembricks\NewestFirst\Model\NewProductsCacheCleaner;

/**
 * Magento only cleans cat_p_new for a brand-new enabled product or a news_from_date change, so enabling or
 * editing a product never refreshed the New Products widget. Clean it whenever an enabled product is saved
 * or a status changes.
 */
class FlushNewProductsCache implements ObserverInterface
{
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
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        if (!$this->config->isNewProductsRefreshEnabled()) {
            return;
        }
        $product = $observer->getEvent()->getProduct();
        if (!$product || !$product->getId()) {
            return;
        }
        $statusChanged = (int)$product->getOrigData('status') !== (int)$product->getStatus();
        if (!$statusChanged && (int)$product->getStatus() !== Status::STATUS_ENABLED) {
            return;
        }
        $this->cleaner->clean();
    }
}
