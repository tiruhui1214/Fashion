-- Remove the temporary [TEST] marker from existing product names.
UPDATE products
SET name = TRIM(REPLACE(name, '[TEST]', ''))
WHERE LOCATE('[TEST]', name) > 0;
