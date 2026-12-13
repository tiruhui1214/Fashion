<?php
declare(strict_types=1);
/** Release the browser session during provider work, then persist only a current result. */
function recommendation_cached(string $fingerprint, callable $compute, callable $refresh, callable $currentFingerprint): array
{
    $cached = $_SESSION['cart_recommendations'] ?? null;
    if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint && ($cached['expires'] ?? 0) > time() && is_array($cached['result'] ?? null))
        return $refresh($cached['result']);
    $active = session_status() === PHP_SESSION_ACTIVE;
    $owner = $_SESSION['uid'] ?? null;
    if ($active)
        session_write_close();
    $result = $compute();
    if (!$active) {
        $_SESSION['cart_recommendations'] = ['fingerprint' => $fingerprint, 'expires' => time() + 600, 'result' => $result];
        return $result;
    }
    $cookies = ini_get('session.use_cookies');
    $limiter = session_cache_limiter();
    try {
        // Do not emit a Set-Cookie for an old session if another request logged out.
        if (!@session_start(['use_cookies' => false, 'cache_limiter' => '']))
            return $result;
        if (($_SESSION['uid'] ?? null) === $owner && $currentFingerprint() === $fingerprint)
            $_SESSION['cart_recommendations'] = ['fingerprint' => $fingerprint, 'expires' => time() + 600, 'result' => $result];
    } finally {
        if (session_status() === PHP_SESSION_ACTIVE)
            session_write_close();
        ini_set('session.use_cookies', (string) $cookies);
        session_cache_limiter($limiter);
    }
    return $result;
}
