<?php
// Copy to auth.local.php on each server. Never commit secrets.
return [
    'email_enabled'=>filter_var(getenv('HIFIVE_EMAIL_ENABLED')?:'false',FILTER_VALIDATE_BOOLEAN),
    'email_secret'=>getenv('HIFIVE_EMAIL_SECRET')?:'', // independent random key of at least 32 characters; keep stable
    'smtp_username'=>getenv('HIFIVE_SMTP_USERNAME')?:'', // full dedicated Gmail address
    'smtp_password'=>getenv('HIFIVE_SMTP_PASSWORD')?:'', // Gmail app password, not Google account password
    'smtp_from'=>getenv('HIFIVE_SMTP_FROM')?:'', // use the same Gmail address
    'base_url'=>getenv('HIFIVE_AUTH_BASE_URL')?:'', // e.g. https://your-site.alwaysdata.net (no trailing /index.php)
    'google_enabled'=>filter_var(getenv('HIFIVE_GOOGLE_ENABLED')?:'false',FILTER_VALIDATE_BOOLEAN),
    'google_client_id'=>getenv('HIFIVE_GOOGLE_CLIENT_ID')?:'',
    'google_client_secret'=>getenv('HIFIVE_GOOGLE_CLIENT_SECRET')?:'',
];
