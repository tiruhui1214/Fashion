INSERT INTO settings (setting_key, setting_value) VALUES
    ('contact_phone', '011-28821496'),
    ('contact_whatsapp', '601128821496')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
