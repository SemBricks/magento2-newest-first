<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Indexer\IndexerRegistry;

/**
 * Categories sorted by "Position" list the lowest position first. Position -product_id therefore puts the
 * newest products first, while positions set by hand keep working (any value other than 0 is left alone).
 *
 * The updates are plain SQL on catalog_category_product. With the category indexers on "Update by Schedule"
 * the database triggers pick them up; on "Update on Save" the affected rows are reindexed here.
 */
class PositionUpdater
{
    private const TABLE = 'catalog_category_product';
    private const INDEXER_CATEGORY_PRODUCT = 'catalog_category_product';
    private const INDEXER_PRODUCT_CATEGORY = 'catalog_product_category';

    /**
     * @param ResourceConnection $resource
     * @param IndexerRegistry $indexerRegistry
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly IndexerRegistry $indexerRegistry
    ) {
    }

    /**
     * Give the unpositioned (0) category assignments of one product the position -product_id.
     *
     * A product created with "Save & Duplicate" inherits the positions of the original, so for a new product
     * negative positions of another product (-other_id) are replaced as well.
     *
     * @param int $productId
     * @param bool $isNew
     * @return int number of assignments changed
     */
    public function updateProduct(int $productId, bool $isNew = false): int
    {
        if ($productId <= 0) {
            return 0;
        }
        $where = ['product_id = ?' => $productId];
        $where[] = $isNew ? '(position = 0 OR (position < 0 AND position <> -product_id))' : 'position = 0';
        $count = $this->getConnection()->update($this->getTable(), ['position' => -$productId], $where);
        if ($count > 0) {
            $this->reindexRows(self::INDEXER_PRODUCT_CATEGORY, [$productId]);
        }
        return $count;
    }

    /**
     * Give the unpositioned (0) products of one category the position -product_id.
     *
     * @param int $categoryId
     * @return int number of assignments changed
     */
    public function updateCategory(int $categoryId): int
    {
        if ($categoryId <= 0) {
            return 0;
        }
        $count = $this->getConnection()->update(
            $this->getTable(),
            ['position' => new Expression('-product_id')],
            ['category_id = ?' => $categoryId, 'position = ?' => 0]
        );
        if ($count > 0) {
            $this->reindexRows(self::INDEXER_CATEGORY_PRODUCT, [$categoryId]);
        }
        return $count;
    }

    /**
     * Bulk: set position -product_id for existing assignments.
     *
     * @param int[] $categoryIds empty = all categories
     * @param int[] $positions only assignments with one of these positions (ignored when $all is true)
     * @param bool $all every assignment, also positions set by hand
     * @param bool $dryRun only count
     * @param bool $copied also negative positions of another product (copied by "Save & Duplicate")
     * @return int number of assignments (that would be) changed
     */
    public function apply(array $categoryIds, array $positions, bool $all, bool $dryRun, bool $copied = false): int
    {
        $where = $this->categoryCondition($categoryIds);
        $where[] = 'position <> -product_id';
        if (!$all) {
            $connection = $this->getConnection();
            $condition = $connection->quoteInto('position IN (?)', $positions ?: [0]);
            if ($copied) {
                $condition = '(' . $condition . ' OR position < 0)';
            }
            $where[] = $condition;
        }
        return $this->bulkUpdate(new Expression('-product_id'), $where, $dryRun);
    }

    /**
     * Bulk: put every "newest first" position (-product_id) back to 0.
     *
     * @param int[] $categoryIds empty = all categories
     * @param bool $dryRun only count
     * @return int number of assignments (that would be) changed
     */
    public function revert(array $categoryIds, bool $dryRun): int
    {
        $where = $this->categoryCondition($categoryIds);
        $where[] = 'position = -product_id';
        return $this->bulkUpdate(0, $where, $dryRun);
    }

    /**
     * Run (or count) a bulk update; invalidates the category indexers when they are not scheduled.
     *
     * @param int|Expression $position
     * @param array $where
     * @param bool $dryRun
     * @return int
     */
    private function bulkUpdate($position, array $where, bool $dryRun): int
    {
        $connection = $this->getConnection();
        if ($dryRun) {
            $select = $connection->select()->from($this->getTable(), [new Expression('COUNT(*)')]);
            foreach ($where as $condition => $value) {
                is_int($condition) ? $select->where($value) : $select->where($condition, $value);
            }
            return (int)$connection->fetchOne($select);
        }
        $count = $connection->update($this->getTable(), ['position' => $position], $where);
        if ($count > 0) {
            foreach ([self::INDEXER_CATEGORY_PRODUCT, self::INDEXER_PRODUCT_CATEGORY] as $indexerId) {
                $indexer = $this->indexerRegistry->get($indexerId);
                if (!$indexer->isScheduled()) {
                    $indexer->invalidate();
                }
            }
        }
        return $count;
    }

    /**
     * Reindex the given rows right away when the indexer runs "Update on Save".
     *
     * @param string $indexerId
     * @param int[] $ids
     * @return void
     */
    private function reindexRows(string $indexerId, array $ids): void
    {
        $indexer = $this->indexerRegistry->get($indexerId);
        if (!$indexer->isScheduled()) {
            $indexer->reindexList($ids);
        }
    }

    /**
     * WHERE condition for a category filter.
     *
     * @param int[] $categoryIds
     * @return array
     */
    private function categoryCondition(array $categoryIds): array
    {
        $categoryIds = array_values(array_filter(array_map('intval', $categoryIds)));
        return $categoryIds ? ['category_id IN (?)' => $categoryIds] : [];
    }

    /**
     * Database connection.
     *
     * @return AdapterInterface
     */
    private function getConnection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * Full name of the category/product table.
     *
     * @return string
     */
    private function getTable(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
