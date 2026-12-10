<?php
// Simulate a test of the API endpoint

// Set session for auth check
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role_name'] = 'Administrator';

// Simulate GET request
$_GET['action'] = 'search';
$_GET['q'] = 'Maria';
$_SERVER['REQUEST_METHOD'] = 'GET';

// Include the API
require_once 'api/customers.php';
?>
