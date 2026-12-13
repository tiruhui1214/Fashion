<?php
// Caller has already enforced administrator access and CSRF verification.
function admin_customer_address_transaction(int $customerId, callable $operation): mixed
{
    if ($customerId < 1)
        throw new InvalidArgumentException('Choose a valid customer.');
    db()->beginTransaction();
    try {
        if (!one("SELECT id FROM users WHERE id=? AND role='customer' FOR UPDATE", [$customerId]))
            throw new RuntimeException('Customer not found.');
        $result = $operation();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $error;
    }
}
function admin_customer_address_save(int $customerId, int $addressId, array $input): int
{
    if ($addressId < 0)
        throw new InvalidArgumentException('Invalid address.');
    $values = address_values($input);
    return admin_customer_address_transaction($customerId, function () use ($customerId, $addressId, $values) {
        if ($addressId && !one('SELECT id FROM addresses WHERE id=? AND user_id=?', [$addressId, $customerId]))
            throw new RuntimeException('Address not found for this customer.');
        $current = one('SELECT id FROM addresses WHERE user_id=? AND is_default=1 ORDER BY id LIMIT 1', [$customerId]);
        if (!$current || ($addressId && (int) $current['id'] === $addressId))
            $values['is_default'] = 1;
        if ($values['is_default'])
            query('UPDATE addresses SET is_default=0 WHERE user_id=?', [$customerId]);
        if ($addressId)
            query('UPDATE addresses SET label=?,recipient=?,phone=?,line1=?,line2=?,city=?,state=?,postcode=?,country=?,is_default=? WHERE id=? AND user_id=?', array_merge(array_values($values), [$addressId, $customerId]));
        else {
            query('INSERT INTO addresses(label,recipient,phone,line1,line2,city,state,postcode,country,is_default,user_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)', array_merge(array_values($values), [$customerId]));
            $addressId = (int) db()->lastInsertId();
        }
        return $addressId;
    });
}
function admin_customer_address_delete(int $customerId, int $addressId): void
{
    if ($addressId < 1)
        throw new InvalidArgumentException('Invalid address.');
    admin_customer_address_transaction($customerId, function () use ($customerId, $addressId) {
        if (!one('SELECT id FROM addresses WHERE id=? AND user_id=?', [$addressId, $customerId]))
            throw new RuntimeException('Address not found for this customer.');
        query('DELETE FROM addresses WHERE id=? AND user_id=?', [$addressId, $customerId]);
        if (!one('SELECT id FROM addresses WHERE user_id=? AND is_default=1', [$customerId])) {
            $fallback = one('SELECT id FROM addresses WHERE user_id=? ORDER BY id LIMIT 1', [$customerId]);
            if ($fallback)
                query('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?', [$fallback['id'], $customerId]);
        }
    });
}
