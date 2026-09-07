<?php
/**
 * Shared helper functions — business logic centralized here
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount, string $currency = 'RM'): string
{
    return $currency . number_format((float) $amount, 2);
}

function formatDate(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

function formatNumber($n): string
{
    return number_format((float) $n);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/* ───────────── Settings ───────────── */

function getSetting(string $key, $default = null)
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? $row['setting_value'] : $default;
        return $cache[$key];
    } catch (Exception $e) {
        return $default;
    }
}

function setSetting(string $key, string $value): void
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

/* ───────────── Freshness ───────────── */

function getFreshnessThresholds(): array
{
    return [
        'fresh'    => (int) getSetting('freshness_fresh_days', 3),
        'expiring' => (int) getSetting('freshness_expiring_days', 2),
        'critical' => (int) getSetting('freshness_critical_days', 1),
    ];
}

/**
 * Calculate freshness for a batch
 */
function calculateFreshness(string $receivedDate, string $expiryDate, ?string $today = null): array
{
    $today = $today ?? date('Y-m-d');
    $received = new DateTime($receivedDate);
    $expiry   = new DateTime($expiryDate);
    $now      = new DateTime($today);

    $totalDays = max(1, (int) $received->diff($expiry)->days);
    $remaining = (int) $now->diff($expiry)->format('%r%a');

    $percentage = ($remaining / $totalDays) * 100;
    $percentage = max(0, min(100, round($percentage, 1)));

    $thresholds = getFreshnessThresholds();

    if ($remaining < 0) {
        $status = 'expired';
        $label  = 'Expired';
        $color  = 'danger';
    } elseif ($remaining <= $thresholds['critical']) {
        $status = 'critical';
        $label  = 'Critical';
        $color  = 'danger';
    } elseif ($remaining <= $thresholds['expiring']) {
        $status = 'expiring';
        $label  = 'Expiring Soon';
        $color  = 'warning';
    } else {
        $status = 'fresh';
        $label  = 'Fresh';
        $color  = 'success';
    }

    return [
        'remaining_days' => $remaining,
        'total_days'     => $totalDays,
        'percentage'     => $percentage,
        'status'         => $status,
        'label'          => $label,
        'color'          => $color,
    ];
}

function freshnessBadge(array $freshness): string
{
    $icons = [
        'fresh'    => 'fa-leaf',
        'expiring' => 'fa-clock',
        'critical' => 'fa-exclamation-triangle',
        'expired'  => 'fa-times-circle',
    ];
    $icon = $icons[$freshness['status']] ?? 'fa-circle';
    return '<span class="badge badge-' . e($freshness['color']) . '"><i class="fas ' . $icon . ' me-1"></i>' . e($freshness['label']) . '</span>';
}

function stockStatusBadge(int $available, int $minimum): string
{
    if ($available <= 0) {
        return '<span class="badge badge-danger"><i class="fas fa-circle me-1" style="font-size:6px"></i>Critical</span>';
    }
    if ($available < $minimum) {
        return '<span class="badge badge-warning"><i class="fas fa-circle me-1" style="font-size:6px"></i>Low</span>';
    }
    return '<span class="badge badge-success"><i class="fas fa-circle me-1" style="font-size:6px"></i>Healthy</span>';
}

/* ───────────── Inventory helpers ───────────── */

function getFlowerStock(int $flowerId): int
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(quantity_remaining), 0) AS stock
         FROM batches
         WHERE flower_id = ? AND status IN ('active','expiring','critical') AND quantity_remaining > 0"
    );
    $stmt->execute([$flowerId]);
    return (int) $stmt->fetchColumn();
}

function getInventoryValue(): float
{
    $pdo = getDB();
    $stmt = $pdo->query(
        "SELECT COALESCE(SUM(quantity_remaining * unit_cost), 0)
         FROM batches
         WHERE quantity_remaining > 0 AND status != 'depleted'"
    );
    return (float) $stmt->fetchColumn();
}

/**
 * Generate next batch number e.g. R-2026-001
 */
function generateBatchNumber(string $flowerName): string
{
    $pdo = getDB();
    $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $flowerName), 0, 1));
    if ($prefix === '') {
        $prefix = 'B';
    }
    $year = date('Y');
    $like = $prefix . '-' . $year . '-%';
    $stmt = $pdo->prepare('SELECT batch_number FROM batches WHERE batch_number LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$like]);
    $last = $stmt->fetchColumn();
    $seq = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $seq = (int) $m[1] + 1;
    }
    return sprintf('%s-%s-%03d', $prefix, $year, $seq);
}

