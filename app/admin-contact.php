<?php
require_once __DIR__ . '/contact-service.php';
if (!contact_available()) { ?>
  <p class="notice info">Apply the contact enquiries database upgrade to enable the inbox.</p>
  <?php return;
}
$statuses = contact_statuses();
$statusClasses = ['New' => 'is-new', 'In progress' => 'is-progress', 'Resolved' => 'is-resolved'];
$topics = contact_topics();
$status = scalar_value($_GET, 'status');
$topic = scalar_value($_GET, 'topic');
$search = substr(trim(scalar_value($_GET, 'search')), 0, 100);
$where = ['1=1'];
$params = [];
if (in_array($status, $statuses, true)) {
  $where[] = 'status=?';
  $params[] = $status;
}
if (in_array($topic, $topics, true)) {
  $where[] = 'topic=?';
  $params[] = $topic;
}
if ($search !== '') {
  $where[] = '(reference LIKE ? OR name LIKE ? OR email LIKE ?)';
  array_push($params, ...array_fill(0, 3, '%' . $search . '%'));
}
$from = ' FROM contact_enquiries WHERE ' . implode(' AND ', $where);
$paging = admin_page_window((int) one('SELECT COUNT(*) n' . $from, $params)['n'], $_GET['list_page'] ?? 1);
$rows = all('SELECT id,reference,name,topic,status,created_at' . $from . ' ORDER BY id DESC LIMIT ' . $paging['size'] . ' OFFSET ' . $paging['offset'], $params);
$view = (int) scalar_value($_GET, 'view');
$detail = $view ? one('SELECT * FROM contact_enquiries WHERE id=?', [$view]) : null;
?>
<section class="admin-card">
  <div class="admin-filter-bar">
    <form method="get" class="inline-form">
      <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="enquiries">
      <label>Enquiry number, name or email<input name="search" maxlength="100" value="<?= e($search) ?>"></label>
      <label>Status<select name="status">
          <option value="">All</option><?php foreach ($statuses as $label): ?>
            <option <?= $status === $label ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select></label>
      <label>Topic<select name="topic">
          <option value="">All</option><?php foreach ($topics as $label): ?>
            <option <?= $topic === $label ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select></label>
      <button class="btn btn-outline">Search</button><a href="<?= e(url('admin', ['section' => 'enquiries'])) ?>">Clear</a>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Enquiry</th>
          <th>Customer</th>
          <th>Topic</th>
          <th>Received</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr <?= $view === (int) $row['id'] ? 'class="admin-current-row"' : '' ?>>
            <td><a
                href="<?= e(url('admin', ['section' => 'enquiries', 'view' => $row['id'], 'search' => $search, 'status' => $status, 'topic' => $topic, 'list_page' => $paging['page']])) ?>"><?= e($row['reference']) ?></a>
            </td>
            <td><?= e($row['name']) ?></td>
            <td><?= e($row['topic']) ?></td>
            <td><?= e($row['created_at']) ?></td>
            <td><span
                class="badge enquiry-status <?= e($statusClasses[$row['status']] ?? '') ?>"><?= e($row['status']) ?></span></td>
          </tr><?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="5">No enquiries found.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php page_number_links($paging, 'admin', ['section', 'search', 'status', 'topic'], 'admin-pagination'); ?>
</section>
<?php if ($detail): ?>
  <section class="admin-card enquiry-detail">
    <header class="enquiry-detail-heading">
      <h2><?= e($detail['reference']) ?></h2>
      <span class="badge enquiry-status <?= e($statusClasses[$detail['status']] ?? '') ?>"><?= e($detail['status']) ?></span>
    </header>
    <div class="enquiry-detail-grid">
      <section class="enquiry-message">
        <h3>Message</h3>
        <p class="enquiry-meta"><?= e($detail['topic']) ?> · <?= e($detail['created_at']) ?></p>
        <?php if ($detail['order_reference']): ?>
          <p>Order #<?= e($detail['order_reference']) ?></p><?php endif; ?>
        <p class="enquiry-copy"><?= e($detail['message']) ?></p>
      </section>
      <section class="enquiry-processing">
        <h3>Customer</h3>
        <p><?= e($detail['name']) ?><br><?= e($detail['email']) ?></p>
        <?php
        $companyMailbox = 'hifivefashionstore@gmail.com';
        $compose = 'https://mail.google.com/mail/?' . http_build_query([
          'authuser' => $companyMailbox,
          'view' => 'cm',
          'fs' => '1',
          'to' => $detail['email'],
          'su' => 'HIFIVE enquiry ' . $detail['reference'],
        ], '', '&', PHP_QUERY_RFC3986);
        $gmailLogin = 'https://accounts.google.com/AccountChooser?' . http_build_query([
          'Email' => $companyMailbox,
          'continue' => $compose,
        ], '', '&', PHP_QUERY_RFC3986);
        ?>
        <a class="text-link" href="<?= e($gmailLogin) ?>" target="_blank" rel="noopener noreferrer">Sign in to HIFIVE Gmail
          to reply ↗</a>
        <p class="enquiry-meta">Choose <?= e($companyMailbox) ?> and check the From address before sending.</p>
        <form method="post" class="inline-form">
          <?php admin_hidden('admin_contact_status', 'enquiries', (int) $detail['id']); ?>
          <label>Status<select name="status"><?php foreach ($statuses as $label): ?>
                <option <?= $detail['status'] === $label ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></label>
          <button class="btn">Save status</button>
        </form>
      </section>
    </div>
  </section><?php endif; ?>