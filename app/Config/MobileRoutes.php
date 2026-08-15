<?php

/**
 * --------------------------------------------------------------------
 * Mobile API Routes
 * --------------------------------------------------------------------
 */

// Explicit & AutoRoute group for modular mobile controllers
$routes->group('mobile', ['namespace' => 'App\Controllers\Mobile'], function ($routes) {
    $routes->setAutoRoute(true);
});

// Legacy MobileApi route group fallback
$routes->group('mobileapi', ['namespace' => 'App\Controllers'], function ($routes) {
    $routes->setAutoRoute(true);
});
