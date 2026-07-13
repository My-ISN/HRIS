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

        if ($user_info['user_type'] != 'company') {
            if (!in_array('mobile_app1', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Manajemen Versi Aplikasi | ' . $xin_system['application_name'];
        $data['path_url'] = 'app_versions';
        $data['breadcrumbs'] = 'Manajemen Versi Aplikasi';

        $AppVersionModel = new AppVersionModel();
        $data['get_data'] = $AppVersionModel->orderBy('id', 'DESC')->findAll();

        $data['subview'] = view('erp/telemetry/app_version', $data);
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
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            return $this->response->setJSON($Return);
        }

        if ($user_info['user_type'] != 'company') {
            if (!in_array('mobile_app2', staff_role_resource())) {
                $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                return $this->response->setJSON($Return);
            }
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

            if ($file && $file->isValid() && !$file->hasMoved()) {
                // Manual extension check
                $ext = $file->getClientExtension();
                if (strtolower($ext) !== 'apk') {
                    $Return['error'] = 'Hanya file dengan ekstensi .apk yang diperbolehkan. File Anda: .' . $ext;
                    return $this->response->setJSON($Return);
                }

                $tempName = $file->getRandomName();
                $uploadPath = FCPATH . 'uploads/apk/';
                $file->move($uploadPath, $tempName);
                
                // Set link to local URL
                $link = base_url('uploads/apk/' . $tempName);
                
                if (!$app_size) {
                    $fullPath = $uploadPath . $tempName;
                    $app_size = round(filesize($fullPath) / (1024 * 1024), 2) . ' MB';
                }
            } else if (!$link) {
                $Return['error'] = 'Gagal mengunggah file. Silakan gunakan opsi Link APK jika ukuran file terlalu besar.';
                return $this->response->setJSON($Return);
            }

            $scheduled_at = $this->request->getPost('scheduled_at');
            if (!empty($scheduled_at)) {
                $scheduled_at = str_replace('T', ' ', $scheduled_at) . ':00';
            } else {
                $scheduled_at = null;
            }

            $data = [
                'version' => $this->request->getPost('version'),
                'link'    => $link,
                'gdrive_file_id' => null,
                'force_update' => $this->request->getPost('force_update') ? 1 : 0,
                'app_size' => $app_size ?: 'N/A',
                'notes'   => $this->request->getPost('notes'),
                'scheduled_at' => $scheduled_at,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $AppVersionModel = new AppVersionModel();
            $AppVersionModel->insert($data);


            try {
                $allVersions = $AppVersionModel->orderBy('id', 'DESC')->findAll();
                if (count($allVersions) > 5) {
                    $toDelete = array_slice($allVersions, 5); // Ambil semua setelah index 4 (versi ke-6 dst)
                    foreach ($toDelete as $old) {
                        // Hapus file lokal jika ada (cek apakah itu link internal)
                        $fileName = basename($old['link']);
                        $localPath = FCPATH . 'uploads/apk/' . $fileName;
                        if (strpos($old['link'], base_url()) !== false && file_exists($localPath)) {
                            unlink($localPath);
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
            // Only send immediately if it is scheduled for now/past or has no scheduled release time
            if (empty($scheduled_at) || strtotime($scheduled_at) <= time()) {
                try {
                    $version = $data['version'];
                    $title = "🚀 Update Aplikasi Tersedia!";
                    $body = "Versi $version sudah tersedia. Silakan update aplikasi Anda untuk mendapatkan fitur terbaru.";
                    
                    $pushResult = \App\Controllers\MobileApi::send_push_to_topic(
                        'app_updates',
                        $title,
                        $body,
                        [
                            'type' => 'app_update',
                            'version' => (string)$version
                        ]
                    );
                    if (isset($pushResult['success']) && $pushResult['success']) {
                        log_message('info', "Push Broadcast - App Update $version successfully sent via topic 'app_updates'. Result: " . json_encode($pushResult));
                    } else {
                        log_message('error', "Push Broadcast - App Update $version failed to send. Error: " . json_encode($pushResult));
                    }
                } catch (\Exception $e) {
                    log_message('error', 'Push Broadcast Exception: ' . $e->getMessage());
                }
                $Return['result'] = 'Data versi aplikasi berhasil disimpan dan notifikasi telah dikirim.';
            } else {
                log_message('info', "Push Broadcast deferred: App Update $version is scheduled for $scheduled_at.");
                $Return['result'] = 'Data versi aplikasi berhasil dijadwalkan (notifikasi ditunda).';
            }

            return $this->response->setJSON($Return);
        }
    }

    public function delete_version()
    {
        if ($this->request->getPost('_method') == 'DELETE') {
            $session = \Config\Services::session();
            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
                return $this->response->setJSON(['error' => lang('Dashboard.xin_error_unauthorized_module'), 'csrf_hash' => csrf_hash()]);
            }

            if ($user_info['user_type'] != 'company') {
                if (!in_array('mobile_app3', staff_role_resource())) {
                    return $this->response->setJSON(['error' => lang('Dashboard.xin_error_unauthorized_module'), 'csrf_hash' => csrf_hash()]);
                }
            }

            $id = udecode($this->request->getPost('_token'));
            $AppVersionModel = new AppVersionModel();
            $record = $AppVersionModel->find($id);

            if ($record) {
                // Delete local file if it was a local path
                $fileName = basename($record['link']);
                $localPath = FCPATH . 'uploads/apk/' . $fileName;
                if (strpos($record['link'], base_url()) !== false && file_exists($localPath)) {
                    unlink($localPath);
                    log_message('info', "[AppVersion] Deleted local file: " . $localPath);
                }

                $AppVersionModel->delete($id);
                return $this->response->setJSON(['result' => 'Data berhasil dihapus', 'error' => '', 'csrf_hash' => csrf_hash()]);
            }

        }
        return $this->response->setJSON(['error' => 'Gagal menghapus data', 'csrf_hash' => csrf_hash()]);
    }

    public function download($id = null)
    {
        if (empty($id)) {
            return redirect()->to(site_url('erp/desk'));
        }

        $version_id = udecode($id);
        $AppVersionModel = new AppVersionModel();
        $record = $AppVersionModel->find($version_id);

        if (!$record) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Versi aplikasi tidak ditemukan.');
        }

        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $user_id = $usession ? $usession['sup_user_id'] : null;

        $request = \Config\Services::request();
        $ip_address = $request->getIPAddress();
        $user_agent = $request->getUserAgent()->getAgentString();

        // Log the download history
        try {
            $db = \Config\Database::connect();
            $db->table('ci_app_downloads')->insert([
                'version_id' => $version_id,
                'user_id' => $user_id,
                'ip_address' => $ip_address,
                'user_agent' => $user_agent,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Failed to log APK download: ' . $e->getMessage());
        }

        return redirect()->to($record['link']);
    }
}
