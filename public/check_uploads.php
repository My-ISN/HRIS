<?php
header('Content-Type: text/plain');

echo "=== UPLOADS DIRECTORY LIST ===\n\n";

$uploadPath = dirname(__FILE__) . '/uploads/apk/';
echo "Path: $uploadPath\n\n";

if (file_exists($uploadPath)) {
    $files = scandir($uploadPath);
    $fileList = [];
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        $filePath = $uploadPath . $file;
        $fileList[] = [
            'name' => $file,
            'size' => round(filesize($filePath) / (1024 * 1024), 2) . ' MB',
            'mtime' => date('Y-m-d H:i:s', filemtime($filePath))
        ];
    }
    
    // Sort by modified time descending
    usort($fileList, function($a, $b) {
        return strcmp($b['mtime'], $a['mtime']);
    });
    
    echo str_pad("FILE NAME", 40) . " " . str_pad("SIZE", 15) . " " . "LAST MODIFIED\n";
    echo str_repeat("-", 80) . "\n";
    foreach ($fileList as $f) {
        echo str_pad($f['name'], 40) . " " . str_pad($f['size'], 15) . " " . $f['mtime'] . "\n";
    }
} else {
    echo "Directory does not exist.\n";
}
echo "\n==============================\n";
