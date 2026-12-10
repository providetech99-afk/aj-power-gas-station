<?php
// Cashier POS is the same as admin POS, just include it
$pageTitle = "Point of Sale";
require_once __DIR__ . '/../includes/auth-check.php';

// Cashiers can access POS
// Include the admin POS file since functionality is the same
include __DIR__ . '/../admin/pos.php';
?>
