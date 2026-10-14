<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\AppVersionModel;
use App\Models\AppVersiModel;
use App\Libraries\AppVersi;
use CodeIgniter\API\ResponseTrait;

class App_version extends BaseController
{
    use ResponseTrait;

    /**
     * Satu URL untuk dua kebutuhan:
     *  - mesin (aplikasi Android/curl)  : ?format=json atau Accept: application/json  -> JSON murni, tanpa login
     *  - manusia (browser admin HRIS)   : halaman kelola versi + form ubah + riwayat 10 perubahan
     */
    public function index()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();

        // (1) Permintaan mesin. Sengaja tidak butuh login supaya aplikasi bisa memeriksa versi terbaru.
        if (AppVersi::isMachineRequest($request->getGet(), $request->getHeaderLine('Accept'))) {
            return $this->response
                ->setHeader('Content-Type', 'application/json; charset=utf-8')
                ->setHeader('Cache-Control', 'no-store, max-age=0')
                ->setBody(AppVersi::toJson($this->versiTerbaru()));
        }

        // (2) Halaman admin: wajib login HRIS.
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$user_info || ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff')) {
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
        $data['path_url'] = 'app_versi';
        $data['breadcrumbs'] = 'Manajemen Versi Aplikasi';

        $data['versi_terbaru'] = $this->versiTerbaru();
        $data['riwayat'] = $this->riwayat(10);
        $data['tabel_siap'] = $this->tabelSiap();
        $data['apk_terakhir'] = $this->tautanApkTerakhir();
        $data['bisa_ubah'] = $this->bisaKelola($user_info);
        $data['json_url'] = site_url('erp/app-version') . '?format=json';
        $data['user_info'] = $user_info;

        $data['subview'] = view('erp/telemetry/app_version_manage', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * Simpan versi baru (form di erp/app-version).
     * Setiap simpan menambah satu baris; baris dengan id terbesar = versi aktif/terbaru.
     */
    public function simpan()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if (!$user_info || !$this->bisaKelola($user_info)) {
            return redirect()->to(site_url('erp/desk'))->with('error', lang('Dashboard.xin_error_unauthorized_module'));
        }

        $rules = [
            'versi' => 'required|max_length[20]',
            'build' => 'required|integer',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to(site_url('erp/app-version'))->withInput()
                ->with('error', trim(strip_tags($validation->listErrors())));
        }

        $versi   = trim((string) $this->request->getPost('versi'));
        $build   = (int) $this->request->getPost('build');
        $wajib   = $this->request->getPost('wajib') ? 1 : 0;
        $catatan = (string) $this->request->getPost('catatan');
        $tautan  = trim((string) $this->request->getPost('tautan'));

        if ($build < 1) {
            return redirect()->to(site_url('erp/app-version'))->withInput()
                ->with('error', 'Nomor build harus berupa angka bulat minimal 1.');
        }

        if ($tautan !== '' && !preg_match('~^https?://~i', $tautan)) {
            return redirect()->to(site_url('erp/app-version'))->withInput()
                ->with('error', 'Tautan unduhan harus diawali http:// atau https://');
        }

        // Pastikan tabel baru tersedia (CREATE TABLE IF NOT EXISTS, tidak menyentuh tabel lama).
        if (!$this->tabelSiap() && !$this->buatTabelInternal()) {
            return redirect()->to(site_url('erp/app-version'))->withInput()
                ->with('error', 'Tabel ' . AppVersi::TABLE . ' belum bisa dipakai. Jalankan DDL manual di MySQL terlebih dahulu.');
        }

        $oleh = isset($usession['sup_user_name']) ? trim((string) $usession['sup_user_name']) : '';

        $AppVersiModel = new AppVersiModel();
        $saved = $AppVersiModel->insert([
            'versi'   => $versi,
            'build'   => $build,
            'wajib'   => $wajib,
            'catatan' => $catatan,
            'tautan'  => $tautan,
            'diubah'  => date('Y-m-d H:i:s'),
            'oleh'    => mb_substr($oleh, 0, 80),
        ]);

        if ($saved === false) {
            log_message('error', '[AppVersi] gagal menyimpan versi: ' . json_encode($AppVersiModel->errors()));
            return redirect()->to(site_url('erp/app-version'))->withInput()
                ->with('error', 'Gagal menyimpan versi aplikasi. Silakan coba lagi.');
        }

        return redirect()->to(site_url('erp/app-version'))
            ->with('success', 'Versi aplikasi ' . $versi . ' (build ' . $build . ') berhasil disimpan. Aplikasi Android akan membaca versi ini pada permintaan berikutnya.');
    }

