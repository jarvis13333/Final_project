<?php
/**
 * Shared report filter + data helpers (used by index.php and export.php)
 */

function reportTypes(): array
{
    return [
        'inventory'  => ['label' => 'Inventory Report', 'icon' => 'fa-boxes-stacked', 'desc' => 'Current stock levels by flower'],
        'movement'   => ['label' => 'Stock Movement Report', 'icon' => 'fa-exchange-alt', 'desc' => 'Stock in, out, adjustments & wastage'],
        'batch'      => ['label' => 'Batch Report', 'icon' => 'fa-layer-group', 'desc' => 'Batch details, costs and status'],
        'freshness'  => ['label' => 'Freshness Report', 'icon' => 'fa-leaf', 'desc' => 'Freshness status of active batches'],
        'expiry'     => ['label' => 'Expiry Report', 'icon' => 'fa-clock', 'desc' => 'Batches nearing or past expiry'],
        'wastage'    => ['label' => 'Wastage Report', 'icon' => 'fa-trash-alt', 'desc' => 'Recorded wastage and cost'],
        'supplier'   => ['label' => 'Supplier Report', 'icon' => 'fa-truck', 'desc' => 'Supplier performance summary'],
        'purchase'   => ['label' => 'Purchase Order Report', 'icon' => 'fa-file-invoice', 'desc' => 'Purchase orders and totals'],
    ];
}

