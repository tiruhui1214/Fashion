CREATE TABLE IF NOT EXISTS new_in_model_images (
    product_id INT UNSIGNED NOT NULL,
    color VARCHAR(60) NOT NULL,
    image VARCHAR(255) NOT NULL,
    PRIMARY KEY (product_id, color),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