    /** Buat tabel app_versi bila belum ada (amankan dari gagal DDL manual). */
    public function buatTabel()
    {
        $session = \Config\Services::session();

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if (!$user_info || !$this->bisaKelola($user_info)) {
            return redirect()->to(site_url('erp/desk'))->with('error', lang('Dashboard.xin_error_unauthorized_module'));
        }

        if ($this->buatTabelInternal()) {
            return redirect()->to(site_url('erp/app-version'))->with('success', 'Tabel ' . AppVersi::TABLE . ' siap dipakai.');
        }

        return redirect()->to(site_url('erp/app-version'))
            ->with('error', 'Gagal membuat tabel ' . AppVersi::TABLE . '. Jalankan DDL manual di MySQL.');
    }

    /**
     * Halaman lama (unggah APK + daftar APK) — dipindah ke erp/app-version/kelola
     * agar tidak hilang saat erp/app-version kini menampilkan versi aktif + form ubah.
     */
    public function kelola()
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

    /** Baris versi teraktif (id terbesar). Null bila tabel belum ada / masih kosong. */
    private function versiTerbaru(): ?array
    {
        try {
            if (!$this->tabelSiap()) {
                return null;
            }
            $row = (new AppVersiModel())->orderBy('id', 'DESC')->first();
            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            log_message('error', '[AppVersi] gagal membaca versi terbaru: ' . $e->getMessage());
            return null;
        }
    }

    /** Riwayat perubahan terakhir (default 10 baris). */
    private function riwayat(int $limit = 10): array
    {
        try {
            if (!$this->tabelSiap()) {
                return [];
            }
            return (new AppVersiModel())->orderBy('id', 'DESC')->findAll($limit) ?: [];
        } catch (\Throwable $e) {
            log_message('error', '[AppVersi] gagal membaca riwayat: ' . $e->getMessage());
            return [];
        }
    }

    /** Tautan APK terakhir dari tabel lama ci_app_versions (hanya dibaca, sebagai saran isi form). */
    private function tautanApkTerakhir(): array
    {
        try {
            $row = (new AppVersionModel())->orderBy('id', 'DESC')->first();
            return is_array($row) ? $row : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function tabelSiap(): bool
    {
        try {
            return \Config\Database::connect()->tableExists(AppVersi::TABLE);
        } catch (\Throwable $e) {
            log_message('error', '[AppVersi] gagal memeriksa tabel: ' . $e->getMessage());
            return false;
        }
    }

    private function buatTabelInternal(): bool
    {
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists(AppVersi::TABLE)) {
                return true;
            }
            $db->query(AppVersi::ddl());
            return (bool) $db->tableExists(AppVersi::TABLE);
        } catch (\Throwable $e) {
            log_message('error', '[AppVersi] gagal membuat tabel: ' . $e->getMessage());
            return false;
        }
    }

    /** Siapa yang boleh mengubah data versi (company selalu boleh; staff sesuai hak modul aplikasi). */
    private function bisaKelola(array $user_info): bool
    {
        if (($user_info['user_type'] ?? '') === 'company') {
            return true;
        }
        if (($user_info['user_type'] ?? '') !== 'staff') {
            return false;
        }
        $resources = staff_role_resource();
        return in_array('mobile_app1', $resources) || in_array('mobile_app2', $resources);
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
