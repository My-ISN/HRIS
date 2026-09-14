<?php

namespace App\Models;

use CodeIgniter\Model;

class TimesheetModel extends Model
{
	protected $table = 'ci_timesheet';
	protected $primaryKey = 'time_attendance_id';

	protected $allowedFields = [
		'time_attendance_id',
		'company_id',
		'employee_id',
		'attendance_date',
		'clock_in',
		'clock_in_ip_address',
		'clock_out',
		'clock_out_ip_address',
		'break_out',
		'break_in',
		'clock_in_out',
		'clock_in_latitude',
		'clock_in_longitude',
		'clock_out_latitude',
		'clock_out_longitude',
		'time_late',
		'early_leaving',
		'overtime',
		'total_work',
		'total_rest',
		'attendance_status',
		'keterangan',
		'status',
		'approved_by',
		'approved_at'
	];

	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;

	/**
	 * Cek apakah employee valid dalam satu perusahaan
	 */
	public function checkEmployeeCompany($employee_id, $company_id)
	{
		return $this->db->table('ci_erp_users')
			->where('user_id', $employee_id)
			->where('company_id', $company_id)
			->countAllResults() > 0;
	}

	/**
	 * Ambil data absensi hari ini untuk karyawan tertentu
	 */
	public function getTodayAttendance($employee_id, $date)
	{
		return $this->where('employee_id', $employee_id)
			->where('attendance_date', $date)
			->first();
	}

	/**
	 * Insert clock-in untuk hari ini
	 */
	public function insertClockIn($data)
	{
		return $this->insert($data);
	}

	/**
	 * Update clock-out jika belum ada
	 */
	public function clockOut($employee_id, $date, $data)
	{
		return $this->where('employee_id', $employee_id)
			->where('attendance_date', $date)
			->set($data)
			->update();
	}
}
