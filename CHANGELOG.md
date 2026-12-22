# Changelog

## 1.0.0 - 2026-12-22

- First public release.
- New category assignments (position 0) get position -product_id: newest products first, manual positions untouched.
- Works for product saves, "Save & Duplicate" copies (which inherit the original's position) and for products added in the category's "Products in Category" grid.
- `sembricks:newest-first:apply` (with `--positions`, `--copied`, `--all`) and `sembricks:newest-first:revert` commands for existing data, both with `--dry-run`.
- Keeps the "Catalog New Products List" widget up to date (block cache and full page cache), also after mass actions.
- Both features can be switched off under Stores > Configuration > Catalog > Newest First.
