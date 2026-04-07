<?php

/**
 * --------------------------------------------------------------------
 * Mobile API Routes
 * --------------------------------------------------------------------
 */
$routes->group('mobileapi', function ($routes) {
    $routes->get('get_dashboard_data', 'MobileApi::get_dashboard_data');
    $routes->post('login', 'MobileApi::login');
    $routes->post('register_biometric', 'MobileApi::register_biometric');
    $routes->post('login_biometric', 'MobileApi::login_biometric');
});
