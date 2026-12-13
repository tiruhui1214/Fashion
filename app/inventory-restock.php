<?php
declare(strict_types=1);

const INVENTORY_STOCK_LIMIT = 100000;

function restock_variant(int $variantId, int $quantity, string $requestId): array
{
    if (!preg_match('/\A[a-f0-9]{32}\z/', $requestId)) {
        throw new RuntimeException('Open Add Stock again to start a restock request.');
    }

    $connection = db();
    $connection->beginTransaction();
    try {
        $variant = one('SELECT product_id, stock FROM variants WHERE id=? FOR UPDATE', [$variantId]);
        if (!$variant) {
            throw new RuntimeException('Variant not found.');
        }

        $stock = (int) $variant['stock'];
        $alreadyRecorded = false;
        try {
            query(
                'INSERT INTO inventory_restocks(request_id, variant_id, quantity) VALUES (?, ?, ?)',
                [$requestId, $variantId, $quantity]
            );
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                throw $error;
            }
            $original = one('SELECT variant_id, quantity FROM inventory_restocks WHERE request_id=?', [$requestId]);
            if (!$original || (int) $original['variant_id'] !== $variantId || (int) $original['quantity'] !== $quantity) {
                throw new RuntimeException('This restock request has already been used. Open Add Stock to start a new request.');
            }
            $alreadyRecorded = true;
        }

        if (!$alreadyRecorded) {
            if ($quantity > INVENTORY_STOCK_LIMIT - $stock) {
                throw new RuntimeException('This restock would exceed the total stock limit of 100,000.');
            }
            // Checkout and cancellation update this same row. Its lock covers both the limit check and the addition.
            query('UPDATE variants SET stock=stock+? WHERE id=?', [$quantity, $variantId]);
            $stock += $quantity;
        }

        $connection->commit();
        return ['product_id' => (int) $variant['product_id'], 'stock' => $stock, 'already_recorded' => $alreadyRecorded];
    } catch (Throwable $error) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        if ($error instanceof PDOException && $error->getCode() === '42S02') {
            throw new RuntimeException('Restock setup required. Apply the inventory restocks migration to this database and try again.');
        }
        throw $error;
    }
}
