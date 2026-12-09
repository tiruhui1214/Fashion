ALTER TABLE products ADD COLUMN IF NOT EXISTS new_in_at DATETIME NULL;

-- Start with the twelve most recent published products if no selection exists.
UPDATE products
JOIN (SELECT id, created_at FROM products WHERE active=1 ORDER BY created_at DESC, id DESC LIMIT 12) AS initial_selection
    ON initial_selection.id=products.id
CROSS JOIN (SELECT COUNT(*) AS selected_count FROM products WHERE new_in_at IS NOT NULL) AS selection_state
SET products.new_in_at=initial_selection.created_at
WHERE selection_state.selected_count=0;
