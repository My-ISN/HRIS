<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\DataPenyewaPerusahaanModel;
use App\Models\MasLaptopModel;
use App\Models\SystemModel;
use App\Models\UsersModel;

class RentPlan extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
        }

        $DataPenyewaPerusahaanModel = new DataPenyewaPerusahaanModel();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $MasLaptopModel = new MasLaptopModel();

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $data['all_laptops'] = $MasLaptopModel->findAll();

        $data['title'] = lang('Inventory.xin_rent_plan');
        $data['breadcrumbs'] = lang('Inventory.xin_rent_plan');
        $data['path_url'] = 'rent_plan';

        $data['get_data'] = $DataPenyewaPerusahaanModel->orderBy('id', 'DESC')->findAll();

        $data['subview'] = view('erp/rent_plan/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function rent_plan_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
        }

        $DataPenyewaPerusahaanModel = new DataPenyewaPerusahaanModel();
        $get_data = $DataPenyewaPerusahaanModel->orderBy('id', 'DESC')->findAll();
        $data = array();

        foreach ($get_data as $r) {
            $view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view') . '"><a href="' . site_url('erp/rent-plan/detail/' . $r['id']) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-eye"></i></button></a></span>';
            $delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['id']) . '"><i class="feather icon-trash-2"></i></button></span>';

            $combhr = $view . $delete;

            $ititle = '
                ' . $r['id_customer'] . '
                <div class="overlay-edit">
                    ' . $combhr . '
                </div>
            ';

            $data[] = array(
                $ititle,
                $r['nama_instansi'],
                $r['nama_penanggung_jawab'],
                $r['no_telpon'],
                $r['jumlah_unit'],
                $r['kode_laptop'],
                $r['tanggal_sewa'],
                $r['tanggal_selesai'],
                $r['status'] == 'selesai' ? '<span class="badge badge-light-success">' . lang('Inventory.xin_status_completed') . '</span>' : '<span class="badge badge-light-warning">' . $r['status'] . '</span>'
            );
        }

        $output = array(
            "data" => $data
        );
        $this->output($output);
    }

    public function add_rent_plan()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        if ($request->getPost('type') === 'add_record') {
            try {
                $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
                $Return['csrf_hash'] = csrf_hash();

                // set rules
                $rules = [
                    'nama_instansi' => 'required',
                    'NIK' => 'required',
                    'no_telpon' => 'required',
                    'tanggal_sewa' => 'required',
                    'lama_sewa' => 'required|numeric',
                ];

                if (!$this->validate($rules)) {
                    $Return['error'] = lang('Main.xin_error_field_text');
                } else {
                    $nama_instansi = $request->getPost('nama_instansi');
                    $NIK = $request->getPost('NIK');
                    $no_telpon = $request->getPost('no_telpon');
                    $tanggal_sewa = $request->getPost('tanggal_sewa');
                    $lama_sewa = $request->getPost('lama_sewa');

                    // Calculate tanggal_selesai
                    $tanggal_selesai = date('Y-m-d', strtotime($tanggal_sewa . ' + ' . $lama_sewa . ' days'));

                    // Combine address
                    $provinsi = $request->getPost('provinsi');
                    $kabupaten = $request->getPost('kabupaten');
                    $kecamatan = $request->getPost('kecamatan');
                    $desa = $request->getPost('desa');
                    $alamat_detail = $request->getPost('alamat_instansi');

                    $full_address = $alamat_detail;
                    if ($desa || $kecamatan || $kabupaten || $provinsi) {
                        $full_address .= "\n" . implode(', ', array_filter([$desa, $kecamatan, $kabupaten, $provinsi]));
                    }

                    // Jaminan
                    $jaminan = $request->getPost('jaminan');
                    $jaminan_str = '';
                    $gambar = '';
                    $jaminan2 = '';
                    $jaminan3 = '';

                    if ($jaminan && is_array($jaminan)) {
                        if (count($jaminan) != 3) {
                            $Return['error'] = 'Anda harus memilih tepat 3 jaminan.';
                            $this->output($Return);
                        }
                        $jaminan_str = implode(',', $jaminan);

                        $file_fields = ['gambar', 'jaminan2', 'jaminan3'];
                        $field_index = 0;

                        foreach ($jaminan as $val) {
                            if ($field_index > 2) break;

                            $safeVal = strtolower(preg_replace('/\s+/', '_', $val));
                            $fileinput_name = 'file_jaminan_' . $safeVal;

                            $file = $request->getFile($fileinput_name);
                            if ($file !== null && $file->isValid() && !$file->hasMoved()) {
                                $newName = $file->getRandomName();
                                $file->move(FCPATH . 'uploads/penyewa', $newName);

                                $db_field = $file_fields[$field_index];
                                $$db_field = $newName;
                            }
                            $field_index++;
                        }
                    }

                    // Build ID customer: USR + next number
                    $DataPenyewaPerusahaanModel = new DataPenyewaPerusahaanModel();
                    $lastRow = $DataPenyewaPerusahaanModel->orderBy('id', 'DESC')->first();
                    $nextNum = 1;
                    if ($lastRow && isset($lastRow['id_customer'])) {
                        preg_match('/\d+/', $lastRow['id_customer'], $m);
                        $nextNum = isset($m[0]) ? ((int)$m[0] + 1) : mt_rand(100, 999);
                    }
                    $id_customer = 'USR' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

                    $data = [
                        'id_customer' => $id_customer,
                        'nama_instansi' => $nama_instansi,
                        'NIK' => $NIK,
                        'alamat_instansi' => $full_address ?: '',
                        'nama_penanggung_jawab' => $nama_instansi,
                        'no_telpon' => $no_telpon,
                        'jumlah_unit' => $request->getPost('jumlah_unit') ?: '1',
                        'kode_laptop' => $request->getPost('kode_laptop') ?: '',
                        'kode_kelengkapan' => '',
                        'keperluan' => $request->getPost('keperluan') ?: '',
                        'tanggal_sewa' => $tanggal_sewa,
                        'tanggal_selesai' => $tanggal_selesai,
                        'tanggal_kirim' => '',
                        'kelengkapan' => '',
                        'harga_sewa' => 0,
                        'jaminan' => $jaminan_str,
                        'foto_PO' => '',
                        'foto_identitas' => '',
                        'foto_NPWP_instansi' => '',
                        'tau_dari' => $request->getPost('tau_dari') ?: '',
                        'lama_sewa' => (int)$lama_sewa,
                        'status' => $request->getPost('status') ?: 'pending',
                        'jenis' => 'Pribadi',
                        'rak' => (function() {
                            try {
                                $db = \Config\Database::connect();
                                $rakRows = $db->table('ci_rak_dokumen')->where('company_id', 2)->get()->getResultArray();
                                if (!empty($rakRows)) {
                                    $randomRak = $rakRows[array_rand($rakRows)];
                                    return (int)($randomRak['rak_id'] ?? 0);
                                }
                            } catch (\Throwable $e) {}
                            return 0;
                        })(),
                        'selisih' => '',
                        'lokasi' => '',
                        'gambar' => $gambar,
                        'jaminan2' => $jaminan2,
                        'jaminan3' => $jaminan3,
                    ];

                    $result = $DataPenyewaPerusahaanModel->insert($data);
                    if ($result == TRUE) {
                        $Return['result'] = lang('Inventory.xin_success_rent_plan_added');
                        $inserted_id = $DataPenyewaPerusahaanModel->insertID();
                        log_user_action('Add Data Penyewa', 'ci_rentals', $inserted_id, 'Menambahkan data penyewa baru: ' . ($data['nama'] ?? 'Unknown'));
                    } else {
                        $dbError = $DataPenyewaPerusahaanModel->db->error();
                        $msg = lang('Main.xin_error_msg');
                        if (!empty($dbError['message'])) {
                            $msg .= ' DB Error: ' . $dbError['message'];
                        }
                        $Return['error'] = $msg;
                    }
                }
                $this->output($Return);
            } catch (\Throwable $e) {
                $Return = array('result' => '', 'error' => 'Exception: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ':' . $e->getLine(), 'csrf_hash' => csrf_hash());
                $this->output($Return);
            }
        } else {
            return redirect()->to(site_url('erp/rent-plan'));
        }
    }

    public function edit_rent_plan()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        if ($request->getPost('type') === 'edit_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();
            $id = udecode($request->getPost('token'));

            // set rules
            $rules = [
                'nama_instansi' => 'required',
                'NIK' => 'required',
                'no_telpon' => 'required',
                'tanggal_sewa' => 'required',
                'lama_sewa' => 'required|numeric',
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = lang('Main.xin_error_field_text');
            } else {
                $nama_instansi = $request->getPost('nama_instansi');
                $NIK = $request->getPost('NIK');
                $no_telpon = $request->getPost('no_telpon');
                $tanggal_sewa = $request->getPost('tanggal_sewa');
                $lama_sewa = $request->getPost('lama_sewa');

                // New status fields
                $status_pembayaran = $request->getPost('status_pembayaran');
                $status_denda = $request->getPost('status_denda');
                $status_approve = $request->getPost('status_approve');

                // Calculate tanggal_selesai
                $tanggal_selesai = date('Y-m-d', strtotime($tanggal_sewa . ' + ' . $lama_sewa . ' days'));

                // Combine address (in case they were filled)
                $provinsi = $request->getPost('provinsi');
                $kabupaten = $request->getPost('kabupaten');
                $kecamatan = $request->getPost('kecamatan');
                $desa = $request->getPost('desa');
                $alamat_detail = $request->getPost('alamat_instansi');

                $full_address = $alamat_detail;
                if ($desa || $kecamatan || $kabupaten || $provinsi) {
                    $extra_addr = implode(', ', array_filter([$desa, $kecamatan, $kabupaten, $provinsi]));
                    if ($extra_addr) {
                        $full_address .= "\n" . $extra_addr;
                    }
                }

                $DataPenyewaPerusahaanModel = new \App\Models\DataPenyewaPerusahaanModel();
                $current = $DataPenyewaPerusahaanModel->find($id);

                // Jaminan
                $jaminan = $request->getPost('jaminan');

                $gambar = $current['gambar'];
                $jaminan2 = $current['jaminan2'];
                $jaminan3 = $current['jaminan3'];

                // Preserve existing jaminan if not sent (e.g. status-only update)
                if ($jaminan && is_array($jaminan)) {
                    if (count($jaminan) != 3) {
                        $Return['error'] = 'Anda harus memilih tepat 3 jaminan.';
                        $this->output($Return);
                    }
                    $jaminan_str = implode(',', $jaminan);

                    $file_fields = ['gambar', 'jaminan2', 'jaminan3'];
                    $field_index = 0;

                    foreach ($jaminan as $val) {
                        if ($field_index > 2) break;

                        $safeVal = strtolower(preg_replace('/\s+/', '_', $val));
                        $fileinput_name = 'file_jaminan_' . $safeVal;

                        $file = $request->getFile($fileinput_name);
                        if ($file !== null && $file->isValid() && !$file->hasMoved()) {
                            $newName = $file->getRandomName();
                            $file->move(FCPATH . 'uploads/penyewa', $newName);

                            $db_field = $file_fields[$field_index];
                            $$db_field = $newName;
                        }
                        $field_index++;
                    }
                } else {
                    $jaminan_str = $current['jaminan'] ?? '';
                }

                // Build lokasi from parts (keep existing if not sent)
                $lokasi_parts = array_filter([$provinsi, $kabupaten, $kecamatan, $desa]);
                $lokasi = !empty($lokasi_parts) ? implode(', ', $lokasi_parts) : ($current['lokasi'] ?? '');

                $data = [
                    'nama_instansi' => $nama_instansi,
                    'NIK' => $NIK,
                    'alamat_instansi' => $full_address ?: ($current['alamat_instansi'] ?? ''),
                    'no_telpon' => $no_telpon,
                    'tau_dari' => $request->getPost('tau_dari') ?: ($current['tau_dari'] ?? ''),
                    'keperluan' => $request->getPost('keperluan') ?: ($current['keperluan'] ?? ''),
                    'tanggal_sewa' => $tanggal_sewa,
                    'lama_sewa' => (int)$lama_sewa,
                    'tanggal_selesai' => $tanggal_selesai,
                    'jaminan' => $jaminan_str,
                    'kode_laptop' => $request->getPost('kode_laptop') ?: ($current['kode_laptop'] ?? ''),
                    'jumlah_unit' => $request->getPost('jumlah_unit') ?: ($current['jumlah_unit'] ?? '1'),
                    'status' => $request->getPost('status') ?: ($current['status'] ?? 'pending'),
                    'status_pembayaran' => $status_pembayaran ?: ($current['status_pembayaran'] ?? 'belum_lunas'),
                    'status_denda' => $status_denda ?: ($current['status_denda'] ?? 'tidak_ada'),
                    'status_approve' => $status_approve ?: ($current['status_approve'] ?? 'pending'),
                    'lokasi' => $lokasi,
                    'gambar' => $gambar,
                    'jaminan2' => $jaminan2,
                    'jaminan3' => $jaminan3,
                    'rak' => $request->getPost('rak') !== null ? (int)$request->getPost('rak') : ($current['rak'] ?? 0),
                ];

                $result = $DataPenyewaPerusahaanModel->update($id, $data);
                if ($result == TRUE) {
                    $Return['result'] = lang('Inventory.xin_success_rent_plan_updated');
                    $nama_penyewa = $data['nama'] ?? ($current['nama'] ?? 'Unknown');
                    log_user_action('Update Data Penyewa', 'ci_rentals', $id, 'Mengubah data penyewa untuk: ' . $nama_penyewa);
                } else {
                    $dbError = $DataPenyewaPerusahaanModel->db->error();
                    $msg = lang('Main.xin_error_msg');
                    if (!empty($dbError['message'])) {
                        $msg .= ' DB Error: ' . $dbError['message'];
                    }
                    $Return['error'] = $msg;
                }
            }
            $this->output($Return);
        }
    }

    public function delete_rent_plan()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        if ($request->getPost('type') == 'delete_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();
            try {
                $id = udecode($request->getPost('_token'));
                if (empty($id)) {
                    $Return['error'] = 'Invalid ID or token mismatch.';
                } else {
                    $DataPenyewaPerusahaanModel = new DataPenyewaPerusahaanModel();
                    $result = $DataPenyewaPerusahaanModel->delete($id);
                    if ($result == TRUE) {
                        $Return['result'] = lang('Inventory.xin_success_rent_plan_deleted');
                        log_user_action('Delete Data Penyewa', 'ci_rentals', $id, 'Menghapus data penyewa dengan ID: ' . $id);
                    } else {
                        $Return['error'] = lang('Main.xin_error_msg');
                    }
                }
            } catch (\Exception $e) {
                $Return['error'] = $e->getMessage();
            }
            $this->output($Return);
        }
    }

    public function read_rent_plan()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $id = $request->getGet('field_id');
        $data = [
            'field_id' => $id,
        ];
        if ($session->has('sup_username')) {
            return view('erp/rent_plan/dialog_rent_plan', $data);
        } else {
            return redirect()->to(site_url('erp/login'));
        }
    }

    public function detail($id)
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
        }

        $DataPenyewaPerusahaanModel = new DataPenyewaPerusahaanModel();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $MasLaptopModel = new MasLaptopModel();

        $result = $DataPenyewaPerusahaanModel->find($id);
        if (!$result) {
            return redirect()->back()->with('error', 'Data not found');
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $data['title'] = 'Detail Rent Plan - ' . $result['nama_instansi'];
        $data['all_laptops'] = $MasLaptopModel->findAll();
        $data['breadcrumbs'] = 'Detail Rent Plan';
        $data['path_url'] = 'rent_plan';
        $data['result'] = $result;

        // Auto Progress Calculation
        $tgl_sewa = strtotime($result['tanggal_sewa']);
        $today = strtotime(date('Y-m-d'));
        $diff = $today - $tgl_sewa;
        $progress_day = floor($diff / (60 * 60 * 24)) + 1;

        if ($progress_day < 0) $progress_day = 0;
        if ($progress_day > $result['lama_sewa']) $progress_day = $result['lama_sewa'];

        $data['progress_day'] = $progress_day;

        // Ambil info rak dokumen
        $db = \Config\Database::connect();
        $rakInfo = null;
        try {
            $rakIdVal = (int)($result['rak'] ?? 0);
            if ($rakIdVal > 0) {
                $rakInfo = $db->table('ci_rak_dokumen')
                    ->where('rak_id', $rakIdVal)
                    ->get()->getRowArray();
            }
        } catch (\Throwable $e) {}
        $data['rak_info'] = $rakInfo;

        $data['subview'] = view('erp/rent_plan/detail', $data);
        return view('erp/layout/layout_main', $data);
    }
}
