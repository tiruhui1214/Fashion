<?php
$search = scalar_value($_GET, 'search');
$editing = isset($_GET['edit']) ? one("SELECT * FROM users WHERE id=? AND role='customer'", [(int) $_GET['edit']]) : null;
$customerWhere = " WHERE role='customer'" . ($search !== '' ? ' AND (name LIKE ? OR email LIKE ?)' : '');
$customerParams = $search !== '' ? ['%' . $search . '%', '%' . $search . '%'] : [];
$statusFilter = scalar_value($_GET, 'status');
if (in_array($statusFilter, ['active', 'inactive'], true)) {
  $customerWhere .= ' AND active=?';
  $customerParams[] = (int) ($statusFilter === 'active');
}
$customerPaging = admin_page_window((int) (one('SELECT COUNT(*) n FROM users' . $customerWhere, $customerParams)['n'] ?? 0), $_GET['list_page'] ?? 1);
$customers = all('SELECT * FROM users' . $customerWhere . ' ORDER BY id DESC LIMIT ' . $customerPaging['size'] . ' OFFSET ' . $customerPaging['offset'], $customerParams);
$status = scalar_value($_GET, 'status');
$listParams = ['section' => 'customers', 'search' => $search, 'status' => $status, 'list_page' => $customerPaging['page']];
$tab = scalar_value($_GET, 'tab', 'profile');
if (!in_array($tab, ['profile', 'orders', 'addresses'], true))
  $tab = 'profile';
$showEdit = isset($_GET['add']) || isset($_GET['form']) || ($old['action'] ?? '') === 'admin_customer_save';
$statusBadge = static fn($active) => $active ? 'Active' : 'Inactive';
?>
<?php if (!$editing && !$showEdit): ?>
  <section class="admin-card customer-register">
    <div class="admin-filter-bar">
      <form method="get" class="inline-form">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="customers">
        <label>Customer name or email<input name="search" value="<?= e($search) ?>" maxlength="100"></label>
        <label>Status<select name="status">
            <option value="">All</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select></label>
        <button class="btn">Search</button><a class="text-link"
          href="<?= e(url('admin', ['section' => 'customers'])) ?>">Clear</a>
      </form>
    </div>
    <div class="admin-register-heading">
      <h2>Customer records</h2><a class="btn" href="<?= e(url('admin', $listParams + ['add' => 1])) ?>">Add customer</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Customer</th>
            <th>Account phone</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $customer): ?>
            <tr>
              <td><?= e($customer['name']) ?><small><?= e($customer['email']) ?></small></td>
              <td><?= e($customer['phone'] ?: 'Not provided') ?></td>
              <td><span
                  class="badge enquiry-status <?= $customer['active'] ? 'is-resolved' : 'is-new' ?>"><?= e($statusBadge($customer['active'])) ?></span>
              </td>
              <td><a class="text-link" href="<?= e(url('admin', $listParams + ['edit' => $customer['id']])) ?>">View →</a></td>
            </tr><?php endforeach; ?>
          <?php if (!$customers): ?>
            <tr>
              <td colspan="4">No customers found.</td>
            </tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php page_number_links($customerPaging, 'admin', ['section', 'search', 'status'], 'admin-pagination'); ?>
  </section>
