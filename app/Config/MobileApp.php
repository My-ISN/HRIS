<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class MobileApp extends BaseConfig
{
    /**
     * Set TRUE to enable maintenance mode for Mobile Apps.
     * Set FALSE for normal operation.
     */
    public $isMaintenance = false;

    /**
     * User roles that can bypass maintenance mode.
     * Default: [40] (Admin/Developer)
     */
    public $whitelistRoleIds = [40];

    /**
     * Message to display when maintenance mode is active.
     */
    public $maintenanceMessage = "Aplikasi Mobile (Android) sedang dalam pemeliharaan sistem secara menyeluruh untuk optimasi database dan keamanan. Mohon coba lagi nanti.";
}
