<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class IntercomController extends BaseMobileController
{
    public function intercom_get_company()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            return $this->respond([
                'status' => true,
                'company_id' => $company_id
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function intercom_send()
    {
        try {
            $user_id    = $this->request->getPost('user_id');
            $message    = $this->request->getPost('message');
            $company_id = $this->request->getPost('company_id');

            if (!$user_id || !$message) {
                return $this->respond(['status' => false, 'message' => 'User ID and Message are required'], 400);
            }

            if (!$this->check_mobile_resource($user_id, 'mobile_intercom_send')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengirim pesan intercom'], 403);
            }

            if (!$company_id) {
                $db = \Config\Database::connect();
                $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
                $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;
            }

            $db = \Config\Database::connect();
            $db->table('intercom_messages')->insert([
                'company_id' => $company_id,
                'sender_id'  => $user_id, // user_id dari params adalah sender_id di tabel
                'message'    => $message,
                'is_played'  => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            return $this->respond(['status' => true, 'message' => 'Pesan terkirim ke speaker rumah']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function intercom_history()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            if (!$this->check_mobile_resource($user_id, 'mobile_intercom_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki akses untuk melihat riwayat intercom'], 403);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $history = $db->table('intercom_messages m')
                ->select('m.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'm.sender_id = u.user_id', 'left')
                ->where('m.company_id', $company_id)
                ->orderBy('m.created_at', 'DESC')
                ->limit(30)
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function intercom_presets()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $presets = $db->table('intercom_presets')
                ->select('id, company_id, icon, message, message as name, created_at')
                ->where('company_id', $company_id)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => $presets
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function intercom_add_preset()
    {
        try {
            $user_id = $this->request->getPost('user_id');
            $message = trim((string) $this->request->getPost('message'));
            $icon = trim((string) $this->request->getPost('icon')) ?: '💬';

            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            if ($message === '') {
                return $this->respond(['status' => false, 'message' => 'Preset message is required'], 400);
            }

            if (!$this->check_mobile_resource($user_id, 'mobile_intercom_send')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menambah preset intercom'], 403);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $db->table('intercom_presets')->insert([
                'company_id' => $company_id,
                'icon' => $icon,
                'message' => $message,
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Preset berhasil ditambahkan',
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get dynamic maintenance settings (Admin Only)
     */
}