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
 * Category saved with products added in its "Products in Category" grid: those without a position (0)
 * get position -product_id.
 */
class SetCategoryPositions implements ObserverInterface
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
        $category = $observer->getEvent()->getCategory();
        if ($category) {
            $this->positionUpdater->updateCategory((int)$category->getId());
        }
    }
}
