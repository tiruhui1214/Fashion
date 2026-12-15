<?php
require_once __DIR__ . '/review-query.php';
$accountTab = (string) ($_GET['tab'] ?? 'overview');
if (isset($_GET['address']) || isset($_GET['new_address']))
    $accountTab = 'addresses';
if (!in_array($accountTab, ['overview', 'details', 'addresses', 'reviews'], true))
    $accountTab = 'overview';
$editingAddress = isset($_GET['address']) ? one('SELECT * FROM addresses WHERE id=? AND user_id=?', [(int) $_GET['address'], $currentUser['id']]) : null;
$addresses = all('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC,id', [$currentUser['id']]);
$showAddressForm = isset($_GET['new_address']) || $editingAddress || ($old['action'] ?? '') === 'address_save';
?>
<?php require __DIR__ . '/account-shell-start.php'; ?>
<?php if ($accountTab === 'overview'):
    require_once __DIR__ . '/order-groups.php';
    $recentOrders = all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 3', [$currentUser['id']]);
    $recentOrderLabels = customer_order_labels($recentOrders);
    ?>
    <div class="account-section-heading">
        <h2>Your account</h2>
    </div>
    <div class="account-summary-grid">
        <section class="account-summary">
            <p class="eyebrow">MY DETAILS</p>
            <h3><?= e($currentUser['name']) ?></h3>
            <p><?= e($currentUser['email']) ?><br><?= e($currentUser['phone'] ?? '') ?></p>
            <a class="text-link" href="<?= e(url('account', ['tab' => 'details'])) ?>">Edit details →</a>
        </section>
        <section class="account-summary">
            <p class="eyebrow">DEFAULT ADDRESS</p>
            <?php $defaultAddress = null;
            foreach ($addresses as $a)
                if ($a['is_default']) {
                    $defaultAddress = $a;
                    break;
                } ?>
            <?php if ($defaultAddress): ?>
                <h3><?= e($defaultAddress['label']) ?></h3>
                <p><?= e($defaultAddress['recipient']) ?><br><?= e(address_snapshot($defaultAddress)) ?></p>
            <?php else: ?>
                <p>No default address yet.</p><?php endif; ?><a class="text-link"
                href="<?= e(url('account', ['tab' => 'addresses'])) ?>">Manage addresses →</a>
        </section>
    </div>
    <div class="account-section-heading">
        <h2>Recent orders</h2><a class="text-link" href="<?= e(url('orders')) ?>">View all →</a>
    </div>
    <?php if (!$recentOrders): ?>
        <p>No orders yet. <a class="text-link" href="<?= e(url('catalog')) ?>">Explore the collection →</a></p>
    <?php endif; ?>
    <?php foreach ($recentOrders as $o): ?>
        <article class="account-list-row account-recent-order">
            <div><strong><?= e($recentOrderLabels[$o['id']] ?? 'Order items unavailable') ?></strong>
                <p><?= e($o['created_at']) ?> · <?= money($o['total']) ?></p>
            </div><span class="badge"><?= e($o['status']) ?></span><a class="text-link"
                href="<?= e(url('order', ['id' => $o['id']])) ?>">View →</a>
        </article><?php endforeach; ?>
<?php elseif ($accountTab === 'details'): ?>
    <h2>My details</h2>
    <form method="post" class="form-grid account-details-form"><?= token() ?><input type="hidden" name="action"
            value="profile">
        <label>Full name<input name="name" value="<?= old('name', $currentUser['name']) ?>" maxlength="100" autocomplete="name"
                required></label>
        <label>Email address<input name="email" type="email" value="<?= old('email', $currentUser['email']) ?>" maxlength="190"
                autocomplete="email" data-profile-email="<?= e($currentUser['email']) ?>" required></label>
        <div class="profile-email-proof">
            <p>Changing your email? Confirm the new address and your current password.</p><label>Confirm new email<input
                    type="email" name="confirm_email" maxlength="190" autocomplete="off"
                    value="<?= old('confirm_email') ?>"></label><label>Current password<input type="password"
                    name="current_password" autocomplete="current-password"></label>
        </div>
        <label>Phone
            (optional)<?php require_once __DIR__ . '/phone.php';
            phone_input('phone', old('phone', $currentUser['phone'] ?? ''), false); ?></label><button
            class="btn">Save details</button>
    </form>
