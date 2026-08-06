<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;

class Live extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $today = date('Y-m-d');

        // 1. Query staff yang masuk payroll
        // Criteria: user_type = 'staff', is_active = 1, salay_type != 0 (atau basic_salary > 0)
        $builder = $db->table('ci_erp_users u')
            ->select('u.user_id, u.first_name, u.last_name, u.profile_photo, u.username, u.email, ud.salay_type, ud.basic_salary, des.designation_name, dep.department_name')
            ->join('ci_erp_users_details ud', 'ud.user_id = u.user_id', 'left')
            ->join('ci_designations des', 'des.designation_id = ud.designation_id', 'left')
            ->join('ci_departments dep', 'dep.department_id = ud.department_id', 'left')
            ->where('u.user_type', 'staff')
            ->where('u.is_active', 1)
            ->groupStart()
                ->where('ud.salay_type IS NOT NULL AND ud.salay_type != 0')
                ->orWhere("(ud.basic_salary IS NOT NULL AND ud.basic_salary != '' AND ud.basic_salary != '0')")
            ->groupEnd()
            ->orderBy('u.first_name', 'ASC');

        $payroll_staff = $builder->get()->getResultArray();

        // 2. Query data presensi hari ini dari ci_timesheet
        $timesheets = $db->table('ci_timesheet')
            ->where('attendance_date', $today)
            ->get()->getResultArray();

        // Index timesheet berdasarkan employee_id
        $ts_map = [];
        foreach ($timesheets as $ts) {
            $ts_map[$ts['employee_id']] = $ts;
        }

        // 3. Kelompokkan ke 4 kategori presensi
        $belum_absen = [];
        $absen_istirahat = [];
        $istirahat_masuk = [];
        $belum_absen_pulang = [];

        foreach ($payroll_staff as $s) {
            $emp_id = $s['user_id'];
            $ts = $ts_map[$emp_id] ?? null;

            $has_clock_in  = !empty($ts['clock_in']);
            $has_break_out = !empty($ts['break_out']);
            $has_break_in  = !empty($ts['break_in']);
            $has_clock_out = !empty($ts['clock_out']);

            $s['timesheet'] = $ts;

            // Kategori 1: Belum Absen sama sekali hari ini
            if (!$has_clock_in) {
                $belum_absen[] = $s;
            } else {
                // Kategori 4: Belum Absen Pulang (Sudah clock-in tapi belum clock-out)
                if (!$has_clock_out) {
                    $belum_absen_pulang[] = $s;
                }

                // Kategori 2: Absen Istirahat (Sedang Istirahat: break_out terisi, break_in belum)
                if ($has_break_out && !$has_break_in) {
                    $absen_istirahat[] = $s;
                }

                // Kategori 3: Istirahat Masuk (Sudah Kembali Istirahat: break_out & break_in terisi)
                if ($has_break_out && $has_break_in) {
                    $istirahat_masuk[] = $s;
                }
            }
        }

        // Response jika permintaan AJAX untuk live auto-refresh data
        if ($this->request->isAJAX() || $this->request->getGet('json') == 1) {
            return $this->response->setJSON([
                'success'             => true,
                'today'               => date('d F Y'),
                'payroll_staff_count' => count($payroll_staff),
                'belum_absen'         => $belum_absen,
                'absen_istirahat'     => $absen_istirahat,
                'istirahat_masuk'     => $istirahat_masuk,
                'belum_absen_pulang'  => $belum_absen_pulang,
            ]);
        }

        $data = [
            'today_formatted'     => date('d F Y'),
            'payroll_staff_count' => count($payroll_staff),
            'belum_absen'         => $belum_absen,
            'absen_istirahat'     => $absen_istirahat,
            'istirahat_masuk'     => $istirahat_masuk,
            'belum_absen_pulang'  => $belum_absen_pulang,
        ];

        return view('erp/live/index', $data);
    }
}
