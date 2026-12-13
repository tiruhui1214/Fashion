<?php $accountTab = $accountTab ?? ($page === 'order' ? 'orders' : $page); ?>
<section class="container section account-space">
    <header class="account-heading">

        <h1>Hello, <?= e($currentUser['name']) ?>.</h1>

    </header>
    <div class="account-layout">
        <aside class="account-sidebar">
            <nav aria-label="Your account">
                <?php foreach (['overview' => 'Overview', 'details' => 'My details', 'orders' => 'My orders', 'addresses' => 'Saved addresses', 'reviews' => 'My reviews', 'wishlist' => 'Wishlist'] as $key => $label):
                    $href = in_array($key, ['orders', 'wishlist'], true) ? url($key, $key === 'wishlist' ? ['from' => 'account'] : []) : url('account', ['tab' => $key]); ?><a
                        href="<?= e($href) ?>" <?= $accountTab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
                <?php if ($currentUser['role'] === 'admin'): ?><a href="<?= e(url('admin')) ?>">Manage store
                        →</a><?php endif; ?>
            </nav>
            <form method="post" data-confirm="You will need to sign in again to access your account."
                data-confirm-title="Log out?" data-confirm-label="Log out" data-confirm-cancel-label="Stay signed in">
                

                                   <?= token() ?><input type="hidden" name="action" value="logout"><button class="text-button">Log
                    out</button></form>
        </aside>
        <div class="account-content" tabindex="-1">