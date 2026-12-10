<?php
// Quick API test

require_once 'config/database.php';

echo "=== Testing Sales API Call ===\n";
$_GET['action'] = 'list';
$_GET['page'] = '1';
$_GET['date_from'] = date('Y-m-d');
$_GET['date_to'] = date('Y-m-d');

ob_start();
include 'api/sales.php';
$output = ob_get_clean();

$data = json_decode($output, true);
echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";

echo "\n=== Testing Products API Call ===\n";
$_GET = [];
$_GET['action'] = 'list';
$_GET['page'] = '1';

ob_start();
include 'api/products.php';
$output = ob_get_clean();

$data = json_decode($output, true);
echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";

?>