/**
 * Generate PO number
 */
function generateOrderNumber(): string
{
    $pdo = getDB();
    $year = date('Y');
    $prefix = 'PO-' . $year . '-';
    $stmt = $pdo->prepare('SELECT order_number FROM purchase_orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $seq = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $seq = (int) $m[1] + 1;
    }
    return sprintf('PO-%s-%04d', $year, $seq);
}

/**
 * Stock In — creates batch + transaction
 */
function stockIn(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId      = (int) $data['flower_id'];
        $supplierId    = (int) $data['supplier_id'];
        $quantity      = (int) $data['quantity'];
        $unitCost      = (float) $data['unit_cost'];
        $receivedDate  = $data['received_date'];
        $expiryDate    = $data['expiry_date'];
        $batchNumber   = $data['batch_number'] ?: generateBatchNumber($data['flower_name'] ?? 'B');
        $notes         = $data['notes'] ?? '';
        $userId        = (int) $data['user_id'];

        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive.');
        }

        $freshness = calculateFreshness($receivedDate, $expiryDate);
        $batchStatus = $freshness['status'] === 'fresh' ? 'active' : $freshness['status'];
        if ($batchStatus === 'expired') {
            $batchStatus = 'expired';
        } elseif ($batchStatus === 'expiring') {
            $batchStatus = 'expiring';
        } elseif ($batchStatus === 'critical') {
            $batchStatus = 'critical';
        } else {
            $batchStatus = 'active';
        }

        $stmt = $pdo->prepare(
            'INSERT INTO batches (flower_id, supplier_id, batch_number, received_date, expiry_date,
             quantity_received, quantity_remaining, unit_cost, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $flowerId, $supplierId, $batchNumber, $receivedDate, $expiryDate,
            $quantity, $quantity, $unitCost, $batchStatus
        ]);
        $batchId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $flowerId, $batchId, 'STOCK_IN', $quantity, $batchNumber, $notes, $userId
        ]);

        $pdo->commit();
        return ['success' => true, 'batch_id' => $batchId, 'batch_number' => $batchNumber];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('StockIn Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Stock Out with FEFO — First Expired, First Out
 */
function stockOut(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId  = (int) $data['flower_id'];
        $quantity  = (int) $data['quantity'];
        $notes     = $data['notes'] ?? '';
        $userId    = (int) $data['user_id'];
        $overrideBatchId = isset($data['batch_id']) ? (int) $data['batch_id'] : null;
        $allowOverride   = !empty($data['override_fefo']) && canAccess('override_fefo');

        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive.');
        }

        $available = getFlowerStock($flowerId);
        if ($quantity > $available) {
            throw new Exception("Insufficient stock. Available: {$available}");
        }

        // FEFO: earliest expiry first
        if ($overrideBatchId && $allowOverride) {
            $stmt = $pdo->prepare(
                "SELECT * FROM batches WHERE id = ? AND flower_id = ? AND quantity_remaining > 0
                 AND status IN ('active','expiring','critical') FOR UPDATE"
            );
            $stmt->execute([$overrideBatchId, $flowerId]);
            $batches = $stmt->fetchAll();
        } else {
            $stmt = $pdo->prepare(
                "SELECT * FROM batches
                 WHERE flower_id = ? AND quantity_remaining > 0
                 AND status IN ('active','expiring','critical')
                 ORDER BY expiry_date ASC, id ASC
                 FOR UPDATE"
            );
            $stmt->execute([$flowerId]);
            $batches = $stmt->fetchAll();
        }

        $remaining = $quantity;
        $usedBatches = [];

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

            $upd = $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?');
            $upd->execute([$newQty, $newStatus, $batch['id']]);

            $tx = $pdo->prepare(
                'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $tx->execute([
                $flowerId, $batch['id'], 'STOCK_OUT', $take,
                'OUT-' . $batch['batch_number'], $notes, $userId
            ]);

            $usedBatches[] = ['batch' => $batch['batch_number'], 'qty' => $take];
            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new Exception('Could not fulfill stock-out from available batches.');
        }

        $pdo->commit();
        return ['success' => true, 'batches' => $usedBatches];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('StockOut Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Record wastage — reduces batch stock + creates transaction
 */
function recordWastage(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId = (int) $data['flower_id'];
        $batchId  = (int) $data['batch_id'];
        $quantity = (int) $data['quantity'];
        $reason   = $data['reason'];
        $notes    = $data['notes'] ?? '';
        $userId   = (int) $data['user_id'];

        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive.');
        }

        $stmt = $pdo->prepare('SELECT * FROM batches WHERE id = ? AND flower_id = ? FOR UPDATE');
        $stmt->execute([$batchId, $flowerId]);
        $batch = $stmt->fetch();

        if (!$batch) {
            throw new Exception('Batch not found.');
        }
        if ($quantity > (int) $batch['quantity_remaining']) {
            throw new Exception('Wastage quantity exceeds remaining stock (' . $batch['quantity_remaining'] . ').');
        }

        $unitCost  = (float) $batch['unit_cost'];
        $totalCost = $unitCost * $quantity;
        $newQty    = (int) $batch['quantity_remaining'] - $quantity;
        $newStatus = $newQty <= 0 ? 'depleted' : $batch['status'];

        $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?')
            ->execute([max(0, $newQty), $newStatus, $batchId]);

        $pdo->prepare(
            'INSERT INTO wastage (flower_id, batch_id, quantity, reason, unit_cost, total_cost, notes, recorded_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([$flowerId, $batchId, $quantity, $reason, $unitCost, $totalCost, $notes, $userId]);

        $pdo->prepare(
            'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([
            $flowerId, $batchId, 'WASTAGE', $quantity,
            'WASTE-' . $batch['batch_number'], $reason . ($notes ? ': ' . $notes : ''), $userId
        ]);

        $pdo->commit();
        return ['success' => true, 'total_cost' => $totalCost];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Wastage Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Stock adjustment
 */
function adjustStock(array $data): array
{
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $flowerId = (int) $data['flower_id'];
        $batchId  = (int) $data['batch_id'];
        $newQty   = (int) $data['new_quantity'];
        $notes    = $data['notes'] ?? 'Stock adjustment';
        $userId   = (int) $data['user_id'];

        if ($newQty < 0) {
            throw new Exception('Quantity cannot be negative.');
        }

        $stmt = $pdo->prepare('SELECT * FROM batches WHERE id = ? AND flower_id = ? FOR UPDATE');
        $stmt->execute([$batchId, $flowerId]);
        $batch = $stmt->fetch();
        if (!$batch) {
            throw new Exception('Batch not found.');
        }

        $diff = $newQty - (int) $batch['quantity_remaining'];
        $newStatus = $newQty <= 0 ? 'depleted' : $batch['status'];
        if ($newQty > 0 && $newStatus === 'depleted') {
            $freshness = calculateFreshness($batch['received_date'], $batch['expiry_date']);
            $newStatus = $freshness['status'] === 'fresh' ? 'active' : $freshness['status'];
        }

        $pdo->prepare('UPDATE batches SET quantity_remaining = ?, status = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$newQty, $newStatus, $batchId]);

        $pdo->prepare(
            'INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([
            $flowerId, $batchId, 'ADJUSTMENT', abs($diff),
            'ADJ-' . $batch['batch_number'],
            $notes . ' (from ' . $batch['quantity_remaining'] . ' to ' . $newQty . ')',
            $userId
        ]);

        $pdo->commit();
        return ['success' => true];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Adjust Error: ' . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/* ───────────── Smart Reorder ───────────── */

function getAverageDailyUsage(int $flowerId, int $days = 30): float
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(quantity), 0) AS total
         FROM inventory_transactions
         WHERE flower_id = ?
           AND transaction_type IN ('STOCK_OUT', 'WASTAGE')
           AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)"
    );
    $stmt->execute([$flowerId, $days]);
    $total = (float) $stmt->fetchColumn();
    return round($total / max(1, $days), 2);
}

