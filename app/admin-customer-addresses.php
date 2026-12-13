<?php
// Every address form gets its own old-input scope and unique field IDs.
$customerAddressOld = $old;
$customerAddresses = all('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC,id', [$editing['id']]);
$addressForms = $customerAddresses;
$addressForms[] = ['id' => 0, 'label' => 'Home'];
?>
<h3>Shipping addresses</h3>
<p>Changes apply to future checkouts. Existing order delivery details are retained.</p>
<?php if (!$customerAddresses): ?>
    <p>No saved addresses.</p><?php endif; ?>
<div class="address-grid">
    <?php foreach ($addressForms as $customerAddress):
        $addressId = (int) $customerAddress['id'];
        $old = (($customerAddressOld['action'] ?? '') === 'admin_address_save' && (string) ($customerAddressOld['customer_id'] ?? '') === (string) $editing['id'] && (string) ($customerAddressOld['id'] ?? '') === (string) $addressId) ? $customerAddressOld : [];
        ?>
        <article class="address-card">
            <?php if ($addressId): ?><strong><?= e($customerAddress['label']) ?></strong>
                <?php if ($customerAddress['is_default']): ?><span class="badge">Default</span><?php endif; ?>
                <p><?= e($customerAddress['recipient']) ?><br><?= e(address_snapshot($customerAddress)) ?><br><?= e($customerAddress['phone']) ?>
                </p><?php endif; ?>
            <details <?= ($old || !$addressId) ? 'open' : '' ?>>
                <summary><?= $addressId ? 'Edit address' : 'Add address' ?></summary>
                <form method="post" class="form-grid">
                    <?php admin_hidden('admin_address_save', 'customers', $addressId); ?><input type="hidden"
                        name="customer_id" value="<?= e($editing['id']) ?>">
                    <label>Address label<input id="customer-<?= e($editing['id']) ?>-address-<?= $addressId ?>-label"
                            name="label" value="<?= old('label', $customerAddress['label']) ?>" maxlength="60"
                            required></label>
                    <?php $addressFields = $customerAddress;
                    $addressPrefix = 'customer-' . $editing['id'] . '-address-' . $addressId . '-';
                    $addressFieldsRequired = true;
                    require __DIR__ . '/address-fields.php'; ?>
                    <label><input type="checkbox" name="is_default" value="1"
                            <?= ($old ? isset($old['is_default']) : !empty($customerAddress['is_default'])) ? 'checked' : '' ?>>
                        Default shipping address</label>
                    <button class="btn">Save address</button>
                </form>
            </details>
            <?php if ($addressId): ?>
                <form method="post"
                    data-confirm="Delete this customer address? Existing order delivery details will be retained.">
                    <?php admin_hidden('admin_address_delete', 'customers', $addressId); ?><input type="hidden" name="customer_id"
                        value="<?= e($editing['id']) ?>"><button class="text-button">Delete address</button></form><?php endif; ?>
        </article>
    <?php endforeach;
    $old = $customerAddressOld; ?>
</div>