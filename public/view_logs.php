<?php
header('Content-Type: text/plain');

echo "=== CODEIGNITER LOGS FOR TODAY ===\n\n";

$logFile = dirname(__FILE__) . '/../writable/logs/log-' . date('Y-m-d') . '.log';
echo "Log file path: $logFile\n";

if (file_exists($logFile)) {
    echo "Log file size: " . filesize($logFile) . " bytes\n\n";
    // Show last 100 lines of the log
    $lines = file($logFile);
    $lastLines = array_slice($lines, -100);
    echo implode("", $lastLines);
} else {
    echo "Log file for today does not exist yet.\n";
}
echo "\n==================================\n";
