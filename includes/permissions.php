<?php
/**
 * Role-based permissions
 */

function canAccess(string $permission): bool
{
    $user = currentUser();
    if (!$user) {
        return false;
    }

    $adminOnly = [
        'manage_users',
        'manage_settings',
        'manage_purchase_orders',
        'view_analytics',
        'view_reports',
        'manage_categories',
        'deactivate_flowers',
        'override_fefo',
    ];

    $staffAllowed = [
        'view_dashboard',
        'view_flowers',
        'stock_in',
        'stock_out',
        'view_batches',
        'check_freshness',
        'record_wastage',
        'view_suppliers',
        'view_inventory',
        'adjustment',
    ];

    $role = $user['role'];

    if ($role === 'admin') {
        return true;
    }

    if ($role === 'staff') {
        if (in_array($permission, $adminOnly, true)) {
            return false;
        }
        return in_array($permission, $staffAllowed, true) || !in_array($permission, $adminOnly, true);
    }

    return false;
}

function isAdmin(): bool
{
    $user = currentUser();
    return $user && $user['role'] === 'admin';
}

function isStaff(): bool
{
    $user = currentUser();
    return $user && $user['role'] === 'staff';
}

/**
 * Base path for role-aware links
 */
function roleBase(): string
{
    return isAdmin() ? APP_URL . '/admin' : APP_URL . '/staff';
}
