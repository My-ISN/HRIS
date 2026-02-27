<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use App\Models\UsersModel;

class CheckLogin implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = \Config\Services::session();
        $UsersModel = new UsersModel();

        /**
         * ================================
         * CEK BELUM LOGIN
         * ================================
         */
        if (! $session->has('sup_username')) {

            // ✅ JIKA REQUEST AJAX
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => false,
                        'message' => 'Unauthorized / Session expired'
                    ]);
            }

            // ❌ JIKA REQUEST NORMAL (PAGE)
            $session->setFlashdata(
                'err_not_logged_in',
                lang('Dashboard.err_not_logged_in')
            );
            return redirect()->to(site_url('erp/login'));
        }

        /**
         * ================================
         * CEK DATA USER
         * ================================
         */
        $usession = $session->get('sup_username');

        // proteksi tambahan
        if (!isset($usession['sup_user_id'])) {

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => false,
                        'message' => 'Invalid session'
                    ]);
            }

            $session->destroy();
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel
            ->where('user_id', $usession['sup_user_id'])
            ->first();

        /**
         * ================================
         * CEK USER AKTIF / TIDAK
         * ================================
         */
        if (!$user_info || $user_info['is_active'] != 1) {

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => false,
                        'message' => 'Account inactive'
                    ]);
            }

            $session->destroy();
            return redirect()->to(site_url('erp/login'));
        }

        // ✅ lolos filter → lanjut ke controller
    }

    //--------------------------------------------------------------------

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak perlu diisi
    }
}
