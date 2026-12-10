<?php
// View loyalty debug log
echo "<h1>Loyalty Processing Debug Log</h1>";

$logFile = __DIR__ . '/loyalty-debug.log';

if (!file_exists($logFile)) {
    echo "<p style='color: orange;'>Debug log not found. It will be created after the first transaction.</p>";
    echo "<p>Expected location: <code>" . $logFile . "</code></p>";
} else {
    echo "<h2>Log Contents:</h2>";
    $contents = file_get_contents($logFile);
    
    if (empty($contents)) {
        echo "<p>Log file is empty</p>";
    } else {
        echo "<pre style='background: #f0f0f0; padding: 15px; border: 1px solid #ccc; overflow-x: auto;'>";
        echo htmlspecialchars($contents);
        echo "</pre>";
        
        echo "<h2>Summary</h2>";
        
        // Count occurrences
        $completed = substr_count($contents, 'COMPLETED');
        $errors = substr_count($contents, 'ERROR');
        $ruleFound = substr_count($contents, 'Rule found: YES');
        $ruleNotFound = substr_count($contents, 'Rule found: NO');
        
        echo "<ul>";
        echo "<li>Transactions started: " . substr_count($contents, 'Processing loyalty') . "</li>";
        echo "<li>Transactions completed: " . $completed . "</li>";
        echo "<li>Errors found: " . $errors . "</li>";
        echo "<li>Active rules found: " . $ruleFound . "</li>";
        echo "<li>No rules found: " . $ruleNotFound . "</li>";
        echo "</ul>";
        
        if ($errors > 0) {
            echo "<p style='color: red;'><strong>⚠️ Errors detected - check log above</strong></p>";
        }
        
        if ($ruleNotFound > 0) {
            echo "<p style='color: red;'><strong>❌ No loyalty rules found in " . $ruleNotFound . " transaction(s)</strong></p>";
            echo "<p>Create an earning rule at: <code>/admin/loyalty-rules.php</code></p>";
        }
        
        if ($completed > 0) {
            echo "<p style='color: green;'><strong>✅ Loyalty code is executing!</strong></p>";
        }
    }
    
    // Add button to clear
    echo "<h2>Actions</h2>";
    echo "<form method='POST'>";
    echo "<button type='submit' name='action' value='clear' onclick=\"return confirm('Clear log file?')\" style='padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;'>";
    echo "Clear Log";
    echo "</button>";
    echo "</form>";
    
    if ($_POST['action'] == 'clear') {
        file_put_contents($logFile, '');
        echo "<p style='color: green;'>✅ Log cleared</p>";
    }
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
    code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
    pre { margin: 10px 0; }
    p { font-size: 15px; line-height: 1.6; }
    ul { margin: 10px 0 10px 20px; }
    li { margin: 8px 0; }
    button { margin-top: 10px; }
</style>
