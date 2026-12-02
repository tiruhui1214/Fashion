-- Select the existing database first. Back up before applying.
-- Additive only: existing users remain able to sign in; new verified signups are created after OTP confirmation.
CREATE TABLE IF NOT EXISTS auth_security (
 user_id INT UNSIGNED PRIMARY KEY,
 session_version INT UNSIGNED NOT NULL DEFAULT 0,
 email_verified_at BIGINT UNSIGNED NULL,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS auth_email_challenges (
 id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 purpose VARCHAR(16) NOT NULL,
 email VARCHAR(190) NOT NULL,
 code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload MEDIUMTEXT NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 created_at BIGINT UNSIGNED NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 used_at BIGINT UNSIGNED NULL,
 revoked_at BIGINT UNSIGNED NULL,
 INDEX auth_email_lookup(email,purpose), INDEX auth_email_expiry(expires_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS auth_email_limits (
 rate_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 window_start BIGINT UNSIGNED NOT NULL,
 requests INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS auth_email_queue (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 challenge_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
 payload MEDIUMTEXT NOT NULL,
 status VARCHAR(16) NOT NULL DEFAULT 'pending',
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 available_at BIGINT UNSIGNED NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 claimed_at BIGINT UNSIGNED NULL,
 INDEX auth_queue_pending(status,available_at)
) ENGINE=InnoDB;