<?php else: ?>
  <a class="text-link admin-back-link" href="<?= e(url('admin', $listParams)) ?>">← Back</a>
  <section class="admin-card customer-record">
    <div class="admin-register-heading">
      <h2><?= e($editing['name'] ?? 'Add customer') ?></h2><?php if ($editing): ?><span
          class="badge enquiry-status <?= $editing['active'] ? 'is-resolved' : 'is-new' ?>"><?= e($statusBadge($editing['active'])) ?></span><?php endif; ?>
    </div>
    <?php if ($editing): ?>
      <nav class="admin-workspace-tabs" aria-label="Customer record">
        <?php foreach (['profile' => 'Profile', 'orders' => 'Orders', 'addresses' => 'Addresses'] as $key => $label): ?>
          <a href="<?= e(url('admin', $listParams + ['edit' => $editing['id'], 'tab' => $key])) ?>"
            <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav><?php endif; ?>
    <?php if ($tab === 'orders' && $editing):
      $ordersPager = admin_page_window((int) one('SELECT COUNT(*) n FROM orders WHERE user_id=?', [$editing['id']])['n'], $_GET['order_page'] ?? 1, 10);
      $history = all('SELECT reference,id,created_at,total,status FROM orders WHERE user_id=? ORDER BY id DESC LIMIT ' . $ordersPager['size'] . ' OFFSET ' . $ordersPager['offset'], [$editing['id']]);
      ?>
      <?php if (!$history): ?>
        <p>No orders.</p><?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Order</th>
                <th>Placed</th>
                <th>Total</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($history as $order): ?>
                <tr>
                  <td><a href="<?= e(url('admin', ['section' => 'orders', 'view' => $order['id']])) ?>"><?= e($order['reference']) ?></a>
                  </td>
                  <td><?= e($order['created_at']) ?></td>
                  <td><?= money($order['total']) ?></td>
                  <td><span class="badge"><?= e($order['status']) ?></span></td>
                </tr><?php endforeach; ?>
            </tbody>
          </table>
        </div><?php endif; ?>
      <nav class="admin-pagination" aria-label="Customer order pages">
        <?php foreach (['Previous' => $ordersPager['page'] - 1, 'Next' => $ordersPager['page'] + 1] as $label => $number):
          if ($number >= 1 && $number <= $ordersPager['pages']): ?>
            <a
              href="<?= e(url('admin', $listParams + ['edit' => $editing['id'], 'tab' => 'orders', 'order_page' => $number])) ?>"><?= e($label) ?></a>
          <?php endif; endforeach; ?>
      </nav>
    <?php elseif ($tab === 'addresses' && $editing): require __DIR__ . '/admin-customer-addresses.php'; ?>
    <?php elseif ($showEdit):
      $customerPageOld = $old;
      $old = ($old['action'] ?? '') === 'admin_customer_save' ? $old : []; ?>
      <form method="post" class="form-grid" <?php if ($editing && !empty($editing['active'])): ?>data-confirm-if-disabled="This customer will no longer be able to sign in. Existing orders and history will be retained."
          data-confirm-title="Deactivate customer?" data-confirm-label="Deactivate" data-confirm-cancel-label="Keep editing"
        <?php endif; ?>>
        <?php admin_hidden('admin_customer_save', 'customers', (int) ($editing['id'] ?? 0));
        afield('name', 'Customer name', $editing['name'] ?? '');
        afield('email', 'Email', $editing['email'] ?? '', 'email');
        afield('phone', 'Phone', $editing['phone'] ?? '', 'text', false);
        if (!$editing) {
          afield('password', 'Initial password', '', 'password');
          afield('confirm_password', 'Confirm initial password', '', 'password');
        }
        acheck('active', 'Account active', (bool) ($editing['active'] ?? true)); ?><button
          class="btn">Save customer</button></form>
      <?php $old = $customerPageOld; else: ?>
      <dl class="customer-record-facts">
        <div>
          <dt>Email</dt>
          <dd><?= e($editing['email']) ?></dd>
        </div>
        <div>
          <dt>Account phone</dt>
          <dd><?= e($editing['phone'] ?: 'Not provided') ?></dd>
        </div>
      </dl>
      <div class="customer-record-actions"><a class="btn"
          href="<?= e(url('admin', $listParams + ['edit' => $editing['id'], 'form' => 1])) ?>">Edit details</a>
        <?php delete_form('admin_customer_delete', 'customers', (int) $editing['id']); ?></div>
    <?php endif; ?>
  </section>
<?php endif; ?>