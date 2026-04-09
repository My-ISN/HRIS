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
            if (!$this->request->getPost('manual_link') && (!$this->request->getFile('app_file') || !$this->request->getFile('app_file')->isValid())) {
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

            $gdrive_file_id = null;
            if ($file && $file->isValid() && !$file->hasMoved()) {
                // Manual extension check
                $ext = $file->getClientExtension();
                if (strtolower($ext) !== 'apk') {
                    $Return['error'] = 'Hanya file dengan ekstensi .apk yang diperbolehkan. File Anda: .' . $ext;
                    return $this->response->setJSON($Return);
                }

                $version = $this->request->getPost('version');
                $tempName = $file->getRandomName();
                $uploadPath = FCPATH . 'uploads/apk/';
                $file->move($uploadPath, $tempName);
                $fullPath = $uploadPath . $tempName;

                // --- INTEGRASI GOOGLE DRIVE ---
                helper('gdrive_helper');
                $folderId = env('GOOGLE_DRIVE_APK_FOLDER_ID'); // Ambil dari .env
                if (!$folderId) {
                    $Return['error'] = 'Folder ID Google Drive untuk APK belum diset di .env';
                    unlink($fullPath);
                    return $this->response->setJSON($Return);
                }
                $remoteName = "My-ISN-V{$version}.apk";

                log_message('info', "[GDrive] Uploading APK: $remoteName to folder $folderId");
                $gdrive_file_id = gdrive_upload_file($fullPath, $remoteName, $folderId);

                if ($gdrive_file_id) {
                    // Tautan unduhan langsung dari Google Drive
                    $link = "https://drive.google.com/uc?export=download&id=" . $gdrive_file_id;
                    if (!$app_size) {
                        $app_size = round(filesize($fullPath) / (1024 * 1024), 2) . ' MB';
                    }
                    // Hapus file lokal setelah berhasil upload ke GDrive
                    unlink($fullPath);
                    log_message('info', "[GDrive] Upload successful. ID: $gdrive_file_id");
                } else {
                    $Return['error'] = 'Gagal mengunggah file ke Google Drive.';
                    // Hapus file lokal jika upload GDrive gagal agar tidak nyampah
                    unlink($fullPath);
                    return $this->response->setJSON($Return);
                }
            } else if (!$link) {
                $Return['error'] = 'Gagal mengunggah file. Silakan gunakan opsi Link APK jika ukuran file terlalu besar.';
                return $this->response->setJSON($Return);
            }

            $data = [
                'version' => $this->request->getPost('version'),
                'link'    => $link,
                'gdrive_file_id' => $gdrive_file_id,
                'force_update' => $this->request->getPost('force_update') ? 1 : 0,
                'app_size' => $app_size ?: 'N/A',
                'notes'   => $this->request->getPost('notes'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $AppVersionModel = new AppVersionModel();
            $AppVersionModel->insert($data);

            // --- PEMBERSIHAN OTOMATIS (Maksimal 5 Versi) ---
            try {
                $allVersions = $AppVersionModel->orderBy('id', 'DESC')->findAll();
                if (count($allVersions) > 5) {
                    $toDelete = array_slice($allVersions, 5); // Ambil semua setelah index 4 (versi ke-6 dst)
                    foreach ($toDelete as $old) {
                        // Hapus dari GDrive
                        if (!empty($old['gdrive_file_id'])) {
                            helper('gdrive_helper');
                            gdrive_delete_file($old['gdrive_file_id']);
                        }
                        // Hapus file lokal jika ada
                        $fileName = basename($old['link']);
                        if (strpos($old['link'], base_url()) !== false && file_exists(FCPATH . 'uploads/apk/' . $fileName)) {
                            unlink(FCPATH . 'uploads/apk/' . $fileName);
                        }
                        // Hapus dari Database
                        $AppVersionModel->delete($old['id']);
                        log_message('info', "[AppVersion] Auto-purge: Deleted old version {$old['version']} (ID: {$old['id']})");
                    }
                }
            } catch (\Exception $e) {
                log_message('error', 'Auto-purge Error: ' . $e->getMessage());
            }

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
                // Delete from Google Drive if exists
                if (!empty($record['gdrive_file_id'])) {
                    helper('gdrive_helper');
                    log_message('info', "[GDrive] Deleting APK from Drive: " . $record['gdrive_file_id']);
                    gdrive_delete_file($record['gdrive_file_id']);
                }

                // Delete local file if it was a local path
                $fileName = basename($record['link']);
                if (strpos($record['link'], base_url()) !== false && file_exists(FCPATH . 'uploads/apk/' . $fileName)) {
                    unlink(FCPATH . 'uploads/apk/' . $fileName);
                }

                $AppVersionModel->delete($id);
                return $this->response->setJSON(['result' => 'Data berhasil dihapus', 'csrf_hash' => csrf_hash()]);
            }
        }
        return $this->response->setJSON(['error' => 'Gagal menghapus data', 'csrf_hash' => csrf_hash()]);
    }
}
