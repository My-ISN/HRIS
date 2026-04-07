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
        $config = config('MobileApp');

        if (isset($config->isMaintenance) && $config->isMaintenance === true) {
            $response = Services::response();
            return $response->setJSON([
                'status' => false,
                'message' => $config->maintenanceMessage ?? 'Aplikasi sedang dalam pemeliharaan.'
            ])->setStatusCode(503);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing here
    }
}