function getPrimarySupplier(int $flowerId): ?array
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT s.*, COUNT(b.id) AS supply_count
         FROM batches b
         JOIN suppliers s ON s.id = b.supplier_id
         WHERE b.flower_id = ?
         GROUP BY s.id
         ORDER BY supply_count DESC
         LIMIT 1"
    );
    $stmt->execute([$flowerId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function calculateReorder(array $flower, ?array $supplier = null): array
{
    $currentStock = getFlowerStock((int) $flower['id']);
    $minStock     = (int) $flower['minimum_stock'];
    $maxStock     = (int) $flower['maximum_stock'];
    $avgDaily     = getAverageDailyUsage((int) $flower['id']);
    $leadTime     = $supplier ? (int) $supplier['lead_time_days'] : 3;
    $safetyStock  = max(ceil($avgDaily * 1), (int) ceil($minStock * 0.2));

    $reorderPoint = ($avgDaily * $leadTime) + $safetyStock;
    $projected    = max(0, $currentStock - ($avgDaily * $leadTime));
    $recommended  = max(0, (int) ceil($maxStock - $projected));

    if ($currentStock <= 0 || $currentStock < $minStock || $currentStock <= $reorderPoint) {
        $status = 'required';
        $label  = 'Reorder Required';
    } elseif ($currentStock <= $reorderPoint * 1.2) {
        $status = 'soon';
        $label  = 'Reorder Soon';
    } else {
        $status = 'ok';
        $label  = 'Stock OK';
        $recommended = 0;
    }

    return [
        'current_stock'       => $currentStock,
        'minimum_stock'       => $minStock,
        'maximum_stock'       => $maxStock,
        'avg_daily_usage'     => $avgDaily,
        'lead_time_days'      => $leadTime,
        'safety_stock'        => $safetyStock,
        'reorder_point'       => round($reorderPoint, 1),
        'recommended_qty'     => $recommended,
        'status'              => $status,
        'label'               => $label,
        'supplier'            => $supplier,
    ];
}

/* ───────────── Notifications ───────────── */

function getNotifications(): array
{
    $pdo = getDB();
    $items = [];
    $thresholds = getFreshnessThresholds();

    // Expiring soon
    $stmt = $pdo->query(
        "SELECT b.*, f.flower_name
         FROM batches b
         JOIN flowers f ON f.id = b.flower_id
         WHERE b.quantity_remaining > 0
           AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL {$thresholds['expiring']} DAY)
         ORDER BY b.expiry_date ASC
         LIMIT 10"
    );
    foreach ($stmt->fetchAll() as $row) {
        $days = (int) ((strtotime($row['expiry_date']) - strtotime(date('Y-m-d'))) / 86400);
        $items[] = [
            'type'  => 'expiring',
            'icon'  => 'fa-clock',
            'color' => 'warning',
            'title' => $row['flower_name'] . ' Batch ' . $row['batch_number'],
            'text'  => "Expires in {$days} day(s) — {$row['quantity_remaining']} stems",
            'url'   => roleBase() . '/batches/view.php?id=' . $row['id'],
        ];
    }

    // Expired
    $stmt = $pdo->query(
        "SELECT b.*, f.flower_name
         FROM batches b
         JOIN flowers f ON f.id = b.flower_id
         WHERE b.quantity_remaining > 0 AND b.expiry_date < CURDATE()
         ORDER BY b.expiry_date ASC
         LIMIT 10"
    );
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'type'  => 'expired',
            'icon'  => 'fa-times-circle',
            'color' => 'danger',
            'title' => $row['flower_name'] . ' Batch ' . $row['batch_number'],
            'text'  => "Expired — {$row['quantity_remaining']} stems remaining",
            'url'   => roleBase() . '/batches/view.php?id=' . $row['id'],
        ];
    }

    // Low stock
    $stmt = $pdo->query(
        "SELECT f.*,
                COALESCE((SELECT SUM(quantity_remaining) FROM batches b
                          WHERE b.flower_id = f.id AND b.quantity_remaining > 0
                          AND b.status IN ('active','expiring','critical')), 0) AS stock
         FROM flowers f
         WHERE f.status = 'active'
         HAVING stock < minimum_stock
         ORDER BY stock ASC
         LIMIT 10"
    );
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'type'  => 'low_stock',
            'icon'  => 'fa-box-open',
            'color' => 'warning',
            'title' => $row['flower_name'] . ' — Low Stock',
            'text'  => "Only {$row['stock']} stems (min: {$row['minimum_stock']})",
            'url'   => roleBase() . '/inventory/index.php?flower_id=' . $row['id'],
        ];
    }

    // Reorder required (admin)
    if (isAdmin()) {
        $stmt = $pdo->query("SELECT * FROM flowers WHERE status = 'active'");
        foreach ($stmt->fetchAll() as $flower) {
            $supplier = getPrimarySupplier((int) $flower['id']);
            $reorder  = calculateReorder($flower, $supplier);
            if ($reorder['status'] === 'required') {
                $items[] = [
                    'type'  => 'reorder',
                    'icon'  => 'fa-shopping-cart',
                    'color' => 'info',
                    'title' => $flower['flower_name'] . ' — Reorder Required',
                    'text'  => "Recommended: {$reorder['recommended_qty']} stems",
                    'url'   => APP_URL . '/admin/reorder/index.php',
                ];
            }
        }
    }

    return $items;
}

