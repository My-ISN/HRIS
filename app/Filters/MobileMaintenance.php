<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class MobileMaintenance implements FilterInterface
{
    /**
     * Checks if mobile maintenance mode is active.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // 1. Fetch Dynamic Settings from Database (Admin can toggle from App)
        $isMaintenance = false;
        $whitelistRoleIds = [40];
        $maintenanceMessage = 'Aplikasi sedang dalam pemeliharaan.';

        try {
            $db = \Config\Database::connect();
            $settingsModel = new \App\Models\MobileSettingsModel();
            
            $dbIsMaintenance = $settingsModel->getSetting('is_maintenance');
            $dbWhitelist = $settingsModel->getSetting('whitelist_role_ids');
            $dbMessage = $settingsModel->getSetting('maintenance_message');

            // Static config as fallback if dynamic settings are not yet initialized
            $config = config('MobileApp');
            
            $isMaintenance = ($dbIsMaintenance !== null) ? (bool)$dbIsMaintenance : ($config->isMaintenance ?? false);
            $whitelistRoleIds = ($dbWhitelist !== null) ? explode(',', $dbWhitelist) : ($config->whitelistRoleIds ?? [40]);
            $maintenanceMessage = ($dbMessage !== null) ? $dbMessage : ($config->maintenanceMessage ?? 'Aplikasi sedang dalam pemeliharaan.');
        } catch (\Exception $e) {
            // Fallback to static config if table doesn't exist yet
            $config = config('MobileApp');
            $isMaintenance = $config->isMaintenance ?? false;
            $whitelistRoleIds = $config->whitelistRoleIds ?? [40];
            $maintenanceMessage = $config->maintenanceMessage ?? 'Aplikasi sedang dalam pemeliharaan.';
        }

        if ($isMaintenance === true) {
            // 2. Check for Exempt Routes (Public APIs)
            $uri = $request->getUri()->getPath();
            $exemptRoutes = [
                'mobileapi/login',
                'mobileapi/login_biometric',
                'mobileapi/register',
                'mobileapi/register_biometric',
                'mobileapi/send_otp',
                'mobileapi/verify_otp',
                'mobileapi/google_login',
                'mobileapi/status',
                'mobileapi/app_version',
                'mobileapi/ping',
                'mobileapi/get_maintenance_settings', 
                'mobileapi/update_maintenance_settings'
            ];

            foreach ($exemptRoutes as $exempt) {
                if (strpos($uri, $exempt) !== false) {
                    return; // Skip filter for exempt routes
                }
            }

            // 3. Check for Whitelisted Role
            $user_id = $request->getPost('user_id') ?: $request->getGet('user_id');
            if ($user_id) {
                $db = \Config\Database::connect();
                $user = $db->table('ci_erp_users')
                           ->select('user_role_id')
                           ->where('user_id', $user_id)
                           ->get()
                           ->getRowArray();

                if ($user && in_array((int)$user['user_role_id'], $whitelistRoleIds)) {
                    return; // Bypass maintenance for whitelisted role
                }
            }

            // 4. Return Maintenance Response
            $response = Services::response();
            return $response->setJSON([
                'status' => false,
                'maintenance' => true,
                'message' => $maintenanceMessage
            ])->setStatusCode(503);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing here
    }
}
