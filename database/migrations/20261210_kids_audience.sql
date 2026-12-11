ALTER TABLE products ADD COLUMN IF NOT EXISTS kids_audience ENUM('Boys','Girls') NULL;
UPDATE products p JOIN categories c ON c.id=p.category_id
JOIN (
    SELECT id, ROW_NUMBER() OVER (ORDER BY name, id) AS row_num
    FROM products WHERE active=1 AND category_id IN (SELECT id FROM categories WHERE department='Kids')
) ranked ON ranked.id=p.id
SET p.kids_audience=IF(MOD(ranked.row_num,2)=1,'Boys','Girls')
WHERE c.department='Kids' AND p.kids_audience IS NULL;