function getNotificationSummary(): array
{
    $all = getNotifications();
    $summary = [
        'total'    => count($all),
        'expiring' => 0,
        'expired'  => 0,
        'low_stock'=> 0,
        'reorder'  => 0,
        'items'    => array_slice($all, 0, 8),
    ];
    foreach ($all as $n) {
        if (isset($summary[$n['type']])) {
            $summary[$n['type']]++;
        }
    }
    return $summary;
}

/* ───────────── Image upload ───────────── */

function uploadFlowerImage(array $file): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed.'];
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed, true)) {
        return ['success' => false, 'message' => 'Invalid image type. Allowed: JPG, PNG, WEBP, GIF.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Image must be under 2MB.'];
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        default      => 'jpg',
    };

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    $filename = 'flower_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
        return ['success' => false, 'message' => 'Failed to save image.'];
    }
    return ['success' => true, 'filename' => $filename];
}

function flowerImageUrl(?string $image): string
{
    if ($image && file_exists(UPLOAD_PATH . $image)) {
        return UPLOAD_URL . $image;
    }
    return APP_URL . '/public/assets/images/flower-placeholder.svg';
}

/* ───────────── Pagination ───────────── */

function paginate(int $total, int $page, int $perPage = 15): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $page,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $perPage,
    ];
}

