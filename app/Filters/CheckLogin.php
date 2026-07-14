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
                    ->setStatusCode(200)
                    ->setJSON([
                        'data'    => [],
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
         * CEK DATA USER (OPTIMIZED WITH CACHING)
         * ================================
         */
        $usession = $session->get('sup_username');
        $user_id = $usession['sup_user_id'];

        // Throttling: Hanya cek database jika status belum ada di session atau sudah kadaluarsa (300s)
        $cached_auth = $session->get('cached_auth_status');
        $now = time();

        if ($cached_auth && isset($cached_auth[$user_id]) && ($now - $cached_auth[$user_id]['last_check'] < 300)) {
            $user_active = $cached_auth[$user_id]['is_active'];
        } else {
            $user_info = $UsersModel->where('user_id', $user_id)->first();
            $user_active = ($user_info && $user_info['is_active'] == 1) ? 1 : 0;
            
            // Simpan ke session
            $cached_auth[$user_id] = [
                'is_active' => $user_active,
                'last_check' => $now
            ];
            $session->set('cached_auth_status', $cached_auth);
        }

        /**
         * ================================
         * CEK USER AKTIF / TIDAK
         * ================================
         */
        if ($user_active != 1) {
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
