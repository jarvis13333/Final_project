<?php
/**
 * Shared bootstrap for public storefront pages (no staff login required)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/customer_orders.php';

$currency = getSetting('currency', 'RM');
$shopName = getSetting('shop_name', APP_NAME);
$highlightExpiring = storefrontHighlightExpiring();