function renderPagination(array $p, string $baseUrl): string
{
    if ($p['total_pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination-nav"><ul class="pagination">';
    $sep = str_contains($baseUrl, '?') ? '&' : '?';

    $prev = $p['current'] - 1;
    $html .= '<li class="page-item' . ($p['current'] <= 1 ? ' disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . e($baseUrl . $sep . 'page=' . $prev) . '">&laquo;</a></li>';

    for ($i = 1; $i <= $p['total_pages']; $i++) {
        if ($i === 1 || $i === $p['total_pages'] || abs($i - $p['current']) <= 2) {
            $active = $i === $p['current'] ? ' active' : '';
            $html .= '<li class="page-item' . $active . '"><a class="page-link" href="'
                . e($baseUrl . $sep . 'page=' . $i) . '">' . $i . '</a></li>';
        } elseif (abs($i - $p['current']) === 3) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }

    $next = $p['current'] + 1;
    $html .= '<li class="page-item' . ($p['current'] >= $p['total_pages'] ? ' disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . e($baseUrl . $sep . 'page=' . $next) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function emptyState(string $title, string $message, ?string $actionUrl = null, ?string $actionLabel = null): string
{
    $html = '<div class="empty-state">';
    $html .= '<div class="empty-icon"><i class="fas fa-seedling"></i></div>';
    $html .= '<h3>' . e($title) . '</h3>';
    $html .= '<p>' . e($message) . '</p>';
    if ($actionUrl && $actionLabel) {
        $html .= '<a href="' . e($actionUrl) . '" class="btn btn-primary">' . e($actionLabel) . '</a>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Update batch freshness statuses (run on dashboard load)
 */
function refreshBatchStatuses(): void
{
    $pdo = getDB();
    $stmt = $pdo->query(
        "SELECT id, received_date, expiry_date, quantity_remaining, status
         FROM batches WHERE quantity_remaining > 0 AND status != 'depleted'"
    );
    $upd = $pdo->prepare('UPDATE batches SET status = ?, updated_at = NOW() WHERE id = ?');
    foreach ($stmt->fetchAll() as $batch) {
        $f = calculateFreshness($batch['received_date'], $batch['expiry_date']);
        $newStatus = match ($f['status']) {
            'expired'  => 'expired',
            'critical' => 'critical',
            'expiring' => 'expiring',
            default    => 'active',
        };
        if ($newStatus !== $batch['status']) {
            $upd->execute([$newStatus, $batch['id']]);
        }
    }
}
