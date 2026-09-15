<?php

    namespace App\Controllers\Erp;

    use App\Controllers\BaseController;
    use App\Models\UsersModel;
    use App\Models\SystemModel;

    class QuickSend extends BaseController
    {
        // GET /erp/quicksend
        public function index()
        {
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }
            $UsersModel = new UsersModel();
            $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $SystemModel = new SystemModel();
            $sys = $SystemModel->where('setting_id', 1)->first();
            $data = [
                'title'       => 'QuickSend | ' . $sys['application_name'],
                'path_url'    => 'quicksend',
                'breadcrumbs' => 'QuickSend',
            ];
            $data['subview'] = view('erp/quicksend/key_quicksend', $data);
            return view('erp/layout/layout_main', $data);
        }

        // GET /erp/quicksend/manage
        public function manage()
        {
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }
            $UsersModel  = new UsersModel();
            $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $SystemModel = new SystemModel();
            $sys = $SystemModel->where('setting_id', 1)->first();
            $data = [
                'title'       => 'Kelola QuickSend | ' . $sys['application_name'],
                'path_url'    => 'quicksend',
                'breadcrumbs' => 'QuickSend — Kelola',
            ];
            $data['subview'] = view('erp/quicksend/manage_quicksend', $data);
            return view('erp/layout/layout_main', $data);
        }

        // POST /erp/quicksend/save_contact
        public function save_contact()
        {
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $Return   = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

            if ($this->request->getPost('type') === 'add_record') {
                $UsersModel = new UsersModel();
                $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                $company_id = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

                $nama     = $this->request->getPost('nama',     FILTER_SANITIZE_STRING);
                $no_hp    = $this->request->getPost('no_hp',    FILTER_SANITIZE_STRING);
                $greeting = $this->request->getPost('greeting', FILTER_SANITIZE_STRING) ?: 'Halo';
                $icon     = $this->request->getPost('icon_emoji');
                $color    = $this->request->getPost('color',    FILTER_SANITIZE_STRING) ?: '#ff4d6d';

                if (empty($nama) || empty($no_hp)) {
                    $Return['error'] = 'Nama dan No HP wajib diisi.';
                    $this->output($Return); exit;
                }

                $db  = \Config\Database::connect();
                $max = $db->table('ci_qs_contacts')->where('company_id', $company_id)->selectMax('urutan')->get()->getRow();

                $db->table('ci_qs_contacts')->insert([
                    'company_id'  => $company_id,
                    'nama'        => $nama,
                    'no_hp'       => $no_hp,
                    'greeting'    => $greeting,
                    'icon_emoji'  => $icon,
                    'color'       => $color,
                    'is_active'   => 1,
                    'urutan'      => ($max->urutan ?? 0) + 1,
                    'created_at'  => date('Y-m-d H:i:s'),
                ]);

                $Return['result']     = 'Kontak berhasil disimpan.';
                $Return['contact_id'] = $db->insertID();
                $Return['csrf_hash']  = csrf_hash();
                $this->output($Return); exit;
            }

            $Return['error'] = 'Request tidak valid.';
            $this->output($Return); exit;
        }

        // POST /erp/quicksend/update_contact
        public function update_contact()
        {
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $Return   = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

            if ($this->request->getPost('type') === 'edit_record') {
                $id       = (int) $this->request->getPost('contact_id');
                $nama     = $this->request->getPost('nama',     FILTER_SANITIZE_STRING);
                $no_hp    = $this->request->getPost('no_hp',    FILTER_SANITIZE_STRING);
                $greeting = $this->request->getPost('greeting', FILTER_SANITIZE_STRING) ?: 'Halo';
                $icon     = $this->request->getPost('icon_emoji');
                $color    = $this->request->getPost('color',    FILTER_SANITIZE_STRING) ?: '#ff4d6d';

                if (!$id || empty($nama) || empty($no_hp)) {
                    $Return['error'] = 'Data tidak lengkap.';
                    $this->output($Return); exit;
                }

                $template = $this->request->getPost('msg_template') ?? '';
                \Config\Database::connect()->table('ci_qs_contacts')
                    ->where('id', $id)
                    ->update(['nama' => $nama, 'no_hp' => $no_hp, 'greeting' => $greeting,
                              'icon_emoji' => $icon, 'color' => $color, 'msg_template' => $template]);

                $Return['result']    = 'Kontak diperbarui.';
                $Return['csrf_hash'] = csrf_hash();
                $this->output($Return); exit;
            }

            $Return['error'] = 'Request tidak valid.';
            $this->output($Return); exit;
        }

        // POST /erp/quicksend/save_item
        public function save_item()
        {
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $Return   = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

            if ($this->request->getPost('type') === 'add_record') {
                $contact_id = (int) $this->request->getPost('contact_id');
                $nama_item  = $this->request->getPost('nama_item', FILTER_SANITIZE_STRING);
                $satuan     = $this->request->getPost('satuan',    FILTER_SANITIZE_STRING);

                if (!$contact_id || empty($nama_item)) {
                    $Return['error'] = 'Data tidak lengkap.';
                    $this->output($Return); exit;
                }

                $db  = \Config\Database::connect();
                $max = $db->table('ci_qs_items')->where('contact_id', $contact_id)->selectMax('urutan')->get()->getRow();

                $db->table('ci_qs_items')->insert([
                    'contact_id' => $contact_id,
                    'nama_item'  => $nama_item,
                    'satuan'     => $satuan,
                    'urutan'     => ($max->urutan ?? 0) + 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                $Return['result']    = 'Item ditambahkan.';
                $Return['item_id']   = $db->insertID();
                $Return['csrf_hash'] = csrf_hash();
                $this->output($Return); exit;
            }

            $Return['error'] = 'Request tidak valid.';
            $this->output($Return); exit;
        }

        // POST /erp/quicksend/update_item
        public function update_item()
        {
            $session  = \Config\Services::session();
            $Return   = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

            if ($this->request->getPost('type') === 'edit_record') {
                $id        = (int) $this->request->getPost('item_id');
                $nama_item = $this->request->getPost('nama_item', FILTER_SANITIZE_STRING);
                $satuan    = $this->request->getPost('satuan',    FILTER_SANITIZE_STRING);

                if (!$id || empty($nama_item)) {
                    $Return['error'] = 'Data tidak lengkap.';
                    $this->output($Return); exit;
                }

                \Config\Database::connect()->table('ci_qs_items')
                    ->where('id', $id)
                    ->update(['nama_item' => $nama_item, 'satuan' => $satuan]);

                $Return['result']    = 'Item diperbarui.';
                $Return['csrf_hash'] = csrf_hash();
                $this->output($Return); exit;
            }

            $Return['error'] = 'Request tidak valid.';
            $this->output($Return); exit;
        }

        // POST /erp/quicksend/delete_item
        public function delete_item()
        {
            $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            if ($this->request->getPost('type') === 'delete_record') {
                $id = (int) $this->request->getPost('item_id');
                if ($id) {
                    \Config\Database::connect()->table('ci_qs_items')->where('id', $id)->delete();
                    $Return['result'] = 'Item dihapus.';
                } else {
                    $Return['error'] = 'ID tidak valid.';
                }
                $Return['csrf_hash'] = csrf_hash();
                $this->output($Return); exit;
            }
            $Return['error'] = 'Request tidak valid.';
            $this->output($Return); exit;
        }

        // POST /erp/quicksend/delete_contact
        public function delete_contact()
        {
            $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            if ($this->request->getPost('type') === 'delete_record') {
                $id = (int) $this->request->getPost('contact_id');
                if ($id) {
                    $db = \Config\Database::connect();
                    $db->table('ci_qs_items')->where('contact_id', $id)->delete();
                    $db->table('ci_qs_contacts')->where('id', $id)->delete();
                    $Return['result'] = 'Kontak dihapus.';
                } else {
                    $Return['error'] = 'ID tidak valid.';
                }
                $Return['csrf_hash'] = csrf_hash();
                $this->output($Return); exit;
            }
            $Return['error'] = 'Request tidak valid.';
            $this->output($Return); exit;
        }

    // POST /erp/quicksend/reset_greeting — reset greeting to 'Halo' after template migration
    public function reset_greeting()
    {
        $contact_id = (int)($this->request->getPost('contact_id') ?? 0);
        if ($contact_id) {
            \Config\Database::connect()->table('ci_qs_contacts')
                ->where('id', $contact_id)
                ->update(['greeting' => 'Halo']);
        }
        return $this->response->setJSON(['success' => true]);
    }

    // POST /erp/quicksend/save_template
    // Token sederhana buat endpoint yang dipanggil dari app /task/ terpisah
    // (tidak ikut sesi login HRIS, jadi tidak bisa pakai filter checklogin)
    private const QS_EXTERNAL_TOKEN = 'isn-quicksend-2026';

    private function _checkExternalToken(): bool
    {
        $token = $this->request->getPost('token') ?? '';
        return $token === self::QS_EXTERNAL_TOKEN;
    }

    public function save_template()
    {
        if (!$this->_checkExternalToken()) {
            return $this->response->setJSON(['success' => false, 'error' => 'Token tidak valid.']);
        }

        $contact_id = (int)($this->request->getPost('contact_id') ?? 0);
        $template   = $this->request->getPost('template') ?? '';

        if ($contact_id) {
            \Config\Database::connect()->table('ci_qs_contacts')
                ->where('id', $contact_id)
                ->update(['msg_template' => $template]);
            return $this->response->setJSON(['success' => true, 'csrf_hash' => csrf_hash()]);
        }
        return $this->response->setJSON(['success' => false, 'csrf_hash' => csrf_hash()]);
    }

    // POST /erp/quicksend/send_wa — kirim pesan via Wablas
    public function send_wa()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        if (!$this->_checkExternalToken()) {
            $Return['error'] = 'Token tidak valid.';
            $this->output($Return); exit;
        }

        $contact_id = (int) $this->request->getPost('contact_id');
        $phone      = trim($this->request->getPost('phone')   ?? '');
        $pesan      = trim($this->request->getPost('pesan')   ?? '');

        if (!$phone || !$pesan) {
            $Return['error'] = 'Phone dan pesan wajib.';
            $this->output($Return); exit;
        }

        $result = $this->_sendWablas($phone, $pesan);

        if ($result === true) {
            // Log to history — staff_id 0 karena dipanggil dari app /task/ eksternal (tanpa sesi login HRIS)
            if ($contact_id) {
                \Config\Database::connect()->table('ci_qs_history')->insert([
                    'contact_id' => $contact_id,
                    'staff_id'   => 0,
                    'pesan'      => $pesan,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $Return['result'] = 'Pesan terkirim via WhatsApp!';
        } else {
            $Return['error'] = $result; // error message from wablas
        }

        $Return['csrf_hash'] = csrf_hash();
        $this->output($Return); exit;
    }

    private function _sendWablas(string $phone, string $message): bool|string
    {
        // Load config from bot_config.json (same as BotWA controller)
        $configPath = FCPATH . '../../bot/bot_config.json';
        $cfg = [];
        if (file_exists($configPath)) {
            $cfg = json_decode(file_get_contents($configPath), true) ?? [];
        }

        $token = trim($cfg['wablas_token'] ?? '');
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/') . '/api/send-message';

        if (empty($token)) {
            return 'Token Wablas belum diset. Atur di menu Bot WA.';
        }

        // Format phone
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 2) !== '62') {
            $phone = '62' . ltrim($phone, '0');
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['phone' => $phone, 'message' => $message]),
            CURLOPT_HTTPHEADER     => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4, // paksa IPv4 — server ini juga punya IPv6 yang belum di-whitelist Wablas
        ]);

        $result    = curl_exec($curl);
        $err       = curl_error($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($err)           return 'CURL Error: ' . $err;
        if ($http_code != 200) return 'Wablas Error ' . $http_code . ': ' . $result;

        $json = json_decode($result, true);
        if (!empty($json['status']) && $json['status'] === false) {
            return 'Wablas: ' . ($json['message'] ?? 'Gagal kirim');
        }

        return true;
    }

    // POST /erp/quicksend/log
        public function log()
        {
            $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $contact_id = (int) $this->request->getPost('contact_id');
            $pesan      = $this->request->getPost('pesan', FILTER_SANITIZE_STRING);
            if ($contact_id && $pesan) {
                \Config\Database::connect()->table('ci_qs_history')->insert([
                    'contact_id' => $contact_id,
                    'staff_id'   => (int) $usession['sup_user_id'],
                    'pesan'      => $pesan,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $Return['result']    = 'OK';
            $Return['csrf_hash'] = csrf_hash();
            $this->output($Return); exit;
        }
    }
