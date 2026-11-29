<?php
/**
 * Online storefront cart + customer order helpers (FEFO on confirm)
 */

/** Batches considered sellable online: Fresh + Expiring Soon */
function sellableBatchStatuses(): array
{
    return ['active', 'expiring'];
}

function sellableStatusSql(): string
{
    return "'active','expiring'";
}

function getSellableFlowerStock(int $flowerId): int
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(quantity_remaining), 0)
         FROM batches
         WHERE flower_id = ?
           AND quantity_remaining > 0
           AND status IN (" . sellableStatusSql() . ")"
    );
    $stmt->execute([$flowerId]);
    return (int) $stmt->fetchColumn();
}

/**
 * @return array{fresh:int,expiring:int,total:int,has_expiring:bool}
 */
function getSellableStockBreakdown(int $flowerId): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT status, COALESCE(SUM(quantity_remaining),0) AS qty
         FROM batches
         WHERE flower_id = ?
           AND quantity_remaining > 0
           AND status IN (" . sellableStatusSql() . ")
         GROUP BY status"
    );
    $stmt->execute([$flowerId]);
    $fresh = 0;
    $expiring = 0;
    foreach ($stmt->fetchAll() as $row) {
        if ($row['status'] === 'active') {
            $fresh = (int) $row['qty'];
        } elseif ($row['status'] === 'expiring') {
            $expiring = (int) $row['qty'];
        }
    }
    return [
        'fresh' => $fresh,
        'expiring' => $expiring,
        'total' => $fresh + $expiring,
        'has_expiring' => $expiring > 0,
    ];
}

function storefrontHighlightExpiring(): bool
{
    return getSetting('storefront_highlight_expiring', '1') === '1';
}

function generateCustomerOrderNumber(): string
{
    $pdo = getDB();
    $year = date('Y');
    $prefix = 'SO-' . $year . '-';
    $stmt = $pdo->prepare('SELECT order_number FROM customer_orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $seq = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $seq = (int) $m[1] + 1;
    }
    return sprintf('SO-%s-%04d', $year, $seq);
}

/* ───────────── Session cart ───────────── */

function cartGet(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $cart = $_SESSION['storefront_cart'] ?? [];
    return is_array($cart) ? $cart : [];
}

function cartSave(array $cart): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['storefront_cart'] = $cart;
}

function cartCount(): int
{
    $n = 0;
    foreach (cartGet() as $qty) {
        $n += (int) $qty;
    }
    return $n;
}

function cartAdd(int $flowerId, int $qty = 1): array
{
    if ($flowerId <= 0 || $qty <= 0) {
        return ['success' => false, 'message' => 'Invalid item.'];
    }
    $available = getSellableFlowerStock($flowerId);
    if ($available <= 0) {
        return ['success' => false, 'message' => 'This flower is currently unavailable.'];
    }
    $cart = cartGet();
    $newQty = ((int) ($cart[$flowerId] ?? 0)) + $qty;
    if ($newQty > $available) {
        return ['success' => false, 'message' => tf('Only {qty} stem(s) available.', ['qty' => $available])];
    }
    $cart[$flowerId] = $newQty;
    cartSave($cart);
    return ['success' => true, 'count' => cartCount()];
}

function cartUpdate(int $flowerId, int $qty): array
{
    $cart = cartGet();
    if ($qty <= 0) {
        unset($cart[$flowerId]);
        cartSave($cart);
        return ['success' => true, 'count' => cartCount()];
    }
    $available = getSellableFlowerStock($flowerId);
    if ($qty > $available) {
        return ['success' => false, 'message' => tf('Only {qty} stem(s) available.', ['qty' => $available])];
    }
    $cart[$flowerId] = $qty;
    cartSave($cart);
    return ['success' => true, 'count' => cartCount()];
}

function cartClear(): void
{
    cartSave([]);
}

/**
 * @return array{items: array<int,array>, total: float, errors: string[]}
 */
