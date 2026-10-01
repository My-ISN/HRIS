<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\StaffdetailsModel;
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\ShiftModel;
use App\Models\BonusIndicatorModel;
use App\Models\BonusPointRateModel;
use App\Models\BonusMonthlyRecordModel;
use App\Models\BonusYearlyPaymentModel;

class Bonus extends BaseController
{
    private function ensure_schema()
    {
        $db = \Config\Database::connect();
        if (!$db->fieldExists('staff_id', 'ci_bonus_indicators')) {
            $db->query("ALTER TABLE `ci_bonus_indicators` ADD COLUMN `staff_id` INT(11) NULL DEFAULT NULL AFTER `designation_id`");
        }
        // Lebarkan designation_id supaya bisa menyimpan JSON array (multi-designation),
        // bukan cuma 1 nilai INT seperti sebelumnya. Aman dijalankan berkali-kali.
        $col = $db->query("SHOW COLUMNS FROM `ci_bonus_indicators` LIKE 'designation_id'")->getRowArray();
        if ($col && stripos($col['Type'], 'varchar') === false && stripos($col['Type'], 'text') === false) {
            $db->query("ALTER TABLE `ci_bonus_indicators` MODIFY COLUMN `designation_id` VARCHAR(255) NULL DEFAULT NULL");
        }
    }