function reportFiltersFromRequest(): array
{
    $dateFrom = trim($_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days')));
    $dateTo   = trim($_GET['date_to'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $dateFrom = date('Y-m-d', strtotime('-30 days'));
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $dateTo = date('Y-m-d');
    }
    if ($dateFrom > $dateTo) {
        [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
    }

    return [
        'date_from'   => $dateFrom,
        'date_to'     => $dateTo,
        'flower_id'   => (int) ($_GET['flower_id'] ?? 0),
        'category_id' => (int) ($_GET['category_id'] ?? 0),
        'supplier_id' => (int) ($_GET['supplier_id'] ?? 0),
        'status'      => trim($_GET['status'] ?? ''),
    ];
}

function reportQueryString(array $filters, string $type): string
{
    $params = array_filter([
        'type'        => $type,
        'date_from'   => $filters['date_from'] ?? null,
        'date_to'     => $filters['date_to'] ?? null,
        'flower_id'   => !empty($filters['flower_id']) ? $filters['flower_id'] : null,
        'category_id' => !empty($filters['category_id']) ? $filters['category_id'] : null,
        'supplier_id' => !empty($filters['supplier_id']) ? $filters['supplier_id'] : null,
        'status'      => ($filters['status'] ?? '') !== '' ? $filters['status'] : null,
    ], fn($v) => $v !== null && $v !== '');
    return http_build_query($params);
}

/**
 * @return array{headers: string[], rows: array<int, array<int, string|int|float>>}
 */
function fetchReportData(PDO $pdo, string $type, array $f): array
{
    $dateFrom = $f['date_from'];
    $dateTo = $f['date_to'];
    $flowerId = (int) $f['flower_id'];
    $categoryId = (int) $f['category_id'];
    $supplierId = (int) $f['supplier_id'];
    $status = $f['status'];

    switch ($type) {
        case 'inventory':
            $where = ["f.status = 'active'"];
            $params = [];
            if ($flowerId > 0) { $where[] = 'f.id = ?'; $params[] = $flowerId; }
            if ($categoryId > 0) { $where[] = 'f.category_id = ?'; $params[] = $categoryId; }
            if ($status === 'low') {
                $where[] = "(COALESCE((SELECT SUM(b2.quantity_remaining) FROM batches b2 WHERE b2.flower_id=f.id AND b2.quantity_remaining>0 AND b2.status IN ('active','expiring','critical')),0) < f.minimum_stock)";
            } elseif ($status === 'healthy') {
                $where[] = "(COALESCE((SELECT SUM(b2.quantity_remaining) FROM batches b2 WHERE b2.flower_id=f.id AND b2.quantity_remaining>0 AND b2.status IN ('active','expiring','critical')),0) >= f.minimum_stock)";
            } elseif ($status === 'critical') {
                $where[] = "(COALESCE((SELECT SUM(b2.quantity_remaining) FROM batches b2 WHERE b2.flower_id=f.id AND b2.quantity_remaining>0 AND b2.status IN ('active','expiring','critical')),0) <= 0)";
            }
            if ($supplierId > 0) {
                $where[] = "EXISTS (SELECT 1 FROM batches bx WHERE bx.flower_id=f.id AND bx.supplier_id=? AND bx.quantity_remaining>0)";
                $params[] = $supplierId;
            }
            $sql = "SELECT f.flower_name, c.category_name, f.minimum_stock, f.maximum_stock,
                           COALESCE((SELECT SUM(b.quantity_remaining) FROM batches b
                             WHERE b.flower_id=f.id AND b.quantity_remaining>0
                             AND b.status IN ('active','expiring','critical')),0) AS stock,
                           COALESCE((SELECT SUM(b.quantity_remaining * b.unit_cost) FROM batches b
                             WHERE b.flower_id=f.id AND b.quantity_remaining>0 AND b.status!='depleted'),0) AS value
                    FROM flowers f
                    JOIN categories c ON c.id = f.category_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY f.flower_name";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['Flower', 'Category', 'Stock', 'Min', 'Max', 'Value'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [$r['flower_name'], $r['category_name'], (int)$r['stock'], (int)$r['minimum_stock'], (int)$r['maximum_stock'], number_format((float)$r['value'], 2)];
            }
            return ['headers' => $headers, 'rows' => $rows];

        case 'movement':
            $where = ['DATE(t.created_at) BETWEEN ? AND ?'];
            $params = [$dateFrom, $dateTo];
            if ($flowerId > 0) { $where[] = 't.flower_id = ?'; $params[] = $flowerId; }
            if ($categoryId > 0) { $where[] = 'f.category_id = ?'; $params[] = $categoryId; }
            if ($supplierId > 0) { $where[] = 'b.supplier_id = ?'; $params[] = $supplierId; }
            if (in_array($status, ['STOCK_IN','STOCK_OUT','ADJUSTMENT','WASTAGE'], true)) {
                $where[] = 't.transaction_type = ?';
                $params[] = $status;
            }
            $sql = "SELECT t.created_at, f.flower_name, t.transaction_type, t.quantity, t.reference, t.notes, u.name AS user_name, b.batch_number
                    FROM inventory_transactions t
                    JOIN flowers f ON f.id = t.flower_id
                    LEFT JOIN batches b ON b.id = t.batch_id
                    LEFT JOIN users u ON u.id = t.created_by
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY t.created_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['Date', 'Flower', 'Type', 'Qty', 'Batch', 'Reference', 'By', 'Notes'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    $r['created_at'], $r['flower_name'], $r['transaction_type'], (int)$r['quantity'],
                    $r['batch_number'] ?? '', $r['reference'] ?? '', $r['user_name'] ?? '', $r['notes'] ?? '',
                ];
            }
            return ['headers' => $headers, 'rows' => $rows];

        case 'batch':
            $where = ['1=1'];
            $params = [];
            if ($flowerId > 0) { $where[] = 'b.flower_id = ?'; $params[] = $flowerId; }
            if ($categoryId > 0) { $where[] = 'f.category_id = ?'; $params[] = $categoryId; }
            if ($supplierId > 0) { $where[] = 'b.supplier_id = ?'; $params[] = $supplierId; }
            if (in_array($status, ['active','expiring','critical','expired','depleted'], true)) {
                $where[] = 'b.status = ?';
                $params[] = $status;
            }
            if ($dateFrom && $dateTo) {
                $where[] = 'b.received_date BETWEEN ? AND ?';
                $params[] = $dateFrom;
                $params[] = $dateTo;
            }
            $sql = "SELECT b.batch_number, f.flower_name, s.supplier_name, b.received_date, b.expiry_date,
                           b.quantity_received, b.quantity_remaining, b.unit_cost, b.status
                    FROM batches b
                    JOIN flowers f ON f.id = b.flower_id
                    JOIN suppliers s ON s.id = b.supplier_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY b.received_date DESC, b.id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['Batch', 'Flower', 'Supplier', 'Received', 'Expiry', 'Received Qty', 'Remaining', 'Unit Cost', 'Status'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    $r['batch_number'], $r['flower_name'], $r['supplier_name'], $r['received_date'], $r['expiry_date'],
                    (int)$r['quantity_received'], (int)$r['quantity_remaining'], number_format((float)$r['unit_cost'], 2), $r['status'],
                ];
            }
            return ['headers' => $headers, 'rows' => $rows];

        case 'freshness':
            $where = ['b.quantity_remaining > 0', "b.status != 'depleted'"];
            $params = [];
            if ($flowerId > 0) { $where[] = 'b.flower_id = ?'; $params[] = $flowerId; }
            if ($categoryId > 0) { $where[] = 'f.category_id = ?'; $params[] = $categoryId; }
            if ($supplierId > 0) { $where[] = 'b.supplier_id = ?'; $params[] = $supplierId; }
            $sql = "SELECT b.batch_number, f.flower_name, b.received_date, b.expiry_date, b.quantity_remaining, b.status
                    FROM batches b
                    JOIN flowers f ON f.id = b.flower_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY b.expiry_date ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['Batch', 'Flower', 'Received', 'Expiry', 'Remaining Days', 'Qty', 'Freshness', 'Status'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $fr = calculateFreshness($r['received_date'], $r['expiry_date']);
                if ($status !== '' && $fr['status'] !== $status && $r['status'] !== $status) {
                    continue;
                }
                $rows[] = [
                    $r['batch_number'], $r['flower_name'], $r['received_date'], $r['expiry_date'],
                    $fr['remaining_days'], (int)$r['quantity_remaining'], $fr['label'], $r['status'],
                ];
            }
            return ['headers' => $headers, 'rows' => $rows];

        case 'expiry':
            $where = ['b.quantity_remaining > 0'];
            $params = [];
            if ($flowerId > 0) { $where[] = 'b.flower_id = ?'; $params[] = $flowerId; }
            if ($categoryId > 0) { $where[] = 'f.category_id = ?'; $params[] = $categoryId; }
            if ($supplierId > 0) { $where[] = 'b.supplier_id = ?'; $params[] = $supplierId; }
            if ($status === 'expired') {
                $where[] = 'b.expiry_date < CURDATE()';
            } elseif ($status === 'expiring') {
                $where[] = 'b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)';
            } else {
                $where[] = 'b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)';
            }
            $sql = "SELECT b.batch_number, f.flower_name, s.supplier_name, b.expiry_date, b.quantity_remaining, b.unit_cost, b.status
                    FROM batches b
                    JOIN flowers f ON f.id = b.flower_id
                    JOIN suppliers s ON s.id = b.supplier_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY b.expiry_date ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['Batch', 'Flower', 'Supplier', 'Expiry', 'Days Left', 'Qty', 'Unit Cost', 'Status'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $days = (int) ((strtotime($r['expiry_date']) - strtotime(date('Y-m-d'))) / 86400);
                $rows[] = [
                    $r['batch_number'], $r['flower_name'], $r['supplier_name'], $r['expiry_date'],
                    $days, (int)$r['quantity_remaining'], number_format((float)$r['unit_cost'], 2), $r['status'],
                ];
            }
            return ['headers' => $headers, 'rows' => $rows];

        case 'wastage':
            $where = ['DATE(w.created_at) BETWEEN ? AND ?'];
            $params = [$dateFrom, $dateTo];
            if ($flowerId > 0) { $where[] = 'w.flower_id = ?'; $params[] = $flowerId; }
            if ($categoryId > 0) { $where[] = 'f.category_id = ?'; $params[] = $categoryId; }
            if ($supplierId > 0) { $where[] = 'b.supplier_id = ?'; $params[] = $supplierId; }
            if ($status !== '' && in_array($status, ['Expired','Wilted','Damaged','Over-stocked','Customer Return','Other'], true)) {
                $where[] = 'w.reason = ?';
                $params[] = $status;
            }
            $sql = "SELECT w.created_at, f.flower_name, b.batch_number, w.quantity, w.reason, w.unit_cost, w.total_cost, u.name AS user_name, w.notes
                    FROM wastage w
                    JOIN flowers f ON f.id = w.flower_id
                    JOIN batches b ON b.id = w.batch_id
                    LEFT JOIN users u ON u.id = w.recorded_by
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY w.created_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['Date', 'Flower', 'Batch', 'Qty', 'Reason', 'Unit Cost', 'Total Cost', 'By', 'Notes'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    $r['created_at'], $r['flower_name'], $r['batch_number'], (int)$r['quantity'], $r['reason'],
                    number_format((float)$r['unit_cost'], 2), number_format((float)$r['total_cost'], 2),
                    $r['user_name'] ?? '', $r['notes'] ?? '',
                ];
            }
            return ['headers' => $headers, 'rows' => $rows];

        case 'supplier':
            $where = ['1=1'];
            $params = [$dateFrom, $dateTo];
            if ($supplierId > 0) { $where[] = 's.id = ?'; $params[] = $supplierId; }
            if (in_array($status, ['active','inactive'], true)) {
                $where[] = 's.status = ?';
                $params[] = $status;
            }
            $sql = "SELECT s.supplier_name, s.contact_person, s.phone, s.lead_time_days, s.status,
                           COUNT(DISTINCT b.id) AS batch_count,
                           COALESCE(SUM(b.quantity_received),0) AS total_received,
                           COALESCE(SUM(CASE WHEN b.quantity_remaining>0 THEN b.quantity_remaining ELSE 0 END),0) AS remaining,
                           COALESCE(SUM(b.quantity_received * b.unit_cost),0) AS purchase_value
                    FROM suppliers s
                    LEFT JOIN batches b ON b.supplier_id = s.id
                      AND b.received_date BETWEEN ? AND ?
                    WHERE " . implode(' AND ', $where) . "
                    GROUP BY s.id, s.supplier_name, s.contact_person, s.phone, s.lead_time_days, s.status
                    ORDER BY s.supplier_name";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['Supplier', 'Contact', 'Phone', 'Lead Time', 'Status', 'Batches', 'Received', 'Remaining', 'Purchase Value'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    $r['supplier_name'], $r['contact_person'] ?? '', $r['phone'] ?? '', (int)$r['lead_time_days'], $r['status'],
                    (int)$r['batch_count'], (int)$r['total_received'], (int)$r['remaining'], number_format((float)$r['purchase_value'], 2),
                ];
            }
            return ['headers' => $headers, 'rows' => $rows];

        case 'purchase':
            $where = ['po.order_date BETWEEN ? AND ?'];
            $params = [$dateFrom, $dateTo];
            if ($supplierId > 0) { $where[] = 'po.supplier_id = ?'; $params[] = $supplierId; }
            if (in_array($status, ['Draft','Ordered','Partially Received','Received','Cancelled'], true)) {
                $where[] = 'po.status = ?';
                $params[] = $status;
            }
            $sql = "SELECT po.order_number, s.supplier_name, po.order_date, po.expected_date, po.status, po.total_cost, u.name AS created_by,
                           (SELECT COUNT(*) FROM purchase_order_items poi WHERE poi.purchase_order_id = po.id) AS item_count
                    FROM purchase_orders po
                    JOIN suppliers s ON s.id = po.supplier_id
                    LEFT JOIN users u ON u.id = po.created_by
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY po.order_date DESC, po.id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $headers = ['PO Number', 'Supplier', 'Order Date', 'Expected', 'Status', 'Items', 'Total Cost', 'Created By'];
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    $r['order_number'], $r['supplier_name'], $r['order_date'], $r['expected_date'] ?? '',
                    $r['status'], (int)$r['item_count'], number_format((float)$r['total_cost'], 2), $r['created_by'] ?? '',
                ];
            }
            return ['headers' => $headers, 'rows' => $rows];

        default:
            return ['headers' => [], 'rows' => []];
    }
}

function csvEscape($value): string
{
    $value = (string) $value;
    if (str_contains($value, '"') || str_contains($value, ',') || str_contains($value, "\n") || str_contains($value, "\r")) {
        return '"' . str_replace('"', '""', $value) . '"';
    }
    return $value;
}
