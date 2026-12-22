<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Remembers before saving whether a product is new (also a "Save & Duplicate" copy); by the time
 * catalog_product_save_commit_after runs it has an ID and no longer counts as new.
 */
class MarkNewProduct implements ObserverInterface
{
    public const FLAG = 'sembricks_newestfirst_is_new';

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $product = $observer->getEvent()->getProduct();
        if ($product && $product->isObjectNew()) {
            $product->setData(self::FLAG, true);
        }
    }
}
