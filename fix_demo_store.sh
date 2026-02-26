#!/bin/bash

DB_FILE="database/database.sqlite"

if [ ! -f "$DB_FILE" ]; then
    echo "Database file not found at $DB_FILE"
    exit 1
fi

echo "Fixing Demo Store data..."

# Generate UUIDs
THEME_ID=$(uuidgen | tr '[:upper:]' '[:lower:]')
STORE_ID=$(uuidgen | tr '[:upper:]' '[:lower:]')
BANNER1_ID=$(uuidgen | tr '[:upper:]' '[:lower:]')
BANNER2_ID=$(uuidgen | tr '[:upper:]' '[:lower:]')

# SQL Commands
sqlite3 "$DB_FILE" <<EOF
-- Enable foreign keys
PRAGMA foreign_keys = ON;

-- 1. Create Theme (if not exists)
INSERT OR IGNORE INTO store_themes (id, name, slug, description, is_active, default_colors, created_at, updated_at)
VALUES (
  '$THEME_ID',
  'Modern Shop',
  'modern-shop',
  'Theme created by script',
  1,
  '{"primary":"#10B981"}',
  datetime('now'),
  datetime('now')
);

-- 2. Create Virtual Store (if not exists)
INSERT OR IGNORE INTO virtual_stores (id, company_id, slug, name, theme_id, is_published, published_at, show_prices, show_stock, allow_cart, primary_color, created_at, updated_at)
SELECT
  '$STORE_ID',
  c.id,
  'demo-store',
  'Tienda Demo Dixie',
  (SELECT id FROM store_themes WHERE slug = 'modern-shop'),
  1,
  datetime('now'),
  1,
  1,
  1,
  '#10B981',
  datetime('now'),
  datetime('now')
FROM companies c
JOIN users u ON c.owner_id = u.id
WHERE u.email = 'demo@dixie.pe';

-- 3. Update Products for this company
UPDATE products
SET is_visible_in_store = 1,
    is_featured = (abs(random()) % 2),
    slug = lower(hex(randomblob(4))) || '-' || replace(lower(name), ' ', '-'),
    image = COALESCE(image, 'https://via.placeholder.com/400?text=' || replace(name, ' ', '+'))
WHERE company_id = (
  SELECT c.id
  FROM companies c
  JOIN users u ON c.owner_id = u.id
  WHERE u.email = 'demo@dixie.pe'
);

-- 4. Create Banners (only if none exist for this store)
INSERT INTO store_banners (id, store_id, title, subtitle, image_desktop, button_text, link_url, position, sort_order, is_active, created_at, updated_at)
SELECT
  '$BANNER1_ID',
  id,
  'Gran Liquidación de Verano',
  'Descuentos de hasta 50%',
  'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1200&q=80',
  'Comprar Ahora',
  '/catalog',
  'hero',
  1,
  1,
  datetime('now'),
  datetime('now')
FROM virtual_stores
WHERE slug = 'demo-store'
AND NOT EXISTS (SELECT 1 FROM store_banners WHERE store_id = virtual_stores.id);

INSERT INTO store_banners (id, store_id, title, subtitle, image_desktop, button_text, link_url, position, sort_order, is_active, created_at, updated_at)
SELECT
  '$BANNER2_ID',
  id,
  'Nueva Colección 2026',
  'Lo último en tecnología',
  'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=1200&q=80',
  'Ver Novedades',
  '/catalog?sort=newest',
  'hero',
  2,
  1,
  datetime('now'),
  datetime('now')
FROM virtual_stores
WHERE slug = 'demo-store'
AND NOT EXISTS (SELECT 1 FROM store_banners WHERE store_id = virtual_stores.id AND id != '$BANNER1_ID');

EOF

echo "Done."