function cartDetailedItems(): array
{
    $pdo = getDB();
    $cart = cartGet();
    $items = [];
    $total = 0.0;
    $errors = [];
    if (empty($cart)) {
        return compact('items', 'total', 'errors');
    }
    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT f.*, c.category_name, c.category_name_ms, c.category_name_zh
         FROM flowers f
         JOIN categories c ON c.id = f.category_id
         WHERE f.id IN ({$placeholders}) AND f.status = 'active'"
    );
    $stmt->execute($ids);
    $flowers = [];
    foreach ($stmt->fetchAll() as $row) {
        $flowers[(int) $row['id']] = $row;
    }
    foreach ($cart as $fid => $qty) {
        $fid = (int) $fid;
        $qty = (int) $qty;
        if (!isset($flowers[$fid])) {
            $errors[] = 'An item in your cart is no longer available.';
            continue;
        }
        $flower = $flowers[$fid];
        $breakdown = getSellableStockBreakdown($fid);
        $available = $breakdown['total'];
        if ($available <= 0) {
            $errors[] = tf('{name} is out of sellable stock.', ['name' => localizedRowValue($flower, 'flower_name')]);
            continue;
        }
        if ($qty > $available) {
            $qty = $available;
            $errors[] = tf('{name} quantity adjusted to {qty}.', [
                'name' => localizedRowValue($flower, 'flower_name'),
                'qty' => $available,
            ]);
        }
        $unit = (float) $flower['selling_price'];
        $sub = round($unit * $qty, 2);
        $total += $sub;
        $items[] = [
            'flower' => $flower,
            'flower_id' => $fid,
            'quantity' => $qty,
            'unit_price' => $unit,
            'subtotal' => $sub,
            'available' => $available,
            'breakdown' => $breakdown,
        ];
    }
    return ['items' => $items, 'total' => round($total, 2), 'errors' => $errors];
}

/**
 * FEFO allocate inside an open transaction. Deducts from earliest-expiring valid batches.
 * Valid for warehouse out: active / expiring / critical (same as stockOut).
 *
 * @return array<int, array{batch_id:int,batch_number:string,qty:int,tx_id:int}>
 */
function fefoDeductInTransaction(
    PDO $pdo,
    int $flowerId,
    int $quantity,
    string $reference,
    string $notes,
    ?int $userId,
    ?array $allowedStatuses = null
): array {
    if ($quantity <= 0) {
        throw new Exception('Quantity must be positive.');
    }
    $statuses = $allowedStatuses ?: ['active', 'expiring', 'critical'];
    $inList = implode(',', array_map(static fn($s) => $pdo->quote($s), $statuses));

    $stmt = $pdo->prepare(
        "SELECT * FROM batches
         WHERE flower_id = ? AND quantity_remaining > 0
           AND status IN ({$inList})
         ORDER BY expiry_date ASC, id ASC
         FOR UPDATE"
    );
    $stmt->execute([$flowerId]);
    $batches = $stmt->fetchAll();

    $remaining = $quantity;
    $used = [];

    foreach ($batches as $batch) {
        if ($remaining <= 0) {
            break;
        }
        $take = min($remaining, (int) $batch['quantity_remaining']);
        $newQty = (int) $batch['quantity_remaining'] - $take;
        $newStatus = $batch['status'];
        if ($newQty <= 0) {
            $newStatus = 'depleted';
            $newQty = 0;
        }

        $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$newQty, $newStatus, $batch['id']]);

        $tx = $pdo->prepare(
            'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $tx->execute([
            $flowerId,
            $batch['id'],
            'STOCK_OUT',
            $take,
            $reference,
            $notes,
            $userId,
        ]);
        $txId = (int) $pdo->lastInsertId();

        $used[] = [
            'batch_id' => (int) $batch['id'],
            'batch_number' => (string) $batch['batch_number'],
            'qty' => $take,
            'tx_id' => $txId,
        ];
        $remaining -= $take;
    }

    if ($remaining > 0) {
        throw new Exception('Could not fulfill quantity from available batches (FEFO).');
    }

    return $used;
}