<?php elseif ($accountTab === 'addresses'): ?>
    <div class="account-section-heading">
        <h2><?= $showAddressForm ? ($editingAddress ? 'Edit address' : 'Add address') : 'Saved addresses' ?></h2>
        <?php if (!$showAddressForm): ?><a class="btn secondary"
                href="<?= e(url('account', ['tab' => 'addresses', 'new_address' => 1])) ?>">Add address +</a><?php endif; ?>
    </div>
    <?php if ($showAddressForm): ?>
        <section class="account-summary account-address-editor">
            <form method="post" class="form-grid"><?= token() ?><input type="hidden" name="action" value="address_save"><input
                    type="hidden" name="id" value="<?= e($editingAddress['id'] ?? 0) ?>"><label>Address label<input name="label"
                        value="<?= old('label', $editingAddress['label'] ?? 'Home') ?>" maxlength="60" required></label>
                <?php $addressFields = $editingAddress ?? [];
                $addressPrefix = 'account-';
                require __DIR__ . '/address-fields.php'; ?>
                <label class="checkbox"><input type="checkbox" name="is_default" value="1" <?= ($old['is_default'] ?? $editingAddress['is_default'] ?? !$addresses) ? 'checked' : '' ?>>Use as
                    default address</label>
                <div class="account-address-actions"><button class="btn">Save address</button>
                    <a class="text-link" href="<?= e(url('account', ['tab' => 'addresses'])) ?>">Cancel</a>
                </div>
            </form>
        </section>
    <?php else: ?>
        <?php if (!$addresses): ?>
            <p>No saved addresses yet. Add one to make checkout easier.</p><?php endif; ?>
        <div class="account-address-grid">
            <?php foreach ($addresses as $a): ?>
                <article class="address-card"><strong><?= e($a['label']) ?></strong>
                    <?= $a['is_default'] ? '<span class="badge">Default</span>' : '' ?>
                    <p><?= e($a['recipient']) ?><br><?= e(address_snapshot($a)) ?><br><?= e($a['phone']) ?></p><a class="text-link"
                        href="<?= e(url('account', ['tab' => 'addresses', 'address' => $a['id']])) ?>">Edit</a>
                    <form method="post" data-confirm="Remove this address? Existing order delivery details will be retained.">
                        <?= token() ?><input type="hidden" name="action" value="address_delete"><input type="hidden" name="id"
                            value="<?= $a['id'] ?>"><button class="text-button danger">Remove</button>
                    </form>
                </article><?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php elseif ($accountTab === 'reviews'):
    $myReviews = all('SELECT r.*,p.name product_name,p.active product_active FROM reviews r JOIN products p ON p.id=r.product_id WHERE r.user_id=? AND r.customer_deleted=0 ORDER BY r.id DESC', [$currentUser['id']]);
    require_once __DIR__ . '/review-photos.php';
    $myReviewPhotos = review_photo_tokens($myReviews);
    $reviewable = all("SELECT DISTINCT p.id,p.name FROM products p JOIN order_items i ON i.product_id=p.id JOIN orders o ON o.id=i.order_id WHERE o.user_id=? AND o.status='Completed' AND p.active=1 AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.user_id=o.user_id AND r.product_id=p.id AND r.customer_deleted=0) ORDER BY p.id DESC", [$currentUser['id']]); ?>
    <h2>My reviews</h2>
    <section class="account-summary account-review-group">
        <h3>Ready to review</h3><?php if (!$reviewable): ?>
            <p>No products awaiting a review.</p><?php endif; ?>
        <?php foreach ($reviewable as $product): ?>
            <article class="account-list-row review-ready-row"><strong><?= e($product['name']) ?></strong><a class="text-link"
                    href="<?= e(url('product', ['id' => $product['id']])) ?>#reviews">Write a review →</a></article>
        <?php endforeach; ?>
    </section>
    <section class="account-summary account-review-group">
        <h3>Submitted reviews</h3><?php if (!$myReviews): ?>
            <p>You have not submitted a review yet.</p><?php endif; ?>
        <?php foreach ($myReviews as $review): ?>
            <article class="account-review">
                <div class="account-review-heading">
                    <h4><?= e($review['product_name']) ?></h4><span
                        class="badge"><?= review_awaits_moderation($review) ? 'Pending moderation' : ($review['is_hidden'] ? 'Hidden by admin' : 'Published') ?></span>
                </div>
                <div class="account-review-rating">
                    <span class="review-stars" aria-hidden="true"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></span>
                    <span><?= (int) $review['rating'] ?> / 5</span>
                </div>
                <p class="account-review-comment"><?= e($review['comment']) ?></p>
                <?php if (isset($myReviewPhotos[$review['id']])):
                    $photoUrl = review_photo_url($myReviewPhotos[$review['id']]); ?>
                    <a class="account-review-photo" href="<?= e($photoUrl) ?>" aria-label="Open your photo for <?= e($review['product_name']) ?>">
                        <img src="<?= e($photoUrl) ?>" alt="Your review photo" width="104" height="104" loading="lazy">
                    </a>
                <?php endif; ?>
                <div class="account-review-actions"><?php if ($review['product_active']): ?><a class="text-link"
                            href="<?= e(url('product', ['id' => $review['product_id']])) ?>#reviews"><?= $review['is_hidden'] ? 'View review' : 'Edit review' ?>
                            →</a><?php endif; ?>
                    <form method="post" data-confirm="Remove your review?"><?= token() ?><input type="hidden" name="action"
                            value="review_delete"><input type="hidden" name="review_id"
                            value="<?= (int) $review['id'] ?>"><input type="hidden" name="product_id"
                            value="<?= (int) $review['product_id'] ?>"><button class="text-button danger"
                            type="submit">Remove</button></form>
                </div>
            </article><?php endforeach; ?>
    </section>
