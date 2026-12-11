-- Select the website database in phpMyAdmin before importing. Safe to run again.
SET @hifive_payment_methods_ddl = IF(
 (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='stripe_payment_methods')=0,
 'ALTER TABLE orders ADD COLUMN stripe_payment_methods VARCHAR(64) NULL',
 'SELECT ''Payment method snapshot already exists'' AS result'
);
PREPARE hifive_payment_methods_stmt FROM @hifive_payment_methods_ddl;
EXECUTE hifive_payment_methods_stmt;
DEALLOCATE PREPARE hifive_payment_methods_stmt;
