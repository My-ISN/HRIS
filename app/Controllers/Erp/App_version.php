<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\AppVersionModel;
use CodeIgniter\API\ResponseTrait;

class App_version extends BaseController
{
    use ResponseTrait;

    public function index()
    {
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            return redirect()->to(site_url('erp/desk'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Manajemen Versi Aplikasi | ' . $xin_system['application_name'];
        $data['path_url'] = 'app_versions';
        $data['breadcrumbs'] = 'Manajemen Versi Aplikasi';

        $AppVersionModel = new AppVersionModel();
        $data['get_data'] = $AppVersionModel->orderBy('id', 'DESC')->findAll();

        $data['subview'] = view('erp/app_version/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function add_version()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());

            $rules = [
                'version' => 'required',
                'notes' => 'required'
            ];

            // Primary validation for presence
            if (!$this->request->getPost('manual_link') && !$this->request->getFile('app_file')->isValid()) {
                $Return['error'] = 'Pilih file APK atau masukkan Link APK.';
                return $this->response->setJSON($Return);
            }

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->listErrors();
                return $this->response->setJSON($Return);
            }

            $file = $this->request->getFile('app_file');
            $link = $this->request->getPost('manual_link');
            $app_size = $this->request->getPost('app_size');

            if ($file && $file->isValid() && !$file->hasMoved()) {
                // Manual extension check
                $ext = $file->getClientExtension();
                if (strtolower($ext) !== 'apk') {
                    $Return['error'] = 'Hanya file dengan ekstensi .apk yang diperbolehkan. File Anda: .' . $ext;
                    return $this->response->setJSON($Return);
                }

                $newName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/apk/', $newName);
                $link = base_url() . '/uploads/apk/' . $newName;
                if (!$app_size) {
                    $app_size = round($file->getSizeByUnit('mb'), 2) . ' MB';
                }
            } else if (!$link) {
                $Return['error'] = 'Gagal mengunggah file. Silakan gunakan opsi Link APK jika ukuran file terlalu besar.';
                return $this->response->setJSON($Return);
            }

            $data = [
                'version' => $this->request->getPost('version'),
                'link'    => $link,
                'force_update' => $this->request->getPost('force_update') ? 1 : 0,
                'app_size' => $app_size ?: 'N/A',
                'notes'   => $this->request->getPost('notes'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $AppVersionModel = new AppVersionModel();
            $AppVersionModel->insert($data);

            // --- PUSH NOTIFICATION BROADCAST (Optimized) ---
            try {
                $version = $data['version'];
                $title = "🚀 Update Aplikasi Tersedia!";
                $body = "Versi $version sudah tersedia. Silakan update aplikasi Anda untuk mendapatkan fitur terbaru.";
                
                \App\Controllers\MobileApi::send_push_to_topic(
                    'app_updates',
                    $title,
                    $body,
                    [
                        'type' => 'app_update',
                        'version' => (string)$version
                    ]
                );
                log_message('error', "Push Broadcast - App Update $version sent via topic 'app_updates'.");
            } catch (\Exception $e) {
                log_message('error', 'Push Broadcast Error: ' . $e->getMessage());
            }

            $Return['result'] = 'Data versi aplikasi berhasil disimpan dan notifikasi telah dikirim.';

            return $this->response->setJSON($Return);
        }
    }

    public function delete_version()
    {
        if ($this->request->getPost('_method') == 'DELETE') {
            $id = udecode($this->request->getPost('_token'));
            $AppVersionModel = new AppVersionModel();
            $record = $AppVersionModel->find($id);

            if ($record) {
                // Delete file
                $fileName = basename($record['link']);
                if (file_exists(FCPATH . 'uploads/apk/' . $fileName)) {
                    unlink(FCPATH . 'uploads/apk/' . $fileName);
                }

                $AppVersionModel->delete($id);
                return $this->response->setJSON(['result' => 'Data berhasil dihapus', 'csrf_hash' => csrf_hash()]);
            }
        }
        return $this->response->setJSON(['error' => 'Gagal menghapus data', 'csrf_hash' => csrf_hash()]);
    }
}
