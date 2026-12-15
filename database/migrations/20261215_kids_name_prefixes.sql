-- Run only on the prefixed store schema after reviewing kids_audience.
-- Existing order snapshots are preserved. Safe to rerun.
UPDATE products p
JOIN categories c ON c.category_id = p.category_id
SET p.name = CONCAT(
    p.kids_audience, ' ',
    REGEXP_REPLACE(TRIM(p.name), '(?i)^((kids|boys|girls)([''’])?[[:space:]]+)+', '')
)
WHERE c.department = 'Kids'
  AND p.kids_audience IN ('Boys', 'Girls')
  AND CHAR_LENGTH(CONCAT(p.kids_audience, ' ', REGEXP_REPLACE(TRIM(p.name), '(?i)^((kids|boys|girls)([''’])?[[:space:]]+)+', ''))) <= 150;
