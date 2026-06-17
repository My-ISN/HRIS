<?php
// TEMPORARY DIAGNOSTIC - DELETE AFTER USE
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>PHP Diagnostics</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";

// Check if Config files exist
$configFiles = [
    'Paths.php', 'Routes.php', 'Autoload.php', 'App.php', 
    'Database.php', 'Filters.php', 'Constants.php'
];

echo "<h3>Config Files:</h3><ul>";
foreach ($configFiles as $file) {
    $path = __DIR__ . '/../app/Config/' . $file;
    $exists = file_exists($path);
    echo "<li style='color:" . ($exists ? 'green' : 'red') . "'>";
    echo $file . ": " . ($exists ? "✅ EXISTS" : "❌ MISSING");
    echo "</li>";
}
echo "</ul>";

// Check writable
echo "<h3>Writable Dirs:</h3><ul>";
$writeDirs = ['../writable/cache', '../writable/logs', '../writable/session'];
foreach ($writeDirs as $dir) {
    $path = __DIR__ . '/' . $dir;
    echo "<li>" . $dir . ": " . (is_writable($path) ? "✅ Writable" : "❌ Not Writable") . "</li>";
}
echo "</ul>";

// Try to bootstrap CI4
echo "<h3>CI4 Bootstrap Test:</h3>";
try {
    $pathsPath = realpath(__DIR__ . '/../app/Config/Paths.php');
    if ($pathsPath) {
        echo "<p style='color:green'>✅ Paths.php found at: $pathsPath</p>";
    } else {
        echo "<p style='color:red'>❌ Paths.php NOT found!</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// Check .env
$envPath = __DIR__ . '/../.env';
echo "<h3>.env File:</h3>";
echo "<p>" . (file_exists($envPath) ? "✅ .env exists" : "❌ .env MISSING") . "</p>";

echo "<p style='color:red'><strong>DELETE THIS FILE AFTER DEBUGGING!</strong></p>";
?>
