<?php 
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\TimesheetModel;
use App\Models\UsersModel;

class AttendanceController extends BaseController {

    protected $timesheetModel;
    protected $usersModel;
    protected $session;

    public function __construct(){
        $this->timesheetModel = new TimesheetModel();
        $this->usersModel     = new UsersModel();
        $this->session        = \Config\Services::session();
    }

    // Tampilkan halaman attendance
    public function attendance_list(){
        if(!$this->session->has('sup_username')){
            return redirect()->to(site_url('erp/login'));
        }
        return view('erp/timesheet/timesheet_attendance');
    }

    // Fungsi Read: Mengambil data attendance untuk DataTables
    // Fungsi Create: Tambah attendance baru
    public function add_attendance(){
        if($this->request->getPost('type') == 'add_record'){
            $Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
            
            // Validasi input
            $rules = [
                'employee_id'     => 'required',
                'attendance_date' => 'required',
                'clock_in'        => 'required'
            ];
            if(!$this->validate($rules)){
                $Return['error'] = implode(", ", $this->validator->getErrors());
                echo json_encode($Return);
                exit;
            }
            
            $data = [
                'company_id'      => $this->request->getPost('company_id'),
                'employee_id'     => $this->request->getPost('employee_id'),
                'attendance_date' => $this->request->getPost('attendance_date'),
                'clock_in'        => $this->request->getPost('clock_in'),
                'clock_in_ip_address' => $this->request->getIPAddress(),
                'attendance_status'   => $this->request->getPost('attendance_status')
            ];
            
            if($this->timesheetModel->insert($data)){
                $Return['result'] = lang('Success.record_added');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            echo json_encode($Return);
            exit();
        }
    }

    // Fungsi Delete: Hapus attendance
    public function delete_attendance(){
        if($this->request->getPost('type') == 'delete_record'){
            $Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
            // _token berisi time_attendance_id yang telah di-encode
            $attendance_id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
            if(empty($attendance_id)){
                $Return['error'] = "Attendance ID tidak valid.";
                echo json_encode($Return);
                exit();
            }
            if($this->timesheetModel->delete($attendance_id)){
                $Return['result'] = lang('Success.record_deleted');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            echo json_encode($Return);
            exit();
        }
    }
    public function get_attendance_data(){
        if(!$this->session->has('sup_username')){
            return redirect()->to(site_url('erp/login'));
        }
        $usession = $this->session->get('sup_username');
        $user = $this->usersModel->where('user_id', $usession['sup_user_id'])->first();
        
        // Jika user tipe staff, filter hanya yang 'Present'
        if($user['user_type'] == 'staff'){
            $timesheet_data = $this->timesheetModel
                ->where('company_id', $user['company_id'])
                ->where('attendance_status', 'Present') // hanya status 'Present'
                ->orderBy('attendance_date', 'DESC')
                ->findAll();
        } else {
            // user tipe 'company' atau tipe lain => bisa melihat semua data
            $timesheet_data = $this->timesheetModel
                ->where('company_id', $usession['user_id'])
                ->orderBy('attendance_date', 'DESC')
                ->findAll();
        }
        
        $data = [];
        foreach($timesheet_data as $row){
            // Ambil data employee
            $employee = $this->usersModel->where('user_id', $row['employee_id'])->first();
            $employee_name = ($employee) 
                ? $employee['first_name'].' '.$employee['last_name'] 
                : lang('Users.xin_user_data_removed');
            
            // Format tanggal dan jam
            $attendance_date = set_date_format($row['attendance_date']);
            $clock_in        = $row['clock_in'];
            $clock_out       = $row['clock_out'];
            $time_late       = $row['time_late'];
            $early_leaving   = $row['early_leaving'];
            $total_work      = $row['total_work'];
            $status          = $row['attendance_status'];
            
            // (Opsional) Buat tombol delete / aksi lain
            $delete_btn = '<button type="button" class="btn btn-sm btn-danger delete-attendance" data-record-id="'. uencode($row['time_attendance_id']) .'">
                <i class="feather icon-trash-2"></i>
            </button>';
            
            // Susun data baris (misalnya 9 kolom)
            $data[] = [
                $employee_name, // kolom 0
                $attendance_date, // kolom 1
                $status, // kolom 2
                $clock_in, // kolom 3
                $clock_out, // kolom 4
                $time_late, // kolom 5
                $early_leaving, // kolom 6
                $total_work, // kolom 7
                $delete_btn // kolom 8 (tombol aksi, bisa diisi HTML)
            ];
                    }
        
        $output = ["data" => $data];
        echo json_encode($output);
        exit();
    }
    
}
