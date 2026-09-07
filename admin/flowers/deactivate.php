<?php
/**
 * Admin — Soft deactivate / reactivate flower
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$id = (int) ($_GET['id'] ?? 0);
$reactivate = isset($_GET['reactivate']);

$stmt = $pdo->prepare('SELECT id, flower_name, status FROM flowers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$flower = $stmt->fetch();

if (!$flower) {
    flash('error', 'Flower not found.');
    header('Location: ' . APP_URL . '/admin/flowers/index.php');
    exit;
}

$newStatus = $reactivate ? 'active' : 'inactive';
if ($reactivate && $flower['status'] === 'active') {
    flash('warning', 'Flower is already active.');
} elseif (!$reactivate && $flower['status'] === 'inactive') {
    flash('warning', 'Flower is already inactive.');
} else {
    $upd = $pdo->prepare('UPDATE flowers SET status = ?, updated_at = NOW() WHERE id = ?');
    $upd->execute([$newStatus, $id]);
    flash('success', $reactivate
        ? '"' . $flower['flower_name'] . '" has been reactivated.'
        : '"' . $flower['flower_name'] . '" has been deactivated.');
}

header('Location: ' . APP_URL . '/admin/flowers/index.php');
exit;
