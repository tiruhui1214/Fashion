<?php
// Included after the existing admin and CSRF gates in admin-feature-actions.php.
if (in_array($action, ['admin_address_save', 'admin_address_delete'], true)) {
    require_once __DIR__ . '/customer-address-service.php';
    // Validate independently of the generic action ID so arrays, overflow and foreign IDs fail closed.
    $customerValue = scalar_value($_POST, 'customer_id');
    if (!preg_match('/^[1-9][0-9]*$/D', $customerValue) || filter_var($customerValue, FILTER_VALIDATE_INT) === false)
        throw new RuntimeException('Choose a valid customer.');
    $customerId = (int) $customerValue;
    $addressId = integer_input('id', $action === 'admin_address_delete' ? 1 : 0, PHP_INT_MAX);
    if ($action === 'admin_address_save') {
        admin_customer_address_save($customerId, $addressId, $_POST);
        flash('Customer address saved.');
    } else {
        admin_customer_address_delete($customerId, $addressId);
        flash('Customer address removed.');
    }
    go('admin', admin_list_return('customers', ['edit' => $customerId, 'tab' => 'addresses']));
}
