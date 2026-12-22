<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Sembricks\NewestFirst\Model\Config;
use Sembricks\NewestFirst\Model\PositionUpdater;

/**
 * Product saved (admin, API): its new category assignments (position 0) get position -product_id.
 * A product that was new at save time (see MarkNewProduct) also loses positions copied from another product.
 */
class SetProductPositions implements ObserverInterface
{
    /**
     * @param Config $config
     * @param PositionUpdater $positionUpdater
     */
    public function __construct(
        private readonly Config $config,
        private readonly PositionUpdater $positionUpdater
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }
        $product = $observer->getEvent()->getProduct();
        if ($product) {
            $this->positionUpdater->updateProduct(
                (int)$product->getId(),
                (bool)$product->getData(MarkNewProduct::FLAG)
            );
        }
    }
}
