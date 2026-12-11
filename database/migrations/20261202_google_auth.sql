-- Select the existing HIFIVE database in phpMyAdmin before executing.
-- Existing users, passwords, orders and reviews are retained.
CREATE TABLE IF NOT EXISTS auth_google_identities (
 user_id INT UNSIGNED NOT NULL PRIMARY KEY,
 subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
