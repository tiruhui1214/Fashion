-- Select the intended store database and back it up before applying.
ALTER TABLE products ADD COLUMN IF NOT EXISTS kids_audience ENUM('Boys','Girls','Unisex') NULL DEFAULT NULL;
ALTER TABLE products MODIFY COLUMN kids_audience ENUM('Boys','Girls','Unisex') NULL DEFAULT NULL;
