<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    return;
require_once __DIR__ . '/email-auth.php';
$wishlistJson = ($_POST['action'] ?? '') === 'wishlist' && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$cartJson = in_array($_POST['action'] ?? '', ['cart_add', 'cart_select', 'cart_update', 'cart_delete', 'cart_variant_edit'], true) && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$asyncJson = $wishlistJson || $cartJson;
$authJson = in_array($_POST['action'] ?? '', ['login', 'register', 'email_forgot', 'email_verify', 'email_resend', 'email_reset'], true) && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
if ($cartJson)
    require_once __DIR__ . '/cart-drawer.php';
$asyncReply = static function (array $body, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
try {
    if ($asyncJson) {
        if (!user())
            $asyncReply(['ok' => false, 'message' => $cartJson ? 'Please sign in to use your bag.' : 'Please sign in to save items.', 'login_url' => navigation_login_url()], 401);
        try {
            check_csrf();
        } catch (Throwable $e) {
            $asyncReply(['ok' => false, 'message' => 'Your session expired. Refresh the page and try again.'], 419);
        }
    } else
        check_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'contact_submit') {
        require_once __DIR__ . '/contact-service.php';
        contact_submit();
    }
    if ($action === 'admin_password_change' && ($_GET['page'] ?? '') !== 'admin')
        throw new RuntimeException('Use administrator account settings to change your password.');
    if ($action === 'google_start') {
        require_once __DIR__ . '/google-auth.php';
        google_start();
    }
    if ($action === 'profile_password_reset') {
        $account = user();
        if (!$account || $account['role'] !== 'customer')
            throw new RuntimeException('Sign in as a customer to reset your password.');
        $destination = email_request_reset(['email' => $account['email']], (int) $account['id']);
        header('Location: ' . $destination);
        exit;
    }
    if (in_array($action, ['email_forgot', 'email_verify', 'email_resend', 'email_reset'], true) || ($action === 'register' && email_enabled())) {
        if (in_array($action, ['email_verify', 'email_resend', 'email_reset'], true)) {
            $profileId = $action === 'email_reset' ? ($_SESSION['reset_grant']['profile_id'] ?? null) : ($_SESSION['email_profile_id'] ?? null);
            if (!email_flow_allowed($profileId))
                throw new RuntimeException('Start a new verification request.');
        } elseif (user())
            throw new RuntimeException('Sign out before starting this request.');
        $destination = match ($action) {
            'register' => email_request_registration($_POST),
            'email_forgot' => email_request_reset($_POST),
            'email_verify' => email_verify(is_string($_POST['code'] ?? null) ? $_POST['code'] : ''),
            'email_resend' => email_resend(),
            'email_reset' => email_reset_password($_POST)
        };
        if ($authJson)
            $asyncReply(['ok' => true, 'redirect_url' => $destination]);
        header('Location: ' . $destination);
        exit;
    }
    if (in_array($action, ['register', 'login'], true)) {
        $email = strtolower(text_input('email', 190));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))
            throw new FormValidationException('Enter a valid email address.', ['email' => 'Enter a valid email address.']);
        $password = (string) ($_POST['password'] ?? '');
        if ($action === 'register') {
            $name = text_input('name', 100);
            $newHash = new_password_hash($password, (string) ($_POST['confirm_password'] ?? ''), $email);
            if (one('SELECT id FROM users WHERE email=?', [$email]))
                throw new RuntimeException('This email is already registered. Please sign in.');
            query("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'customer')", [$name, $email, $newHash]);
            $u = ['id' => db()->lastInsertId()];
        } else {
            $loginRole = ($_GET['page'] ?? 'login') === 'adminlogin' ? 'admin' : 'customer';
            $u = one('SELECT * FROM users WHERE email=?', [$email]);
            if (!$u || !$u['active'] || !password_verify($password, $u['password_hash']) || $u['role'] !== $loginRole)
                throw new RuntimeException('Email or password is incorrect.');
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['auth_version'] = email_current_version((int) $u['id']);
        $_SESSION['chat_ui_epoch'] = bin2hex(random_bytes(12));
        $_SESSION['navigation_epoch'] = bin2hex(random_bytes(12));
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        unset($_SESSION['checkout_key'], $_SESSION['quote_secret'], $_SESSION['promo_code'], $_SESSION['assistant'], $_SESSION['cart_recommendations']);
        flash('Welcome to HIFIVE.');
        $returnTarget = navigation_target($_POST['return_to'] ?? $_GET['return_to'] ?? null, $action === 'login' && $u['role'] === 'admin' ? 'admin' : 'customer');
        if ($authJson)
            $asyncReply(['ok' => true, 'redirect_url' => $returnTarget ?? url($action === 'login' ? ($u['role'] === 'admin' ? 'admin' : 'home') : 'account')]);
        if ($returnTarget) {
            header('Location: ' . $returnTarget);
            exit;
        }
        go($action === 'login' ? ($u['role'] === 'admin' ? 'admin' : 'home') : 'account');
    }
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('You have signed out.');
        go();
    }
    $u = login_required();
    $uid = (int) $u['id'];
    require __DIR__ . '/feature-actions.php';
    if ($action === 'wishlist') {
        $id = integer_input('id', 1);
        if (!one('SELECT id FROM products WHERE id=? AND active=1', [$id]))
            throw new RuntimeException('Product unavailable.');
        if (one('SELECT product_id FROM wishlist WHERE user_id=? AND product_id=?', [$uid, $id])) {
            query('DELETE FROM wishlist WHERE user_id=? AND product_id=?', [$uid, $id]);
            $saved = false;
            $wishlistMessage = 'Removed from your wishlist.';
        } else {
            query('INSERT INTO wishlist(user_id,product_id) VALUES(?,?)', [$uid, $id]);
            $saved = true;
            $wishlistMessage = 'Saved to your wishlist.';
        }
        if ($wishlistJson)
            $asyncReply(['ok' => true, 'saved' => $saved, 'product_id' => $id, 'message' => $wishlistMessage]);
        flash($wishlistMessage);
    } elseif ($action === 'cart_add') {
        $id = integer_input('variant_id', 1);
        $quantity = integer_input('quantity', 1, 99);
        db()->beginTransaction();
        // Serialise cart additions for this user and lock the selected stock row.
        one('SELECT id FROM users WHERE id=? FOR UPDATE', [$uid]);
        stripe_guard_cart($uid, null, $id);
        $v = one('SELECT v.*,(v.active AND p.active) active,c.department FROM variants v JOIN products p ON p.id=v.product_id JOIN categories c ON c.id=p.category_id WHERE v.id=? FOR UPDATE', [$id]);
        $existing = one('SELECT * FROM cart_items WHERE user_id=? AND variant_id=? FOR UPDATE', [$uid, $id]);
        $total = $quantity + (int) ($existing['quantity'] ?? 0);
        if (!$v || !$v['active'] || !in_array($v['size'], department_size_options($v['department']), true) || $total > (int) $v['stock'] || $total > 99)
            throw new RuntimeException('The requested quantity is unavailable.');
        query('INSERT INTO cart_items(user_id,variant_id,quantity,is_selected) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)', [$uid, $id, $total]);
        db()->commit();
        if ($cartJson)
            $asyncReply(cart_drawer_payload($uid) + ['message' => 'Added to your bag.']);
        flash('Added to your bag.');
        go('cart');
    } elseif ($action === 'cancel_order') {
        cancel_order(integer_input('id', 1), $uid, $u['role'] === 'admin');
        flash('Order cancelled. Stock has been restored.');
        go($u['role'] === 'admin' ? 'admin' : 'orders', $u['role'] === 'admin' ? ['section' => 'orders'] : []);
    } elseif ($action === 'review_delete') {
        require_once __DIR__ . '/review-photos.php';
        require_once __DIR__ . '/review-replies.php';
        $productId = integer_input('product_id', 1);
        $reviewId = integer_input('review_id', 1, 4294967295);
        $withPhotoTable = review_photo_available();
        $withReplyTable = review_replies_available();
        db()->beginTransaction();
        one('SELECT id FROM users WHERE id=? FOR UPDATE', [$uid]);
        $removed = query('UPDATE reviews SET customer_deleted=1 WHERE id=? AND user_id=? AND product_id=? AND customer_deleted=0', [$reviewId, $uid, $productId]);
        if (!$removed->rowCount())
            throw new RuntimeException('This review is no longer available to remove.');
        if ($withPhotoTable) {
            query('DELETE FROM review_photos WHERE review_id=?', [$reviewId]);
        }
        if ($withReplyTable) {
            query('DELETE FROM review_replies WHERE review_id=?', [$reviewId]);
        }
        db()->commit();
        flash('Review removed.');
        if (($_GET['page'] ?? '') === 'account')
            go('account', ['tab' => 'reviews']);
        go('product', ['id' => (int) $_POST['product_id']]);
    } elseif (str_starts_with($action, 'admin_')) {
        admin_required();
        require ROOT . '/app/admin-actions.php';
    } elseif ($action !== 'wishlist')
        throw new RuntimeException('Unknown action.');
} catch (Throwable $ex) {
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo']->inTransaction())
        $GLOBALS['pdo']->rollBack();
    try {
        if (db()->inTransaction())
            db()->rollBack();
    } catch (Throwable $ignored) {
    }
    if ($ex instanceof PDOException) {
        error_log($ex->getMessage());
        $message = $ex->getCode() === '23000' ? 'This record is in use, or a value already exists. Check the data before trying again.' : 'Database operation failed. Please try again.';
    } else
        $message = $ex->getMessage();
    if ($asyncJson || $authJson)
        $asyncReply(['ok' => false, 'message' => $message, 'errors' => $ex instanceof FormValidationException ? $ex->errors : [], 'item_id' => $ex instanceof FormValidationException ? $ex->itemId : null], $ex instanceof PDOException ? 500 : 400);
    if ($ex instanceof FormValidationException || str_starts_with((string) ($_POST['action'] ?? ''), 'admin_'))
        $_SESSION['field_errors'] = ['action' => (string) ($_POST['action'] ?? ''), 'errors' => $ex instanceof FormValidationException ? $ex->errors : [], 'item_id' => $ex instanceof FormValidationException ? $ex->itemId : null, 'record_id' => is_scalar($_POST['id'] ?? null) ? (string) $_POST['id'] : null];
    flash($message, 'error');
    // Keep normal field values across the redirect; never retain passwords, tokens or uploaded files.
    $_SESSION['old'] = array_filter($_POST, fn($value, $key) => is_scalar($value) && !in_array($key, ['password', 'confirm_password', 'current_password', 'code', 'csrf', 'checkout_key'], true), ARRAY_FILTER_USE_BOTH);
}
header('Location: ' . url((string) ($_GET['page'] ?? 'home'), array_diff_key($_GET, ['page' => true])));
exit;
