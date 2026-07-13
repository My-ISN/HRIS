<?php
header('Content-Type: text/plain');

// Clear OPCache if enabled
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "OPCache has been reset.\n\n";
}

echo "=== DIAGNOSTIC SERVER ===\n\n";

// 1. PHP Limits
echo "1. PHP CONFIGURATION LIMITS:\n";
echo "   - upload_max_filesize: " . ini_get('upload_max_filesize') . "\n";
echo "   - post_max_size:       " . ini_get('post_max_size') . "\n";
echo "   - max_execution_time:  " . ini_get('max_execution_time') . " seconds\n";
echo "   - memory_limit:        " . ini_get('memory_limit') . "\n\n";

// 2. Directory Permissions
echo "2. DIRECTORY WRITABILITY CHECK:\n";
$uploadPath = dirname(__FILE__) . '/uploads/apk/';
echo "   - Upload Path: $uploadPath\n";
if (file_exists($uploadPath)) {
    echo "   - Directory exists: YES\n";
    if (is_writable($uploadPath)) {
        echo "   - Directory writable: YES\n";
    } else {
        echo "   - Directory writable: NO (Please change permissions/chmod to 775 or 777)\n";
    }
} else {
    echo "   - Directory exists: NO (Please create 'public/uploads/apk/' directory)\n";
}
echo "\n";

// 3. Google OAuth & FCM Connection Test
echo "3. EXTERNAL NETWORK CONNECTION TEST:\n";

function test_url($url) {
    $start = microtime(true);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $elapsed = round(microtime(true) - $start, 3);
    curl_close($ch);
    
    if ($error) {
        return "FAIL (Took {$elapsed}s) - Error: $error";
    } else {
        return "SUCCESS (Took {$elapsed}s) - HTTP Code: $http_code";
    }
}

echo "   - Google OAuth (oauth2.googleapis.com): " . test_url('https://oauth2.googleapis.com/token') . "\n";
echo "   - Firebase FCM (fcm.googleapis.com):    " . test_url('https://fcm.googleapis.com/v1/projects/my-isn/messages:send') . "\n";
echo "   - Region API (www.emsifa.com):         " . test_url('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json') . "\n";

// 4. Database Check
echo "\n4. DATABASE APPVersions CHECK:\n";
try {
    $conn = @new mysqli('localhost', 'u128823797_ISKOM', '#Hris404#', 'u128823797_ISKOM');
    if ($conn->connect_error) {
        echo "   - Connection failed: " . $conn->connect_error . "\n";
    } else {
        echo "   - Connection: SUCCESS\n";
        $result = $conn->query("SELECT id, version, link, created_at FROM ci_app_versions ORDER BY id DESC LIMIT 5");
        if ($result) {
            echo "   - Latest versions in DB:\n";
            while ($row = $result->fetch_assoc()) {
                echo "     ID: {$row['id']} | v{$row['version']} | Link: {$row['link']} | Created: {$row['created_at']}\n";
            }
        } else {
            echo "   - Query failed or table does not exist: " . $conn->error . "\n";
        }
        $conn->close();
    }
} catch (\Exception $e) {
    echo "   - DB Error: " . $e->getMessage() . "\n";
}

echo "\n=========================\n";