<?php endif; ?>
<?php if ($accountTab === 'details' && $currentUser['role'] === 'customer'):
    require_once __DIR__ . '/email-auth.php';
    $googleAvailable = google_ready();
    $googleLinked = google_schema_ready() ? one('SELECT user_id FROM auth_google_identities WHERE user_id=?', [(int) $currentUser['id']]) : null; ?>
    <section class="account-summary account-security" id="account-security">
        <h3>Account security</h3>
        <details class="account-security-item" <?= ($old['action'] ?? '') === 'google_start' ? 'open' : '' ?>>
            <summary>Google sign-in</summary>
            <div class="account-security-fields">
                <?php if ($googleLinked): ?>
                    <p>Your Google account is linked. Use Continue with Google to sign in.</p>
                <?php elseif ($googleAvailable): ?>
                    <p>Confirm your current password, then choose a Google account to link.</p>
                    <form method="post" class="form-grid"><?= token() ?><input type="hidden" name="action"
                            value="google_start"><input type="hidden" name="google_mode" value="link"><label>Current
                            password<input type="password" name="current_password" autocomplete="current-password"
                                required></label><button class="btn" type="submit">Link Google account</button></form>
                <?php else: ?>
                    <p>Google sign-in is currently unavailable.</p><button class="btn" type="button" disabled>Link Google
                        account</button><?php endif; ?>
            </div>
        </details>
        <details class="account-security-item" <?= ($old['action'] ?? '') === 'profile_password_change' ? 'open' : '' ?>>
            <summary>Change password</summary>
            <div class="account-security-fields">
                <form method="post" class="form-grid">
                    <?= token() ?>
                    <input type="hidden" name="action" value="profile_password_change">
                    <label>Current password<input name="current_password" type="password" autocomplete="current-password"
                            required></label>
                    <label>New password<input data-account-email="<?= e($currentUser['email']) ?>" name="password"
                            type="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
                    <label>Confirm new password<input name="confirm_password" type="password" autocomplete="new-password"
                            minlength="8" maxlength="72" required></label>
                    <button class="btn" type="submit">Change password</button>
                </form>
            </div>
        </details>
        <details class="account-security-item" <?= ($old['action'] ?? '') === 'profile_password_reset' ? 'open' : '' ?>>
            <summary>Forgot password?</summary>
            <div class="account-security-fields">
                <?php if (email_enabled() && email_schema_ready()): ?>
                    <p>Request a verification code at your account email. After resetting your password, sign in again.</p>
                    <form method="post" class="form-grid"><?= token() ?><input type="hidden" name="action"
                            value="profile_password_reset"><button class="btn" type="submit">Request reset code</button></form>
                <?php else: ?>
                    <p>Email password reset is currently unavailable.</p><?php endif; ?>
            </div>
        </details>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/account-shell-end.php'; ?>