function placeCustomerOrder(array $payload): array
{
    $pdo = getDB();
    $detail = cartDetailedItems();
    if (empty($detail['items'])) {
        return ['success' => false, 'message' => 'Your cart is empty.'];
    }
    if (!empty($detail['errors'])) {
        return ['success' => false, 'message' => implode(' ', $detail['errors'])];
    }

    $customerName = trim((string) ($payload['customer_name'] ?? ''));
    $customerPhone = trim((string) ($payload['customer_phone'] ?? ''));
    $customerEmail = trim((string) ($payload['customer_email'] ?? ''));
    $recipientName = trim((string) ($payload['recipient_name'] ?? ''));
    $recipientPhone = trim((string) ($payload['recipient_phone'] ?? ''));
    $recipientAddress = trim((string) ($payload['recipient_address'] ?? ''));
    $giftMessage = trim((string) ($payload['gift_message'] ?? ''));

    if ($customerName === '' || $customerPhone === '') {
        return ['success' => false, 'message' => 'Customer name and phone are required.'];
    }
    if ($recipientName === '' || $recipientAddress === '') {
        return ['success' => false, 'message' => 'Recipient name and address are required.'];
    }
    if ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email address.'];
    }

    try {
        $pdo->beginTransaction();
        // Re-check sellable stock under row locks
        foreach ($detail['items'] as $item) {
            $fid = (int) $item['flower_id'];
            $qty = (int) $item['quantity'];
            $lock = $pdo->prepare(
                "SELECT id FROM batches
                 WHERE flower_id = ? AND quantity_remaining > 0 AND status IN (" . sellableStatusSql() . ")
                 FOR UPDATE"
            );
            $lock->execute([$fid]);
            $lock->fetchAll();
            $cnt = $pdo->prepare(
                "SELECT COALESCE(SUM(quantity_remaining),0)
                 FROM batches
                 WHERE flower_id = ? AND quantity_remaining > 0 AND status IN (" . sellableStatusSql() . ")"
            );
            $cnt->execute([$fid]);
            $avail = (int) $cnt->fetchColumn();
            if ($qty > $avail) {
                throw new Exception(tf('Insufficient stock for {name}. Available: {qty}', [
                    'name' => localizedRowValue($item['flower'], 'flower_name'),
                    'qty' => $avail,
                ]));
            }
        }

        $orderNumber = generateCustomerOrderNumber();
        $ins = $pdo->prepare(
            'INSERT INTO customer_orders (
                order_number, customer_name, customer_phone, customer_email,
                recipient_name, recipient_phone, recipient_address, gift_message,
                status, delivery_status, total_amount, stock_allocated, created_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())'
        );
        $ins->execute([
            $orderNumber,
            $customerName,
            $customerPhone,
            $customerEmail !== '' ? $customerEmail : null,
            $recipientName,
            $recipientPhone !== '' ? $recipientPhone : null,
            $recipientAddress,
            $giftMessage !== '' ? $giftMessage : null,
            'pending',
            'unscheduled',
            $detail['total'],
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $itemIns = $pdo->prepare(
            'INSERT INTO customer_order_items (order_id, flower_id, quantity, unit_price, subtotal, batch_id)
             VALUES (?, ?, ?, ?, ?, NULL)'
        );
        foreach ($detail['items'] as $item) {
            $itemIns->execute([
                $orderId,
                (int) $item['flower_id'],
                (int) $item['quantity'],
                (float) $item['unit_price'],
                (float) $item['subtotal'],
            ]);
        }

        $pdo->commit();
        cartClear();
        return [
            'success' => true,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('placeCustomerOrder: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function confirmCustomerOrder(int $orderId, int $userId): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM customer_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new Exception('Order not found.');
        }
        if ($order['status'] === 'cancelled') {
            throw new Exception('Cancelled orders cannot be confirmed.');
        }
        if ((int) $order['stock_allocated'] === 1 || in_array($order['status'], ['confirmed', 'preparing', 'out_for_delivery', 'delivered'], true)) {
            throw new Exception('Order stock was already allocated.');
        }
        if ($order['status'] !== 'pending') {
            throw new Exception('Only pending orders can be confirmed.');
        }

        $items = $pdo->prepare('SELECT * FROM customer_order_items WHERE order_id = ? FOR UPDATE');
        $items->execute([$orderId]);
        $orderItems = $items->fetchAll();
        if (empty($orderItems)) {
            throw new Exception('Order has no line items.');
        }

        $allocIns = $pdo->prepare(
            'INSERT INTO customer_order_allocations (order_item_id, batch_id, quantity, inventory_transaction_id)
             VALUES (?, ?, ?, ?)'
        );
        $itemBatchUpd = $pdo->prepare('UPDATE customer_order_items SET batch_id = ? WHERE id = ?');

        foreach ($orderItems as $item) {
            $used = fefoDeductInTransaction(
                $pdo,
                (int) $item['flower_id'],
                (int) $item['quantity'],
                $order['order_number'],
                'Online order ' . $order['order_number'],
                $userId,
                ['active', 'expiring', 'critical']
            );
            $primaryBatchId = $used[0]['batch_id'] ?? null;
            if ($primaryBatchId) {
                $itemBatchUpd->execute([$primaryBatchId, $item['id']]);
            }
            foreach ($used as $u) {
                $allocIns->execute([(int) $item['id'], $u['batch_id'], $u['qty'], $u['tx_id']]);
            }
        }

        $pdo->prepare(
            "UPDATE customer_orders
             SET status = 'confirmed', stock_allocated = 1, confirmed_at = NOW(), confirmed_by = ?,
                 delivery_status = 'unscheduled', updated_at = NOW()
             WHERE id = ?"
        )->execute([$userId, $orderId]);

        $pdo->commit();
        return ['success' => true, 'order_number' => $order['order_number']];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('confirmCustomerOrder: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function cancelCustomerOrder(int $orderId, ?int $userId, string $reason = ''): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM customer_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new Exception('Order not found.');
        }
        if ($order['status'] === 'cancelled') {
            throw new Exception('Order is already cancelled.');
        }
        if (in_array($order['status'], ['out_for_delivery', 'delivered'], true)) {
            throw new Exception('Orders already out for delivery or delivered cannot be cancelled here.');
        }

        if ((int) $order['stock_allocated'] === 1) {
            $allocStmt = $pdo->prepare(
                "SELECT a.*, i.flower_id
                 FROM customer_order_allocations a
                 JOIN customer_order_items i ON i.id = a.order_item_id
                 WHERE i.order_id = ?
                 FOR UPDATE"
            );
            $allocStmt->execute([$orderId]);
            $allocations = $allocStmt->fetchAll();

            foreach ($allocations as $a) {
                $batchStmt = $pdo->prepare('SELECT * FROM batches WHERE id = ? FOR UPDATE');
                $batchStmt->execute([(int) $a['batch_id']]);
                $batch = $batchStmt->fetch();
                if (!$batch) {
                    continue;
                }
                $restore = (int) $a['quantity'];
                $newQty = (int) $batch['quantity_remaining'] + $restore;

                // Recalculate status for fresh products; keep active for artificial far-expiry
                $productType = $pdo->prepare('SELECT product_type FROM flowers WHERE id = ?');
                $productType->execute([(int) $a['flower_id']]);
                $ptype = $productType->fetchColumn() ?: 'fresh';
                if (isArtificialProduct($ptype)) {
                    $newStatus = 'active';
                } else {
                    $fr = calculateFreshness($batch['received_date'], $batch['expiry_date'], null, $ptype);
                    $newStatus = match ($fr['status']) {
                        'expired' => 'expired',
                        'critical' => 'critical',
                        'expiring' => 'expiring',
                        default => 'active',
                    };
                }

                $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$newQty, $newStatus, $batch['id']]);

                $pdo->prepare(
                    'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
                )->execute([
                    (int) $a['flower_id'],
                    (int) $a['batch_id'],
                    'ADJUSTMENT',
                    $restore,
                    'CANCEL-' . $order['order_number'],
                    'Restore stock from cancelled order' . ($reason !== '' ? ': ' . $reason : ''),
                    $userId,
                ]);
            }
        }

        $pdo->prepare(
            "UPDATE customer_orders
             SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = ?, cancel_reason = ?,
                 stock_allocated = 0, updated_at = NOW()
             WHERE id = ?"
        )->execute([$userId, $reason !== '' ? $reason : null, $orderId]);

        $pdo->commit();
        return ['success' => true, 'order_number' => $order['order_number']];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('cancelCustomerOrder: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function findCustomerOrderForTracking(string $orderNumber, string $phone): ?array
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT * FROM customer_orders WHERE order_number = ? AND customer_phone = ? LIMIT 1'
    );
    $stmt->execute([trim($orderNumber), trim($phone)]);
    $order = $stmt->fetch();
    return $order ?: null;
}

function getCustomerOrderItems(int $orderId): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT i.*, f.flower_name, f.flower_name_ms, f.flower_name_zh, f.image,
                b.batch_number
         FROM customer_order_items i
         JOIN flowers f ON f.id = i.flower_id
         LEFT JOIN batches b ON b.id = i.batch_id
         WHERE i.order_id = ?
         ORDER BY i.id ASC"
    );
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

function getCustomerOrderAllocations(int $orderId): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT a.*, b.batch_number, b.expiry_date, i.flower_id, f.flower_name
         FROM customer_order_allocations a
         JOIN customer_order_items i ON i.id = a.order_item_id
         JOIN batches b ON b.id = a.batch_id
         JOIN flowers f ON f.id = i.flower_id
         WHERE i.order_id = ?
         ORDER BY a.id ASC"
    );
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

function onlineOrderRevenue(string $dateFrom, string $dateTo): float
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total_amount),0)
         FROM customer_orders
         WHERE status IN ('confirmed','preparing','out_for_delivery','delivered')
           AND DATE(COALESCE(confirmed_at, created_at)) BETWEEN ? AND ?"
    );
    $stmt->execute([$dateFrom, $dateTo]);
    return (float) $stmt->fetchColumn();
}