    // Decode designation_id secara aman - mendukung DUA format sekaligus:
    // format LAMA (1 angka tunggal, misal "7") dan format BARU (JSON array, misal "[3,7]").
    // Ini penting supaya indikator lama yang belum di-edit-ulang tidak bikin error/hilang.
    private function decode_designation_ids($raw)
    {
        if (empty($raw)) return [];
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) return array_map('intval', $decoded);
        if (is_numeric($decoded)) return [(int)$decoded];
        if (is_numeric($raw)) return [(int)$raw];
        return [];
    }

    private function get_company_context()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return null;
        }
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$user_info) {
            return null;
        }
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        return [
            'user_id'    => $usession['sup_user_id'],
            'company_id' => $company_id,
            'user_type'  => $user_info['user_type'],
            'user_info'  => $user_info,
        ];
    }

    private function check_access($ctx)
    {
        // Admin perusahaan & Super Admin selalu boleh akses.
        if ($ctx['user_type'] == 'company') return true;
        if ($ctx['user_type'] == 'staff' && $ctx['user_info']['user_role_id'] == 1) return true;
        $res = staff_role_resource();
        return (
            in_array('bonus1', $res) ||
            in_array('hr_bonus', $res) ||
            in_array('bonus_indicators', $res) ||
            in_array('bonus_monthly', $res) ||
            in_array('bonus_yearly', $res)
        );
    }


    // =====================================================================
    // MASTER INDIKATOR
    // =====================================================================

    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ctx = $this->get_company_context();
        if (!$ctx || !$this->check_access($ctx)) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        $this->ensure_schema();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $DepartmentModel = new DepartmentModel();
        $data['departments'] = $DepartmentModel->where('company_id', $ctx['company_id'])->findAll();

        // Semua designation milik company ini, nanti difilter per-department di sisi JS
        $DesignationModel = new DesignationModel();
        $data['designations'] = $DesignationModel->where('company_id', $ctx['company_id'])->findAll();

        // Semua staff aktif milik company ini untuk opsi target kustom per individu staff
        $db = \Config\Database::connect();
        $data['staff_list'] = $db->table('ci_erp_users')
            ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users_details.department_id, ci_erp_users_details.designation_id')
            ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id', 'left')
            ->where('ci_erp_users.company_id', $ctx['company_id'])
            ->where('ci_erp_users.user_type', 'staff')
            ->where('ci_erp_users.is_active', 1)
            ->orderBy('ci_erp_users.first_name', 'ASC')
            ->get()->getResultArray();

        $data['title'] = lang('Bonus.xin_bonus_indicator') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'bonus';
        $data['breadcrumbs'] = lang('Bonus.xin_bonus_indicator');

        $data['subview'] = view('erp/bonus/erp_bonus_indicator', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function indicator_list()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) return redirect()->to(site_url('erp/login'));
        $this->ensure_schema();

        $BonusIndicatorModel = new BonusIndicatorModel();
        $rows = $BonusIndicatorModel->select('ci_bonus_indicators.*, ci_departments.department_name, ci_erp_users.first_name, ci_erp_users.last_name')
            ->join('ci_departments', 'ci_departments.department_id = ci_bonus_indicators.department_id', 'left')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_bonus_indicators.staff_id', 'left')
            ->where('ci_bonus_indicators.company_id', $ctx['company_id'])
            ->orderBy('ci_departments.department_name', 'ASC')
            ->orderBy('ci_bonus_indicators.indicator_id', 'ASC')
            ->findAll();

        // designation_id sekarang JSON array (multi-designation) - ambil semua nama sekaligus
        $DesignationModel = new DesignationModel();
        $all_designations = $DesignationModel->where('company_id', $ctx['company_id'])->findAll();
        $designation_name_by_id = array_column($all_designations, 'designation_name', 'designation_id');

        $source_labels = [
            'manual'         => '<span class="badge badge-light-secondary"><i class="feather icon-edit-1 mr-1"></i>' . lang('Bonus.xin_source_manual') . '</span>',
            'attendance'     => '<span class="badge badge-light-info"><i class="feather icon-clock mr-1"></i>' . lang('Bonus.xin_source_attendance') . '</span>',
            'crm_followup'   => '<span class="badge badge-light-warning"><i class="feather icon-trending-up mr-1"></i>' . lang('Bonus.xin_source_crm_followup') . '</span>',
            'task'           => '<span class="badge badge-light-primary"><i class="feather icon-check-square mr-1"></i>' . lang('Bonus.xin_source_task') . '</span>',
            'kurir_delivery' => '<span class="badge badge-light-success"><i class="feather icon-truck mr-1"></i>' . lang('Bonus.xin_source_kurir_delivery') . '</span>',
            'creative_ideas' => '<span class="badge badge-light-purple"><i class="feather icon-zap mr-1"></i>' . lang('Bonus.xin_source_creative_ideas') . '</span>',
            'todo_list'      => '<span class="badge badge-light-info"><i class="feather icon-check-square mr-1"></i>' . lang('Bonus.xin_source_todo_list') . '</span>',
            'performance_appraisal' => '<span class="badge badge-light-warning"><i class="feather icon-award mr-1"></i>' . lang('Bonus.xin_source_performance_appraisal') . '</span>',
        ];

        $data = array();
        foreach ($rows as $r) {
            $status_badge = $r['is_active']
                ? '<span class="badge badge-light-success font-weight-bold"><i class="feather icon-check mr-1"></i>' . lang('Main.xin_active') . '</span>'
                : '<span class="badge badge-light-danger font-weight-bold"><i class="feather icon-x mr-1"></i>' . lang('Main.xin_inactive') . '</span>';

            $action = '<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary edit-indicator"
                data-id="' . uencode($r['indicator_id']) . '"
                data-department_id="' . $r['department_id'] . '"
                data-designation_id="' . ($r['designation_id'] ?? '') . '"
                data-staff_id="' . ($r['staff_id'] ?? '') . '"
                data-indicator_name="' . htmlspecialchars($r['indicator_name'], ENT_QUOTES) . '"
                data-description="' . htmlspecialchars($r['description'], ENT_QUOTES) . '"
                data-source_type="' . $r['source_type'] . '"
                data-attendance_mode="' . $r['attendance_mode'] . '"
                data-target_value="' . $r['target_value'] . '"
                data-unit="' . htmlspecialchars($r['unit'], ENT_QUOTES) . '"
                data-weight="' . $r['weight'] . '"
                data-is_active="' . $r['is_active'] . '"
                data-toggle="modal" data-target="#indicator-modal"><i class="feather icon-edit"></i></button></span> ';
            $action .= '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger delete-indicator" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['indicator_id']) . '"><i class="feather icon-trash-2"></i></button></span>';

            $dept_designation = $r['department_name'] ?? '-';
            $desig_ids_decoded = $this->decode_designation_ids($r['designation_id'] ?? null);
            if (!empty($desig_ids_decoded)) {
                $desig_names = [];
                foreach ($desig_ids_decoded as $did) {
                    if (!empty($designation_name_by_id[$did])) $desig_names[] = $designation_name_by_id[$did];
                }
                if (!empty($desig_names)) {
                    $dept_designation .= '<br><small class="text-muted">' . htmlspecialchars(implode(', ', $desig_names), ENT_QUOTES) . '</small>';
                }
            }
            if (!empty($r['staff_id'])) {
                $staff_name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                $dept_designation .= '<br><span class="badge badge-light-info"><i class="feather icon-user mr-1"></i>Khusus: ' . htmlspecialchars($staff_name ?: ('Staff #' . $r['staff_id']), ENT_QUOTES) . '</span>';
            }

            $target_display = rtrim(rtrim(number_format((float)$r['target_value'], 2, '.', ''), '0'), '.');

            $data[] = array(
                $dept_designation,
                '<b>' . $r['indicator_name'] . '</b>' . ($r['description'] ? '<br><small class="text-muted">' . $r['description'] . '</small>' : ''),
                $source_labels[$r['source_type']] ?? $r['source_type'],
                $target_display . ' ' . $r['unit'],
                $r['weight'],
                $status_badge,
                $action
            );
        }

        echo json_encode(array('data' => $data));
        exit();
    }

    public function save_indicator()
    {
        $ctx = $this->get_company_context();
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if (!$ctx || !$this->check_access($ctx)) {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            $this->output($Return);
            exit;
        }
        $this->ensure_schema();

        $indicator_id = udecode($this->request->getPost('indicator_id'));
        $desigArr = $this->request->getPost('designation_id') ?? [];
        if (!is_array($desigArr)) $desigArr = [$desigArr];
        $desigArr = array_filter(array_map('intval', $desigArr));
        $designation_id_json = !empty($desigArr) ? json_encode(array_values($desigArr)) : null; // kosong = berlaku semua jabatan

        $data = [
            'company_id'       => $ctx['company_id'],
            'department_id'    => $this->request->getPost('department_id'),
            'designation_id'   => $designation_id_json,
            'staff_id'         => $this->request->getPost('staff_id') ?: null,       // kosong = berlaku semua staff di jabatan
            'indicator_name'   => $this->request->getPost('indicator_name'),
            'description'      => $this->request->getPost('description'),
            'source_type'      => $this->request->getPost('source_type'),
            'attendance_mode'  => $this->request->getPost('attendance_mode') ?: null,
            'target_value'     => $this->request->getPost('target_value'),
            'unit'             => $this->request->getPost('unit'),
            'weight'           => $this->request->getPost('weight'),
            'is_active'        => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $BonusIndicatorModel = new BonusIndicatorModel();

        if ($indicator_id) {
            $result = $BonusIndicatorModel->update($indicator_id, $data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $result = $BonusIndicatorModel->insert($data);
        }

        if ($result) {
            $Return['result'] = lang('Bonus.xin_indicator_saved');
        } else {
            $Return['error'] = implode(', ', $BonusIndicatorModel->errors()) ?: lang('Main.xin_error_msg');
        }
        $this->output($Return);
    }

    public function delete_indicator()
    {
        $ctx = $this->get_company_context();
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if (!$ctx || !$this->check_access($ctx)) {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            $this->output($Return);
            exit;
        }
        $pk_id = udecode($this->request->getPost('_token'));
        $BonusIndicatorModel = new BonusIndicatorModel();
        $result = $BonusIndicatorModel->delete($pk_id);
        if ($result) {
            $Return['result'] = lang('Bonus.xin_indicator_deleted');
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }
        $this->output($Return);
    }

    public function save_point_rate()
    {
        $ctx = $this->get_company_context();
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if (!$ctx || !$this->check_access($ctx)) {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            $this->output($Return);
            exit;
        }

        $department_id = $this->request->getPost('department_id');
        $bonus_year = $this->request->getPost('bonus_year');
        $point_rate = $this->request->getPost('point_rate');

        $BonusPointRateModel = new BonusPointRateModel();
        $existing = $BonusPointRateModel->where('company_id', $ctx['company_id'])
            ->where('department_id', $department_id)
            ->where('bonus_year', $bonus_year)
            ->first();

        if ($existing) {
            $result = $BonusPointRateModel->update($existing['rate_id'], [
                'point_rate' => $point_rate,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        } else {
            $result = $BonusPointRateModel->insert([
                'company_id'    => $ctx['company_id'],
                'department_id' => $department_id,
                'bonus_year'    => $bonus_year,
                'point_rate'    => $point_rate,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        if ($result) {
            $Return['result'] = lang('Bonus.xin_rate_saved');
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }
        $this->output($Return);
    }

    public function get_point_rate()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) return $this->response->setJSON(['point_rate' => 0]);

        $department_id = $this->request->getGet('department_id');
        $bonus_year = $this->request->getGet('bonus_year');

        $BonusPointRateModel = new BonusPointRateModel();
        $row = $BonusPointRateModel->where('company_id', $ctx['company_id'])
            ->where('department_id', $department_id)
            ->where('bonus_year', $bonus_year)
            ->first();

        return $this->response->setJSON(['point_rate' => $row['point_rate'] ?? 0]);
    }

    // =====================================================================
    // EVALUASI BULANAN
    // =====================================================================

    public function monthly()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ctx = $this->get_company_context();
        if (!$ctx || !$this->check_access($ctx)) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $DepartmentModel = new DepartmentModel();
        $data['departments'] = $DepartmentModel->where('company_id', $ctx['company_id'])->findAll();

        $data['title'] = lang('Bonus.xin_bonus_monthly') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'bonus';
        $data['breadcrumbs'] = lang('Bonus.xin_bonus_monthly');

        $data['subview'] = view('erp/bonus/erp_bonus_monthly', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * Hitung ulang indikator otomatis (attendance & crm_followup) untuk
     * satu divisi pada satu bulan/tahun tertentu, lalu simpan/upsert ke
     * ci_bonus_monthly_records. Indikator manual yang belum ada record-nya
     * dibuatkan baris kosong (actual_value 0, is_achieved 0) supaya muncul
     * di layar dan tinggal diisi admin.
     */
    public function recalc_month()
    {
        $ctx = $this->get_company_context();
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if (!$ctx || !$this->check_access($ctx)) {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            $this->output($Return);
            exit;
        }

        $department_id = $this->request->getPost('department_id');
        $month = (int) $this->request->getPost('period_month');
        $year  = (int) $this->request->getPost('period_year');

        if (!$department_id || !$month || !$year) {
            $Return['error'] = lang('Main.xin_error_msg');
            $this->output($Return);
            exit;
        }

        try {
            $count_saved = $this->do_recalc($ctx, $department_id, $month, $year);
        } catch (\Throwable $e) {
            log_message('error', 'Bonus recalc_month failed: ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
            $Return['error'] = $e->getMessage();
            $this->output($Return);
            exit;
        }

        if ($count_saved === 0) {
            $Return['error'] = lang('Bonus.xin_no_indicators_for_dept');
        } else {
            $Return['result'] = lang('Bonus.xin_recalc_success');
        }
        $this->output($Return);
    }

    /**
     * Logic inti hitung ulang indikator bonus untuk 1 departemen/bulan/tahun.
     * Dipanggil manual dari tombol "Hitung Ulang" (recalc_month) DAN otomatis
     * setiap kali tabel Monthly Evaluation di-load (monthly_list), supaya
     * data source (attendance, crm, task, kurir_delivery) selalu update
     * tanpa staff harus pencet tombol dulu.
     */
    private function do_recalc($ctx, $department_id, $month, $year)
    {
        $db = \Config\Database::connect();
        $UsersModel = new UsersModel();
        $StaffdetailsModel = new StaffdetailsModel();
        $BonusIndicatorModel = new BonusIndicatorModel();
        $BonusMonthlyRecordModel = new BonusMonthlyRecordModel();

        $indicators = $BonusIndicatorModel->where('company_id', $ctx['company_id'])
            ->where('department_id', $department_id)
            ->where('is_active', 1)
            ->findAll();

        if (empty($indicators)) {
            return 0; // tidak ada indikator aktif untuk departemen ini, tidak ada yang dihitung
        }

        // Staff aktif di divisi ini
        $staff_details = $StaffdetailsModel->where('department_id', $department_id)->findAll();
        $staff_ids = array_column($staff_details, 'user_id');

        if (empty($staff_ids)) {
            return 0; // tidak ada staff aktif di departemen ini
        }

        $staff_list = $UsersModel->whereIn('user_id', $staff_ids)
            ->where('company_id', $ctx['company_id'])
            ->where('is_active', 1)
            ->findAll();

        $period_start = sprintf('%04d-%02d-01', $year, $month);
        $period_end = date('Y-m-t', strtotime($period_start));
        $days_in_month = ['Sunday' => 'sunday', 'Monday' => 'monday', 'Tuesday' => 'tuesday', 'Wednesday' => 'wednesday', 'Thursday' => 'thursday', 'Friday' => 'friday', 'Saturday' => 'saturday'];

        $ShiftModel = new ShiftModel();
        $shift_cache = [];
        $count_saved = 0;

        foreach ($staff_list as $staff) {
            $uid = $staff['user_id'];
            $detail = $StaffdetailsModel->where('user_id', $uid)->first();
            $shift_id = $detail['office_shift_id'] ?? null;
            $staff_designation_id = $detail['designation_id'] ?? null;

            foreach ($indicators as $ind) {
              try {
                // Indikator dengan designation_id terisi (JSON array) = hanya berlaku untuk
                // staff yang jabatannya termasuk di daftar itu.
                $ind_desig_list = $this->decode_designation_ids($ind['designation_id'] ?? null);
                if (!empty($ind_desig_list) && !in_array((int)$staff_designation_id, $ind_desig_list)) {
                    continue;
                }

                // Indikator dengan staff_id terisi = hanya berlaku untuk 1 staff spesifik itu.
                if (!empty($ind['staff_id']) && $ind['staff_id'] != $uid) {
                    continue;
                }

                $actual_value = null; // null = biarkan manual, jangan overwrite input admin
                $existing = $BonusMonthlyRecordModel->where('staff_id', $uid)
                    ->where('indicator_id', $ind['indicator_id'])
                    ->where('period_month', $month)
                    ->where('period_year', $year)
                    ->first();

                if ($ind['source_type'] == 'crm_followup') {
                    $row = $db->table('ci_crm_leads_followup')
                        ->select('COUNT(DISTINCT lead_id) as total')
                        ->where('company_id', $ctx['company_id'])
                        ->where('created_by', $uid)
                        ->where('status_updated', 'Deal')
                        ->where("DATE_FORMAT(created_at, '%Y-%m')", sprintf('%04d-%02d', $year, $month))
                        ->get()->getRowArray();
                    $actual_value = (float) ($row['total'] ?? 0);
                } elseif ($ind['source_type'] == 'attendance') {
                    $attendance_rows = $db->table('ci_timesheet')
                        ->where('employee_id', $uid)
                        ->where('attendance_date >=', $period_start)
                        ->where('attendance_date <=', $period_end)
                        ->get()->getResultArray();

                    if ($ind['attendance_mode'] == 'present') {
                        $actual_value = count($attendance_rows);
                    } elseif ($ind['attendance_mode'] == 'late_minutes') {
                        $late_minutes = 0;
                        if (!isset($shift_cache[$shift_id]) && $shift_id) {
                            $shift_cache[$shift_id] = $ShiftModel->find($shift_id);
                        }
                        $shift = $shift_cache[$shift_id] ?? null;

                        foreach ($attendance_rows as $att) {
                            if (empty($att['clock_in'])) continue;
                            $day_name = strtolower(date('l', strtotime($att['attendance_date'])));
                            $shift_in_field = $day_name . '_in_time';
                            if ($shift && !empty($shift[$shift_in_field])) {
                                $shift_in = strtotime($att['attendance_date'] . ' ' . $shift[$shift_in_field]);
                                $clock_in = strtotime($att['clock_in']);
                                if ($clock_in > $shift_in) {
                                    $late_minutes += round(($clock_in - $shift_in) / 60);
                                }
                            }
                        }
                        $actual_value = $late_minutes;
                    } else if ($ind['attendance_mode'] == 'late_max') { // jumlah hari telat
                        $late_count = 0;
                        if (!isset($shift_cache[$shift_id]) && $shift_id) {
                            $shift_cache[$shift_id] = $ShiftModel->find($shift_id);
                        }
                        $shift = $shift_cache[$shift_id] ?? null;

                        foreach ($attendance_rows as $att) {
                            if (empty($att['clock_in'])) continue;
                            $day_name = strtolower(date('l', strtotime($att['attendance_date'])));
                            $shift_in_field = $day_name . '_in_time';
                            if ($shift && !empty($shift[$shift_in_field])) {
                                $shift_in = strtotime($att['attendance_date'] . ' ' . $shift[$shift_in_field]);
                                $clock_in = strtotime($att['clock_in']);
                                if ($clock_in > $shift_in) {
                                    $late_count++;
                                }
                            }
                        }
                        $actual_value = $late_count;
                    } else { // full_discipline: jumlah hari hadir + tidak telat + tidak pulang awal
                        $disciplined_days = 0;
                        if (!isset($shift_cache[$shift_id]) && $shift_id) {
                            $shift_cache[$shift_id] = $ShiftModel->find($shift_id);
                        }
                        $shift = $shift_cache[$shift_id] ?? null;

                        foreach ($attendance_rows as $att) {
                            if (empty($att['clock_in'])) continue; // wajib hadir
                            $day_name = strtolower(date('l', strtotime($att['attendance_date'])));
                            $shift_in_field  = $day_name . '_in_time';
                            $shift_out_field = $day_name . '_out_time';
                            if (!$shift || empty($shift[$shift_in_field]) || empty($shift[$shift_out_field])) continue;

                            $shift_in  = strtotime($att['attendance_date'] . ' ' . $shift[$shift_in_field]);
                            $shift_out = strtotime($att['attendance_date'] . ' ' . $shift[$shift_out_field]);
                            $clock_in  = strtotime($att['clock_in']);

                            $is_late = $clock_in > $shift_in;
                            $is_early_leave = true; // default: dianggap pulang awal kalau belum ada clock_out
                            if (!empty($att['clock_out'])) {
                                $clock_out = strtotime($att['clock_out']);
                                $is_early_leave = $clock_out < $shift_out;
                            }

                            if (!$is_late && !$is_early_leave) {
                                $disciplined_days++;
                            }
                        }
                        $actual_value = $disciplined_days;
                    }
                } elseif ($ind['source_type'] == 'task') {
                    $task_rows = $db->table('ci_tasks')
                        ->where('company_id', $ctx['company_id'])
                        ->where('task_status', 'Completed')
                        ->where("(assigned_to = {$uid} OR current_worker = {$uid})")
                        ->where('end_date >=', $period_start)
                        ->where('end_date <=', $period_end)
                        ->get()->getResultArray();
                    $actual_value = count($task_rows);
                } elseif ($ind['source_type'] == 'kurir_delivery') {
                    // Jumlah pengiriman laptop yang di-assign ke kurir dalam periode,
                    // dihitung dari ci_rentals - kriteria HARUS sama persis dengan
                    // halaman Laporan Kurir (erp/kurir): filter invoice_date (bukan
                    // created_at) dan wajib biaya_kirim > 0, biar angkanya konsisten.
                    $kurir_rows = $db->table('ci_rentals')
                        ->where('kurir_id', $uid)
                        ->where('biaya_kirim >', 0)
                        ->where('invoice_date >=', $period_start)
                        ->where('invoice_date <=', $period_end)
                        ->get()->getResultArray();
                    $actual_value = count($kurir_rows);
                } elseif ($ind['source_type'] == 'creative_ideas') {
                    // Jumlah Ide Kreatif yang diajukan staff ini dan sudah DISETUJUI (status=1)
                    // dalam periode ini, dihitung dari ci_complaints (backend Ide Kreatif).
                    $idea_rows = $db->table('ci_complaints')
                        ->where('company_id', $ctx['company_id'])
                        ->where('complaint_from', $uid)
                        ->where('status', 1)
                        ->where('complaint_date >=', $period_start)
                        ->where('complaint_date <=', $period_end)
                        ->get()->getResultArray();
                    $actual_value = count($idea_rows);
                } elseif ($ind['source_type'] == 'todo_list') {
                    // Jumlah tugas To-Do yang sudah SELESAI oleh staff ini dalam periode ini,
                    // dihitung dari ci_todo_items (backend erp/todo-list).
                    $todo_rows = $db->table('ci_todo_items')
                        ->where('user_id', $uid)
                        ->where('is_done', 1)
                        ->where('done_at >=', $period_start . ' 00:00:00')
                        ->where('done_at <=', $period_end . ' 23:59:59')
                        ->get()->getResultArray();
                    $actual_value = count($todo_rows);
                } elseif ($ind['source_type'] == 'performance_appraisal') {
                    // Nilai actual = RATING (skala 1-5) dari appraisal staff ini dalam periode
                    // ini, dihitung pakai rumus PERSIS sama dengan halaman List Performance
                    // Appraisal (Talent.php): star_value / (jumlah_competency * 5) * 5.
                    // CATATAN: created_at tersimpan format DD-MM-YYYY, wajib STR_TO_DATE().
                    $appraisal_rows = $db->table('ci_performance_appraisal')
                        ->where('employee_id', $uid)
                        ->where("STR_TO_DATE(created_at, '%d-%m-%Y %H:%i:%s') >=", $period_start . ' 00:00:00')
                        ->where("STR_TO_DATE(created_at, '%d-%m-%Y %H:%i:%s') <=", $period_end . ' 23:59:59')
                        ->get()->getResultArray();

                    if (empty($appraisal_rows)) {
                        $actual_value = 0;
                    } else {
                        $count_competencies  = $db->table('ci_erp_constants')->where('company_id', $ctx['company_id'])->where('type', 'competencies')->countAllResults();
                        $count_competencies2 = $db->table('ci_erp_constants')->where('company_id', $ctx['company_id'])->where('type', 'competencies2')->countAllResults();
                        $total_val = ($count_competencies + $count_competencies2) * 5;

                        $ratings = [];
                        foreach ($appraisal_rows as $ap) {
                            $sum_row = $db->table('ci_performance_appraisal_options')
                                ->selectSum('appraisal_option_value')
                                ->where('appraisal_id', $ap['performance_appraisal_id'])
                                ->get()->getRowArray();
                            $star_value = (float)($sum_row['appraisal_option_value'] ?? 0);
                            $ratings[] = ($total_val < 1) ? 0 : round(($star_value / $total_val) * 5, 1);
                        }
                        $actual_value = round(array_sum($ratings) / count($ratings), 1);
                    }
                } elseif ($ind['source_type'] == 'kpi') {
                    // Nilai actual = Rata-rata pencapaian persentase dari SEMUA KPI (Track Goals)
                    // staff ini pada bulan dan tahun tersebut.
                    $kpi_rows = $db->table('ci_goal_monthly_actual')
                        ->where('owner_id', $uid)
                        ->where('month', $month)
                        ->where('year', $year)
                        ->where('target_value >', 0)
                        ->get()->getResultArray();
                        
                    if (empty($kpi_rows)) {
                        $actual_value = 0;
                    } else {
                        $total_percentage = 0;
                        foreach ($kpi_rows as $kr) {
                            $pct = ($kr['actual_value'] / $kr['target_value']) * 100;
                            $total_percentage += $pct;
                        }
                        $actual_value = round($total_percentage / count($kpi_rows), 2);
                    }
                }

                // Kalau manual dan sudah ada record, jangan ditimpa.
                if ($ind['source_type'] == 'manual') {
                    if ($existing) continue;
                    $actual_value = 0;
                }

                if ($actual_value === null) continue;

                $is_achieved = 0;
                if ($ind['source_type'] == 'attendance' && in_array($ind['attendance_mode'], ['late_max', 'late_minutes'])) {
                    $is_achieved = ($actual_value <= $ind['target_value']) ? 1 : 0;
                } else {
                    $is_achieved = ($actual_value >= $ind['target_value']) ? 1 : 0;
                }
                $points = $is_achieved ? (int) $ind['weight'] : 0;

                $rec_data = [
                    'company_id'    => $ctx['company_id'],
                    'staff_id'      => $uid,
                    'department_id' => $department_id,
                    'indicator_id'  => $ind['indicator_id'],
                    'period_month'  => $month,
                    'period_year'   => $year,
                    'actual_value'  => $actual_value,
                    'is_achieved'   => $is_achieved,
                    'points_earned' => $points,
                    'input_by'      => null,
                    'updated_at'    => date('Y-m-d H:i:s'),
                ];

                if ($existing) {
                    $BonusMonthlyRecordModel->update($existing['record_id'], $rec_data);
                } else {
                    $rec_data['created_at'] = date('Y-m-d H:i:s');
                    $BonusMonthlyRecordModel->insert($rec_data);
                }
                $count_saved++;
              } catch (\Throwable $e_ind) {
                  log_message('error', 'do_recalc indicator [' . ($ind['source_type'] ?? '?') . '] staff=' . $uid . ' error: ' . $e_ind->getMessage());
                  continue;
              }
            }
        }

        return $count_saved;
    }

    public function monthly_list()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) return redirect()->to(site_url('erp/login'));

        $department_id = $this->request->getVar('department_id');
        $month = (int) $this->request->getVar('period_month');
        $year  = (int) $this->request->getVar('period_year');

        $data = array();
        if (!$department_id || !$month || !$year) {
            echo json_encode(array('data' => $data));
            exit();
        }

        // Auto-recalc setiap kali tabel ini di-load, supaya data dari sumber
        // otomatis (attendance, crm_followup, task, kurir_delivery) selalu
        // up-to-date tanpa staff harus pencet tombol "Hitung Ulang" manual.
        // Indikator manual tidak kena timpa (lihat guard $existing di do_recalc).
        // Dibungkus try-catch supaya kalau ada error di 1 indikator/staff,
        // tabel tetap tampil (pakai data terakhir) bukannya error total.
        try {
            $this->do_recalc($ctx, $department_id, $month, $year);
        } catch (\Throwable $e) {
            log_message('error', 'Bonus auto-recalc failed: ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
        }

        $UsersModel = new UsersModel();
        $StaffdetailsModel = new StaffdetailsModel();
        $BonusIndicatorModel = new BonusIndicatorModel();
        $BonusMonthlyRecordModel = new BonusMonthlyRecordModel();

        $indicators = $BonusIndicatorModel->where('company_id', $ctx['company_id'])
            ->where('department_id', $department_id)
            ->where('is_active', 1)
            ->findAll();

        $staff_details = $StaffdetailsModel->where('department_id', $department_id)->findAll();
        $staff_ids = array_column($staff_details, 'user_id');
        if (empty($staff_ids)) {
            echo json_encode(array('data' => $data));
            exit();
        }
        $designation_by_uid = array_column($staff_details, 'designation_id', 'user_id');

        $staff_list = $UsersModel->whereIn('user_id', $staff_ids)
            ->where('company_id', $ctx['company_id'])
            ->where('is_active', 1)
            ->orderBy('first_name', 'ASC')
            ->findAll();

        foreach ($staff_list as $staff) {
            $uid = $staff['user_id'];
            $staff_designation_id = $designation_by_uid[$uid] ?? null;

            // Indikator yang berlaku untuk staff ini: department-wide, per-jabatan, atau khusus staff ini.
            $applicable_indicators = array_filter($indicators, function ($ind) use ($staff_designation_id, $uid) {
                $ind_desig_list = $this->decode_designation_ids($ind['designation_id'] ?? null);
                $designation_ok = empty($ind_desig_list) || in_array((int)$staff_designation_id, $ind_desig_list);
                $staff_ok = empty($ind['staff_id']) || $ind['staff_id'] == $uid;
                return $designation_ok && $staff_ok;
            });
            $indicator_count = count($applicable_indicators);

            // Staff tanpa indikator yang di-set (department-wide maupun per-jabatan)
            // tidak ditampilkan di tabel evaluasi bulanan.
            if ($indicator_count === 0) {
                continue;
            }

            $total_weight = array_sum(array_column($applicable_indicators, 'weight'));

            $records = empty($applicable_indicators) ? [] : $BonusMonthlyRecordModel->where('staff_id', $uid)
                ->where('period_month', $month)
                ->where('period_year', $year)
                ->whereIn('indicator_id', array_column($applicable_indicators, 'indicator_id'))
                ->findAll();

            $points_earned = array_sum(array_column($records, 'points_earned'));
            $achieved_count = count(array_filter($records, fn($r) => $r['is_achieved']));
            $all_achieved = ($indicator_count > 0 && $achieved_count == $indicator_count);

            $name = trim($staff['first_name'] . ' ' . $staff['last_name']);
            $uname = '<div class="d-inline-block align-middle"><img src="' . base_url() . '/uploads/users/thumb/' . $staff['profile_photo'] . '" class="img-radius align-top m-r-15" style="width:40px;"><div class="d-inline-block"><h6 class="m-b-0">' . $name . '</h6></div></div>';

            $status_badge = $all_achieved
                ? '<span class="badge badge-light-success">' . lang('Bonus.xin_all_achieved') . '</span>'
                : '<span class="badge badge-light-warning">' . $achieved_count . '/' . $indicator_count . ' ' . lang('Bonus.xin_achieved_suffix') . '</span>';

            $action = '<button type="button" class="btn btn-sm btn-light-primary view-detail" data-staff_id="' . uencode($uid) . '" data-staff_name="' . htmlspecialchars($name, ENT_QUOTES) . '"><i class="feather icon-eye"></i> ' . lang('Bonus.xin_detail') . '</button>';

            $points_display = rtrim(rtrim(number_format((float)$points_earned, 2, '.', ''), '0'), '.');
            $weight_display = rtrim(rtrim(number_format((float)$total_weight, 2, '.', ''), '0'), '.');

            $data[] = array(
                $uname,
                $indicator_count,
                $achieved_count,
                '<b>' . $points_display . '</b> / ' . $weight_display,
                $status_badge,
                $action
            );
        }

        echo json_encode(array('data' => $data));
        exit();
    }

    public function staff_month_detail()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) return $this->response->setJSON(['rows' => []]);

        $staff_id = udecode($this->request->getGet('staff_id'));
        $department_id = $this->request->getGet('department_id');
        $month = (int) $this->request->getGet('period_month');
        $year  = (int) $this->request->getGet('period_year');

        $BonusIndicatorModel = new BonusIndicatorModel();
        $BonusMonthlyRecordModel = new BonusMonthlyRecordModel();
        $StaffdetailsModel = new StaffdetailsModel();

        $staff_detail = $StaffdetailsModel->where('user_id', $staff_id)->first();
        $staff_designation_id = $staff_detail['designation_id'] ?? null;

        $all_indicators = $BonusIndicatorModel->where('company_id', $ctx['company_id'])
            ->where('department_id', $department_id)
            ->where('is_active', 1)
            ->groupStart()
                ->where('staff_id', null)
                ->orWhere('staff_id', $staff_id)
            ->groupEnd()
            ->findAll();

        // Filter designation di sisi PHP karena sekarang JSON array (multi-designation)
        $indicators = array_filter($all_indicators, function ($ind) use ($staff_designation_id) {
            $ind_desig_list = $this->decode_designation_ids($ind['designation_id'] ?? null);
            return empty($ind_desig_list) || in_array((int)$staff_designation_id, $ind_desig_list);
        });

        $rows = [];
        foreach ($indicators as $ind) {
            $rec = $BonusMonthlyRecordModel->where('staff_id', $staff_id)
                ->where('indicator_id', $ind['indicator_id'])
                ->where('period_month', $month)
                ->where('period_year', $year)
                ->first();

            $rows[] = [
                'indicator_id'   => $ind['indicator_id'],
                'indicator_name' => $ind['indicator_name'],
                'source_type'    => $ind['source_type'],
                'target_value'   => $ind['target_value'],
                'unit'           => $ind['unit'],
                'weight'         => $ind['weight'],
                'actual_value'   => $rec['actual_value'] ?? 0,
                'is_achieved'    => $rec['is_achieved'] ?? 0,
                'notes'          => $rec['notes'] ?? '',
                'is_editable'    => $ind['source_type'] == 'manual',
            ];
        }

        return $this->response->setJSON(['rows' => $rows]);
    }

    public function save_manual_record()
    {
        $ctx = $this->get_company_context();
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if (!$ctx || !$this->check_access($ctx)) {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            $this->output($Return);
            exit;
        }

        $staff_id = udecode($this->request->getPost('staff_id'));
        $indicator_id = $this->request->getPost('indicator_id');
        $department_id = $this->request->getPost('department_id');
        $month = (int) $this->request->getPost('period_month');
        $year  = (int) $this->request->getPost('period_year');
        $actual_value = $this->request->getPost('actual_value');
        $notes = $this->request->getPost('notes');

        $BonusIndicatorModel = new BonusIndicatorModel();
        $indicator = $BonusIndicatorModel->find($indicator_id);
        if (!$indicator) {
            $Return['error'] = lang('Main.xin_error_msg');
            $this->output($Return);
            exit;
        }

        $is_achieved = ($actual_value >= $indicator['target_value']) ? 1 : 0;
        $points = $is_achieved ? (int) $indicator['weight'] : 0;

        $BonusMonthlyRecordModel = new BonusMonthlyRecordModel();
        $existing = $BonusMonthlyRecordModel->where('staff_id', $staff_id)
            ->where('indicator_id', $indicator_id)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->first();

        $rec_data = [
            'company_id'    => $ctx['company_id'],
            'staff_id'      => $staff_id,
            'department_id' => $department_id,
            'indicator_id'  => $indicator_id,
            'period_month'  => $month,
            'period_year'   => $year,
            'actual_value'  => $actual_value,
            'is_achieved'   => $is_achieved,
            'points_earned' => $points,
            'notes'         => $notes,
            'input_by'      => $ctx['user_id'],
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $result = $BonusMonthlyRecordModel->update($existing['record_id'], $rec_data);
        } else {
            $rec_data['created_at'] = date('Y-m-d H:i:s');
            $result = $BonusMonthlyRecordModel->insert($rec_data);
        }

        if ($result) {
            $Return['result'] = lang('Bonus.xin_record_saved');
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }
        $this->output($Return);
    }

    // =====================================================================
    // REKAP & PEMBAYARAN TAHUNAN
    // =====================================================================

    public function yearly()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ctx = $this->get_company_context();
        if (!$ctx || !$this->check_access($ctx)) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $DepartmentModel = new DepartmentModel();
        $data['departments'] = $DepartmentModel->where('company_id', $ctx['company_id'])->findAll();

        $data['title'] = lang('Bonus.xin_bonus_yearly') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'bonus';
        $data['breadcrumbs'] = lang('Bonus.xin_bonus_yearly');

        $data['subview'] = view('erp/bonus/erp_bonus_yearly', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function yearly_list()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) return redirect()->to(site_url('erp/login'));

        $department_id = $this->request->getVar('department_id');
        $year = (int) ($this->request->getVar('bonus_year') ?? date('Y'));
        $xin_system = erp_company_settings();

        $data = array();
        if (!$department_id) {
            echo json_encode(array('data' => $data));
            exit();
        }

        $UsersModel = new UsersModel();
        $StaffdetailsModel = new StaffdetailsModel();
        $BonusIndicatorModel = new BonusIndicatorModel();
        $BonusMonthlyRecordModel = new BonusMonthlyRecordModel();
        $BonusYearlyPaymentModel = new BonusYearlyPaymentModel();
        $BonusPointRateModel = new BonusPointRateModel();

        $rate_row = $BonusPointRateModel->where('company_id', $ctx['company_id'])
            ->where('department_id', $department_id)
            ->where('bonus_year', $year)
            ->first();
        $point_rate = $rate_row['point_rate'] ?? 0;

        $indicators = $BonusIndicatorModel->where('company_id', $ctx['company_id'])
            ->where('department_id', $department_id)
            ->where('is_active', 1)
            ->findAll();
        $indicator_count = count($indicators);

        $staff_details = $StaffdetailsModel->where('department_id', $department_id)->findAll();
        $staff_ids = array_column($staff_details, 'user_id');
        if (empty($staff_ids)) {
            echo json_encode(array('data' => $data));
            exit();
        }

        $staff_list = $UsersModel->whereIn('user_id', $staff_ids)
            ->where('company_id', $ctx['company_id'])
            ->where('is_active', 1)
            ->orderBy('first_name', 'ASC')
            ->findAll();

        foreach ($staff_list as $staff) {
            $uid = $staff['user_id'];
            $records = empty($indicators) ? [] : $BonusMonthlyRecordModel->where('staff_id', $uid)
                ->where('period_year', $year)
                ->whereIn('indicator_id', array_column($indicators, 'indicator_id'))
                ->findAll();

            $total_points = array_sum(array_column($records, 'points_earned'));

            // Bulan dimana staff lolos SEMUA indikator aktif divisinya
            $by_month = [];
            foreach ($records as $r) {
                $by_month[$r['period_month']][] = $r['is_achieved'];
            }
            $months_achieved = 0;
            foreach ($by_month as $achieved_arr) {
                if ($indicator_count > 0 && count(array_filter($achieved_arr)) == $indicator_count && count($achieved_arr) == $indicator_count) {
                    $months_achieved++;
                }
            }

            $suggested_amount = $total_points * $point_rate;

            $payment = $BonusYearlyPaymentModel->where('staff_id', $uid)->where('bonus_year', $year)->first();

            $name = trim($staff['first_name'] . ' ' . $staff['last_name']);
            $uname = '<div class="d-inline-block align-middle"><img src="' . base_url() . '/uploads/users/thumb/' . $staff['profile_photo'] . '" class="img-radius align-top m-r-15" style="width:40px;"><div class="d-inline-block"><h6 class="m-b-0">' . $name . '</h6></div></div>';

            if ($payment) {
                $status = '<span class="badge badge-light-success">' . lang('Bonus.xin_paid') . '</span>';
                $shown_amount = $payment['bonus_amount'];
                $action = '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger delete-payment" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($payment['payment_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
            } else {
                $status = '<span class="badge badge-light-danger">' . lang('Bonus.xin_unpaid') . '</span>';
                $shown_amount = $suggested_amount;
                $action = '<span data-toggle="tooltip" title="' . lang('Bonus.xin_process_payment') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary make-bonus-payment"
                    data-staff_id="' . uencode($uid) . '"
                    data-staff_name="' . htmlspecialchars($name, ENT_QUOTES) . '"
                    data-department_id="' . $department_id . '"
                    data-year="' . $year . '"
                    data-total_points="' . $total_points . '"
                    data-months_achieved="' . $months_achieved . '"
                    data-point_rate="' . $point_rate . '"
                    data-suggested_amount="' . $suggested_amount . '"
                    data-toggle="modal" data-target=".bonus-payment-modal"><i class="feather icon-credit-card"></i></button></span>';
            }

            $data[] = array(
                $uname,
                $total_points,
                $months_achieved . ' / 12',
                number_to_currency($shown_amount, $xin_system['default_currency'], null, 0),
                $status,
                $action
            );
        }

        echo json_encode(array('data' => $data));
        exit();
    }

    public function pay_bonus()
    {
        $ctx = $this->get_company_context();
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if (!$ctx || !$this->check_access($ctx)) {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            $this->output($Return);
            exit;
        }

        $staff_id = udecode($this->request->getPost('staff_id'));
        $department_id = $this->request->getPost('department_id');
        $bonus_year = $this->request->getPost('bonus_year');
        $total_points = $this->request->getPost('total_points');
        $months_achieved = $this->request->getPost('months_achieved');
        $point_rate = $this->request->getPost('point_rate');
        $suggested_amount = $this->request->getPost('suggested_amount');
        $bonus_amount = $this->request->getPost('bonus_amount');
        $payment_method = $this->request->getPost('payment_method');
        $notes = $this->request->getPost('notes');

        $BonusYearlyPaymentModel = new BonusYearlyPaymentModel();
        $result = $BonusYearlyPaymentModel->insert([
            'company_id'       => $ctx['company_id'],
            'staff_id'         => $staff_id,
            'department_id'    => $department_id,
            'bonus_year'       => $bonus_year,
            'total_points'     => $total_points,
            'months_achieved'  => $months_achieved,
            'point_rate_used'  => $point_rate,
            'suggested_amount' => $suggested_amount,
            'bonus_amount'     => $bonus_amount,
            'payment_method'   => $payment_method,
            'status'           => 1,
            'notes'            => $notes,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        if ($result) {
            $Return['result'] = lang('Bonus.xin_payment_success');
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }
        $this->output($Return);
    }

    public function delete_payment()
    {
        $ctx = $this->get_company_context();
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if (!$ctx || !$this->check_access($ctx)) {
            $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
            $this->output($Return);
            exit;
        }
        $pk_id = udecode($this->request->getPost('_token'));
        $BonusYearlyPaymentModel = new BonusYearlyPaymentModel();
        $result = $BonusYearlyPaymentModel->delete($pk_id);
        if ($result) {
            $Return['result'] = lang('Bonus.xin_payment_deleted');
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }
        $this->output($Return);
    }
}
