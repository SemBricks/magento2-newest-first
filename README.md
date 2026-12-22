# Newest First for Magento 2

**Sembricks_NewestFirst**: show the newest products first in your categories, and keep the New Products widget up to date.

Out of the box, Magento sorts categories by **Position**, and every product you add to a category gets position 0. With hundreds of products on position 0, the order is effectively arbitrary (often oldest first), and new arrivals disappear at the bottom. Sorting by "newest" is not one of Magento's standard sort options either.

This module solves it without replacing Magento's sorting:

- **Newest products first.** A product that is added to a category without a position gets position `-product_id`. Newer products have a higher ID, so a lower (more negative) position, so they come first.
- **Manual positions keep working.** Any position you set by hand (anything other than 0) is never touched. Want a product on top? Give it a position lower than the rest.
- **Works everywhere products enter a category:** saving a product in the admin or through the API, *Save & Duplicate* (the copy would otherwise inherit the original's position), and adding products in a category's *Products in Category* grid.
- **Commands for existing products**, with a dry run and a way back.
- **A New Products widget that is actually new.** Magento caches the *Catalog New Products List* widget for 24 hours and only refreshes it in a few edge cases. This module refreshes it whenever a product is enabled, disabled or saved, also through grid mass actions.

## Requirements

- Magento Open Source / Adobe Commerce 2.4.x
- PHP 8.1 – 8.5

## Installation

```bash
composer require sembricks/module-newest-first
bin/magento module:enable Sembricks_NewestFirst
bin/magento setup:upgrade
bin/magento setup:di:compile            # production mode only
bin/magento cache:flush
```

Or copy the repository contents to `app/code/Sembricks/NewestFirst` and run the same `bin/magento` commands.

Installing the module **does not change any existing data**. It only acts on products that are added to categories from then on. To sort your existing products, see below.

## Sorting existing products

```bash
# How many category assignments would change?
bin/magento sembricks:newest-first:apply --dry-run

# Apply: every assignment on position 0 gets -product_id
bin/magento sembricks:newest-first:apply

# Only some categories
bin/magento sembricks:newest-first:apply -c 12 -c 15

# After a migration that put everything on position 1 (Magento 1 imports often do)
bin/magento sembricks:newest-first:apply --positions=0,1

# Products created with "Save & Duplicate" before the module was installed carry the
# position of the original; fix those too (also replaces negative positions you set by hand)
bin/magento sembricks:newest-first:apply --copied

# Everything, also positions set by hand
bin/magento sembricks:newest-first:apply --all
```

Undo: `bin/magento sembricks:newest-first:revert` puts every position that equals `-product_id` back to 0 (also with `-c` and `--dry-run`). Positions you changed by hand afterwards are not touched.

After a bulk change, flush the cache. When the category indexers run *Update on Save*, also run `bin/magento indexer:reindex catalog_category_product catalog_product_category` (the command marks them invalid). On *Update by Schedule*, cron picks the change up.

## Configuration

**Stores > Configuration > Catalog > Newest First**

| Setting | Default | What it does |
|---|---|---|
| Category Positions > Newest Products First | Yes | New category assignments get position `-product_id` |
| New Products Widget > Keep New Products Widget Up to Date | Yes | Refreshes the widget in the block cache and the full page cache on product changes |

Your categories (or *Catalog > Storefront > Product Listing Sort by*) must sort by **Position**, which is Magento's default.

## Good to know

- In the admin, positions show as negative numbers (for example `-41249`). That is expected.
- Imports that write directly to the database (for example the native product import) do not fire save events. Run `sembricks:newest-first:apply` and flush the cache after such an import. (As a safety net the widget's block cache key changes every hour, but pages already in the full page cache keep the old widget until they are cleaned.)
- The position is set per category assignment, so it works for every store view.

## Uninstall

```bash
bin/magento sembricks:newest-first:revert   # optional: put the positions back to 0
bin/magento module:disable Sembricks_NewestFirst
composer remove sembricks/module-newest-first
bin/magento setup:upgrade
bin/magento cache:flush
```

## Support

Found a bug or have a question? Open an [issue](https://github.com/SemBricks/magento2-newest-first/issues).

## License

[MIT](LICENSE) © [SemBricks](https://sembricks.com)
