-- Hierarchical categories and subcategory support (auto-applied by inc/catalog.php)
ALTER TABLE categories
  ADD COLUMN IF NOT EXISTS parent_id INT UNSIGNED NULL DEFAULT NULL AFTER id,
  ADD COLUMN IF NOT EXISTS slug VARCHAR(120) NULL DEFAULT NULL AFTER name,
  ADD COLUMN IF NOT EXISTS image VARCHAR(255) NOT NULL DEFAULT '' AFTER slug,
  ADD COLUMN IF NOT EXISTS sort_order INT NOT NULL DEFAULT 0 AFTER image;

-- Note: inc/catalog.php also automatically drops any legacy single-column UNIQUE index
-- on categories.name so subcategories (e.g., Men/Women under Watches, Footwear, Accessories)
-- can share display names while keeping unique slugs.
