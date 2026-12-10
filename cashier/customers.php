<?php
// Cashier can view and manage customers (same as admin)
$pageTitle = "Customer Management";
require_once __DIR__ . '/../includes/auth-check.php';

// Include the admin customers file since functionality is the same
include __DIR__ . '/../admin/customers.php';
?>
