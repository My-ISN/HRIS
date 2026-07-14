<?php
// FILE PATH CHECK - delete after use
$controller_path = realpath(__DIR__ . '/../app/Controllers/Erp/Offers.php');
$routes_path = realpath(__DIR__ . '/../app/Config/Routes.php');

header('Content-Type: application/json');
echo json_encode([
    'Offers.php_exists'   => file_exists(__DIR__ . '/../app/Controllers/Erp/Offers.php'),
    'Offers.php_size'     => $controller_path ? filesize($controller_path) . ' bytes' : 'NOT FOUND',
    'Offers.php_modified' => $controller_path ? date('Y-m-d H:i:s', filemtime($controller_path)) : 'N/A',
    'Routes.php_exists'   => file_exists(__DIR__ . '/../app/Config/Routes.php'),
    'Routes.php_size'     => $routes_path ? filesize($routes_path) . ' bytes' : 'NOT FOUND',
    'Routes.php_modified' => $routes_path ? date('Y-m-d H:i:s', filemtime($routes_path)) : 'N/A',
    'offers_js_exists'    => file_exists(__DIR__ . '/module_scripts/offers.js'),
    'offers_js_modified'  => file_exists(__DIR__ . '/module_scripts/offers.js') ? date('Y-m-d H:i:s', filemtime(__DIR__ . '/module_scripts/offers.js')) : 'NOT FOUND',
]);
