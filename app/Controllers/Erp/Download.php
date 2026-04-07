<?php

/**
 * NOTICE OF LICENSE
 *
 * This source file is subject to the TimeHRM License
 * that is bundled with this package in the file license.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.timehrm.com/license.txt
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to timehrm.official@gmail.com so we can send you a copy immediately.
 *
 * @author   TimeHRM
 * @author-email  timehrm.official@gmail.com
 * @copyright  Copyright © timehrm.com All Rights Reserved
 */

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Download extends BaseController
{

    public function force_download($filename = '', $data = '')
    {
        if ($filename == '' or $data == '') {
            return FALSE;
        }

        // Try to determine if the filename includes a file extension.
        // We need it in order to set the MIME type
        if (FALSE === strpos($filename, '.')) {
            return FALSE;
        }

        // Grab the file extension
        $x = explode('.', $filename);
        $extension = end($x);

        // Load the mime types
        // @include(APPPATH.'config/mimes'.EXT);

        // Set a default mime if we can't find it
        if (! isset($mimes[$extension])) {
            $mime = 'application/octet-stream';
        } else {
            $mime = (is_array($mimes[$extension])) ? $mimes[$extension][0] : $mimes[$extension];
        }

        // Generate the server headers
        if (strstr($_SERVER['HTTP_USER_AGENT'], "MSIE")) {
            header('Content-Type: "' . $mime . '"');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header("Content-Transfer-Encoding: binary");
            header('Pragma: public');
            header("Content-Length: " . strlen($data));
        } else {
            header('Content-Type: "' . $mime . '"');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header("Content-Transfer-Encoding: binary");
            header('Expires: 0');
            header('Pragma: no-cache');
            header("Content-Length: " . strlen($data));
        }

        exit($data);
    }
    public function index()
    {
        $SystemModel = new \App\Models\SystemModel();
        $UsersModel = new \App\Models\UsersModel();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = 'Download Aplikasi | ' . $xin_system['application_name'];
        $data['path_url'] = 'download_app';

        $appVersionModel = new \App\Models\AppVersionModel();
        $data['latest'] = $appVersionModel->orderBy('id', 'DESC')->first();

        if ($usession) {
            $data['user_info'] = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $data['subview'] = view('erp/download/download', $data);
            return view('erp/layout/layout_main', $data);
        } else {
            $data['user_info'] = [
                'user_id' => 0,
                'first_name' => 'Tamu',
                'last_name' => '',
                'username' => 'guest',
                'profile_photo' => 'default.png',
                'user_type' => 'customer'
            ];
            $data['subview'] = view('erp/download/download', $data);
            return view('erp/privacy/guest_layout', $data);
        }
    }
}
