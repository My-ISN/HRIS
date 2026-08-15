<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class QuickSendController extends BaseMobileController
{
    public function get_quicksend_data()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID required'], 400);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_quicksend_view')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat modul ini.'], 200);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];

            $contacts = $db->table('ci_qs_contacts')
                ->where('company_id', $company_id)
                ->where('is_active', 1)
                ->orderBy('urutan', 'ASC')
                ->get()->getResultArray();

            foreach ($contacts as &$con) {
                $con['items'] = $db->table('ci_qs_items')
                    ->where('contact_id', $con['id'])
                    ->orderBy('urutan', 'ASC')
                    ->get()->getResultArray();
            }

            return $this->respond([
                'status' => true,
                'data' => $contacts
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function send_quicksend_wa()
    {
        $user_id    = $this->request->getPost('user_id');
        $contact_id = $this->request->getPost('contact_id');
        $phone      = $this->request->getPost('phone');
        $message    = $this->request->getPost('message');

        if (!$user_id || !$phone || !$message) {
            return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            
            // Re-use _send_otp_wa helper for general messaging
            $result = $this->_send_otp_wa($phone, $message);

            if ($result === true) {
                $db->table('ci_qs_history')->insert([
                    'company_id' => $user['company_id'] ?? 0,
                    'contact_id' => $contact_id,
                    'user_id'    => $user_id,
                    'no_hp'      => $phone,
                    'isi_pesan'  => $message,
                    'status'     => 'success',
                    'created_at' => date('Y-m-d H:i:s')
                ]);

                return $this->respond(['status' => true, 'message' => 'Message sent'], 200);
            } else {
                $db->table('ci_qs_history')->insert([
                    'company_id' => $user['company_id'] ?? 0,
                    'contact_id' => $contact_id,
                    'user_id'    => $user_id,
                    'no_hp'      => $phone,
                    'isi_pesan'  => $message,
                    'status'     => 'failed',
                    'error_msg'  => (string)$result,
                    'created_at' => date('Y-m-d H:i:s')
                ]);

                return $this->respond(['status' => false, 'message' => 'Failed to send: ' . $result], 500);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function save_quicksend_contact()
    {
        try {
            $userId = $this->request->getPost('user_id');
            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $UsersModel = new \App\Models\UsersModel();
            $user = $UsersModel->where('user_id', $userId)->first();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            if (!$this->check_mobile_resource($userId, 'mobile_quicksend_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menambah kontak.'], 200);
            }

            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user['user_id'];

            $nama     = $this->request->getPost('nama');
            $no_hp    = $this->request->getPost('no_hp');
            $greeting = $this->request->getPost('greeting') ?: 'Halo';
            $icon     = $this->request->getPost('icon_emoji') ?: '💬';
            $color    = $this->request->getPost('color') ?: '#7E57C2';
            $template = $this->request->getPost('msg_template') ?: '';

            $itemsJson = $this->request->getPost('items');
            $items     = json_decode($itemsJson, true) ?? [];

            if (empty($nama) || empty($no_hp)) {
                return $this->respond(['status' => false, 'message' => 'Nama dan No HP wajib diisi.'], 400);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $max = $db->table('ci_qs_contacts')->where('company_id', $company_id)->selectMax('urutan')->get()->getRow();

            $db->table('ci_qs_contacts')->insert([
                'company_id'   => $company_id,
                'nama'         => $nama,
                'no_hp'        => $no_hp,
                'greeting'     => $greeting,
                'icon_emoji'   => $icon,
                'color'        => $color,
                'msg_template' => $template,
                'is_active'    => 1,
                'urutan'       => ($max->urutan ?? 0) + 1,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
            $contactId = $db->insertID();

            foreach ($items as $idx => $item) {
                if (!empty($item['nama_item'])) {
                    $db->table('ci_qs_items')->insert([
                        'contact_id' => $contactId,
                        'nama_item'  => $item['nama_item'],
                        'satuan'     => isset($item['satuan']) ? trim(strval($item['satuan'])) : '',
                        'urutan'     => $idx + 1,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Gagal menyimpan data.'], 500);
            }
            
            return $this->respond([
                'status' => true, 
                'message' => 'Kontak dan pesanan berhasil disimpan.',
                'contact_id' => $contactId
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_quicksend_contact()
    {
        $contactId = $this->request->getPost('contact_id');
        $userId    = $this->request->getPost('user_id');
        if (!$contactId || !$userId) {
            return $this->respond(['status' => false, 'message' => 'ID kontak dan User ID wajib diisi'], 400);
        }

        if (!$this->check_mobile_resource($userId, 'mobile_quicksend_delete')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus kontak.'], 200);
        }

        try {
            $db = \Config\Database::connect();
            $db->transStart();
            
            // Delete items first
            $db->table('ci_qs_items')->where('contact_id', $contactId)->delete();
            
            // Delete contact
            $db->table('ci_qs_contacts')->where('id', $contactId)->delete();
            
            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Gagal menghapus data dari database.'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Kontak berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}