CREATE TABLE IF NOT EXISTS contact_enquiries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reference CHAR(19) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  topic VARCHAR(32) NOT NULL,
  message TEXT NOT NULL,
  order_reference VARCHAR(40) DEFAULT NULL,
  status ENUM('New','In progress','Resolved') NOT NULL DEFAULT 'New',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY contact_status_created (status, created_at),
  KEY contact_email_created (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
