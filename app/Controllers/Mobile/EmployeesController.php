<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class EmployeesController extends BaseMobileController
{
    public function get_employees()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $db = \Config\Database::connect();
            $raw_company = $this->request->getGet('company_id');
            $limit = $this->request->getGet('limit') ?? 500;
            $offset = $this->request->getGet('offset') ?? 0;

            $hasCompany = !empty($raw_company) && $raw_company != '0' && $raw_company != 'null';

            if ($hasCompany) {
                $company_id = (int)$raw_company;
                $sql_total = "SELECT COUNT(*) as total 
                              FROM ci_erp_users 
                              WHERE user_type = 'staff' 
                              AND is_active = 1 
                              AND company_id = ?";
                $total_count = $db->query($sql_total, [$company_id])->getRow()->total ?? 0;

                $sql = "SELECT 
                            u.user_id, u.first_name, u.last_name, u.email, u.profile_photo,
                            r.role_name,
                            d.department_name,
                            dg.designation_name
                        FROM ci_erp_users u
                        LEFT JOIN ci_staff_roles r ON u.user_role_id = r.role_id
                        LEFT JOIN ci_erp_users_details ud ON u.user_id = ud.user_id
                        LEFT JOIN ci_departments d ON ud.department_id = d.department_id
                        LEFT JOIN ci_designations dg ON ud.designation_id = dg.designation_id
                        WHERE u.user_type = 'staff' 
                        AND u.is_active = 1
                        AND u.company_id = ?
                        ORDER BY u.first_name ASC
                        LIMIT ? OFFSET ?";
                $employees = $db->query($sql, [$company_id, (int)$limit, (int)$offset])->getResultArray();
            } else {
                $sql_total = "SELECT COUNT(*) as total 
                              FROM ci_erp_users 
                              WHERE user_type = 'staff' 
                              AND is_active = 1";
                $total_count = $db->query($sql_total)->getRow()->total ?? 0;

                $sql = "SELECT 
                            u.user_id, u.first_name, u.last_name, u.email, u.profile_photo,
                            r.role_name,
                            d.department_name,
                            dg.designation_name
                        FROM ci_erp_users u
                        LEFT JOIN ci_staff_roles r ON u.user_role_id = r.role_id
                        LEFT JOIN ci_erp_users_details ud ON u.user_id = ud.user_id
                        LEFT JOIN ci_departments d ON ud.department_id = d.department_id
                        LEFT JOIN ci_designations dg ON ud.designation_id = dg.designation_id
                        WHERE u.user_type = 'staff' 
                        AND u.is_active = 1
                        ORDER BY u.first_name ASC
                        LIMIT ? OFFSET ?";
                $employees = $db->query($sql, [(int)$limit, (int)$offset])->getResultArray();
            }

            return $this->respond([
                'status' => true,
                'total_count' => (int)$total_count,
                'data' => $employees
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'DB Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function get_employee_detail()
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        try {
            helper(['timehr', 'url']);
            $user_id = $this->request->getPost('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $usersModel = new \App\Models\UsersModel();
            $staffDetailsModel = new \App\Models\StaffdetailsModel();
            $rolesModel = new \App\Models\RolesModel();
            $departmentModel = new \App\Models\DepartmentModel();
            $designationModel = new \App\Models\DesignationModel();
            $shiftModel = new \App\Models\ShiftModel();
            $contractModel = new \App\Models\ContractModel();
            $experienceModel = new \App\Models\ExperienceModel();
            $educationModel = new \App\Models\EducationModel();
            $userDocumentsModel = new \App\Models\UserdocumentsModel();
            $constantsModel = new \App\Models\ConstantsModel();

            $user = $usersModel->where('user_id', $user_id)->first();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $details = $staffDetailsModel->where('user_id', $user_id)->first();

            // Format Basic Info
            $data = [
                'status' => true,
                'user_info' => [
                    'user_id' => $user['user_id'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'full_name' => trim($user['first_name'] . ' ' . $user['last_name']),
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'profile_photo' => staff_profile_photo($user['user_id']),
                    'gender' => $user['gender'] == 1 ? 'Laki-laki' : 'Perempuan',
                    'contact_number' => $user['contact_number'],
                    'address_1' => $user['address_1'],
                    'address_2' => $user['address_2'],
                    'city' => $user['city'],
                    'state' => $user['state'],
                    'zipcode' => $user['zipcode'],
                    'is_active' => $user['is_active'],
                ],
            ];

            // Role
            $role = $rolesModel->find($user['user_role_id']);
            $data['user_info']['role_name'] = $role['role_name'] ?? '--';

            // Initialize default blocks to avoid Flutter issues if missing
            $data['employment'] = [
                'employee_id' => '--',
                'department_name' => '--',
                'designation_name' => '--',
                'shift_name' => '--',
                'date_of_joining' => '--',
                'manager' => '--',
                'basic_salary' => 0.0,
                'hourly_rate' => 0.0,
                'salay_type' => 'None',
                'worklog' => 0,
                'worklog_active' => 0,
                'status_work' => 0,
                'role_description' => '',
            ];

            $data['personal'] = [
                'date_of_birth' => '',
                'marital_status' => '--',
                'religion' => '--',
                'blood_group' => '--',
            ];

            $data['bank_account'] = [
                'account_title' => '',
                'account_number' => '',
                'bank_name' => '',
                'iban' => '',
                'swift_code' => '',
                'bank_branch' => '',
            ];

            // Employment & Personal Details
            if ($details) {
                $dept = $departmentModel->find($details['department_id']);
                $desig = $designationModel->find($details['designation_id']);
                $shift = $shiftModel->find($details['office_shift_id']);

                // Religion
                $religion = $constantsModel->where('type', 'religion')->where('constants_id', $details['religion_id'])->first();

                // Manager (Dept Head)
                $manager = null;
                if ($dept && !empty($dept['department_head'])) {
                    $mgr_user = $usersModel->find($dept['department_head']);
                    if ($mgr_user) {
                        $manager = trim($mgr_user['first_name'] . ' ' . $mgr_user['last_name']);
                        $data['user_info']['manager_id'] = $mgr_user['user_id'];
                    }
                }

                $data['user_info']['gender_raw'] = $user['gender'];

                $data['employment'] = [
                    'employee_id' => $details['employee_id'],
                    'department_id' => $details['department_id'],
                    'department_name' => $dept['department_name'] ?? '--',
                    'designation_id' => $details['designation_id'],
                    'designation_name' => $desig['designation_name'] ?? '--',
                    'office_shift_id' => $details['office_shift_id'],
                    'shift_name' => $shift['shift_name'] ?? '--',
                    'date_of_joining' => $details['date_of_joining'],
                    'contract_date' => $details['date_of_joining'],
                    'contract_end' => $details['date_of_leaving'],
                    'leave_categories' => $details['leave_categories'],
                    'manager' => $manager ?? '--',
                    'basic_salary' => (float)$details['basic_salary'],
                    'hourly_rate' => (float)$details['hourly_rate'],
                    'salay_type' => $details['salay_type'] == 1 ? 'Per Month' : 'None',
                    'worklog' => $details['worklog'],
                    'worklog_active' => (int)$details['worklog_active'],
                    'status_work' => (int)$details['status_work'],
                    'role_description' => $details['role_description'],
                ];

                $data['personal'] = [
                    'date_of_birth' => $details['date_of_birth'],
                    'marital_status' => $details['marital_status'],
                    'religion_id' => $details['religion_id'],
                    'religion' => $religion['category_name'] ?? '--',
                    'blood_group' => $details['blood_group'],
                ];

                // Bank Account Info
                $data['bank_account'] = [
                    'account_title' => $details['account_title'],
                    'account_number' => $details['account_number'],
                    'bank_name' => $details['bank_name'],
                    'iban' => $details['iban'],
                    'swift_code' => $details['swift_code'],
                    'bank_branch' => $details['bank_branch'],
                ];
            }

            // Salary Options (Allowances, Commissions, etc.)
            $salary_options = $contractModel->where('user_id', $user_id)->findAll();
            $data['salary_options'] = [
                'allowances' => [],
                'commissions' => [],
                'statutory' => [],
                'other_payments' => [],
            ];
            foreach ($salary_options as $option) {
                $item = [
                    'id' => $option['contract_option_id'],
                    'title' => $option['option_title'],
                    'amount' => (float)$option['contract_amount'],
                    'month_year' => $option['month_year'],
                    'is_fixed' => $option['is_fixed'] == 1 ? 'Fixed' : 'Percentage',
                ];
                if ($option['salay_type'] == 'allowances') $data['salary_options']['allowances'][] = $item;
                elseif ($option['salay_type'] == 'commissions') $data['salary_options']['commissions'][] = $item;
                elseif ($option['salay_type'] == 'statutory') $data['salary_options']['statutory'][] = $item;
                elseif ($option['salay_type'] == 'other_payments') $data['salary_options']['other_payments'][] = $item;
            }

            // Experience
            $data['experience'] = $experienceModel->where('user_id', $user_id)->orderBy('experience_id', 'DESC')->findAll();

            // Education
            $data['education'] = $educationModel->where('user_id', $user_id)->orderBy('education_id', 'DESC')->findAll();

            // Documents
            $documents = $userDocumentsModel->where('user_id', $user_id)->findAll();
            $data['documents'] = [];
            foreach ($documents as $doc) {
                $data['documents'][] = [
                    'id' => $doc['document_id'],
                    'name' => $doc['document_name'],
                    'type' => $doc['document_type'],
                    'file' => $doc['document_file'] ? base_url('uploads/documents/' . $doc['document_file']) : '',
                    'file_name' => $doc['document_file'] ?? '',
                ];
            }

            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_employee()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $user_id = $this->request->getPost('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            // Soft delete: set is_active to 0
            $db->table('ci_erp_users')
                ->where('user_id', $user_id)
                ->update(['is_active' => 0]);

            $db->transComplete();

            if ($db->transStatus() === FALSE) {
                return $this->respond(['status' => false, 'message' => 'Gagal menghapus karyawan'], 500);
            }

            return $this->respond([
                'status' => true,
                'message' => 'Karyawan berhasil dinonaktifkan'
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // List Management Methods

    public function add_experience()
    {
        $db = \Config\Database::connect();
        $data = [
            'user_id' => $this->request->getPost('user_id'),
            'company_name' => $this->request->getPost('company_name'),
            'from_year' => $this->request->getPost('from_year'),
            'to_year' => $this->request->getPost('to_year'),
            'post' => $this->request->getPost('post'),
            'description' => $this->request->getPost('description'),
            'created_at' => date('Y-m-d H:i:s')
        ];
        if ($db->table('ci_erp_users_experience')->insert($data)) {
            return $this->respond(['status' => true, 'message' => 'Experience added'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to add experience'], 500);
    }


    public function delete_experience()
    {
        $db = \Config\Database::connect();
        $id = $this->request->getPost('experience_id');
        if ($db->table('ci_erp_users_experience')->where('experience_id', $id)->delete()) {
            return $this->respond(['status' => true, 'message' => 'Experience deleted'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to delete experience'], 500);
    }


    public function add_education()
    {
        $db = \Config\Database::connect();
        $data = [
            'user_id' => $this->request->getPost('user_id'),
            'school_university' => $this->request->getPost('school_university'),
            'education_level' => $this->request->getPost('education_level'),
            'from_year' => $this->request->getPost('from_year'),
            'to_year' => $this->request->getPost('to_year'),
            'language' => $this->request->getPost('language') ?? '',
            'description' => $this->request->getPost('description') ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];
        if ($db->table('ci_erp_users_education')->insert($data)) {
            return $this->respond(['status' => true, 'message' => 'Education added'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to add education'], 500);
    }


    public function delete_education()
    {
        $db = \Config\Database::connect();
        $id = $this->request->getPost('education_id');
        if ($db->table('ci_erp_users_education')->where('education_id', $id)->delete()) {
            return $this->respond(['status' => true, 'message' => 'Education deleted'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to delete education'], 500);
    }


    public function add_user_document()
    {
        $user_id = $this->request->getPost('user_id');
        $file = $this->request->getFile('document_file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move(FCPATH . 'uploads/documents/', $newName);

            $db = \Config\Database::connect();
            $data = [
                'user_id' => $user_id,
                'document_name' => $this->request->getPost('document_name'),
                'document_type' => $this->request->getPost('document_type'),
                'document_file' => $newName,
                'created_at' => date('Y-m-d H:i:s')
            ];
            if ($db->table('ci_erp_users_documents')->insert($data)) {
                return $this->respond(['status' => true, 'message' => 'Document uploaded'], 200);
            }
        }
        return $this->respond(['status' => false, 'message' => 'Failed to upload document'], 500);
    }


    public function delete_user_document()
    {
        $db = \Config\Database::connect();
        $id = $this->request->getPost('document_id');
        $doc = $db->table('ci_erp_users_documents')->where('document_id', $id)->get()->getRow();
        if ($doc) {
            @unlink(FCPATH . 'uploads/documents/' . $doc->document_file);
            if ($db->table('ci_erp_users_documents')->where('document_id', $id)->delete()) {
                return $this->respond(['status' => true, 'message' => 'Document deleted'], 200);
            }
        }
        return $this->respond(['status' => false, 'message' => 'Failed to delete document'], 500);
    }


    public function get_employee_form_data()
    {
        try {
            $user_id = $this->request->getPost('user_id'); // super admin or company id
            $db = \Config\Database::connect();

            // Generate Employee ID
            $employee_id = rand(100000, 999999);

            // Get Roles
            $roles = $db->table('ci_staff_roles')->select('role_id, role_name')->get()->getResultArray();

            // Get Departments 
            $departments = $db->table('ci_departments')->select('department_id, department_name')->get()->getResultArray();

            // Get Designations
            $designations = $db->table('ci_designations')->select('designation_id, designation_name')->get()->getResultArray();

            // Get Office Shifts
            $office_shifts = $db->table('ci_office_shifts')->select('office_shift_id, shift_name')->get()->getResultArray();

            $data = [
                'status' => true,
                'generated_employee_id' => $employee_id,
                'roles' => $roles,
                'departments' => $departments,
                'designations' => $designations,
                'office_shifts' => $office_shifts
            ];

            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function add_employee()
    {
        try {
            $db = \Config\Database::connect();

            $company_id = $this->request->getPost('company_id'); // Get from current user info
            if (!$company_id) {
                // Determine company from provided user_id
                $creator_id = $this->request->getPost('user_id');
                $creator = $db->table('ci_erp_users')->where('user_id', $creator_id)->get()->getRowArray();
                if ($creator) {
                    $company_id = ($creator['user_type'] == 'company') ? $creator['user_id'] : $creator['company_id'];
                }
            }

            $first_name = $this->request->getPost('first_name', FILTER_SANITIZE_STRING);
            $last_name = $this->request->getPost('last_name', FILTER_SANITIZE_STRING);
            $email = $this->request->getPost('email', FILTER_SANITIZE_STRING);
            $username = $this->request->getPost('username', FILTER_SANITIZE_STRING);
            $password = $this->request->getPost('password', FILTER_SANITIZE_STRING);
            $contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
            $gender = $this->request->getPost('gender', FILTER_SANITIZE_STRING); // 1 = Male, 2 = Female
            $role_id = $this->request->getPost('role', FILTER_SANITIZE_STRING);

            $employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
            $status_work = $this->request->getPost('status_work', FILTER_SANITIZE_STRING);
            $office_shift_id = $this->request->getPost('office_shift_id', FILTER_SANITIZE_STRING);
            $department_id = $this->request->getPost('department_id', FILTER_SANITIZE_STRING);
            $designation_id = $this->request->getPost('designation_id', FILTER_SANITIZE_STRING);
            $basic_salary = $this->request->getPost('basic_salary', FILTER_SANITIZE_STRING);
            $hourly_rate = $this->request->getPost('hourly_rate', FILTER_SANITIZE_STRING);
            $salay_type = $this->request->getPost('salay_type', FILTER_SANITIZE_STRING);
            $worklog = $this->request->getPost('worklog', FILTER_SANITIZE_NUMBER_INT) ?? 0;
            $worklog_active = $this->request->getPost('worklog_active') == '1' ? 1 : 0;

            // Check email and username unique
            $checkEmail = $db->table('ci_erp_users')->where('email', $email)->countAllResults();
            if ($checkEmail > 0) return $this->respond(['status' => false, 'message' => 'Email already exists.'], 400);

            $checkUsername = $db->table('ci_erp_users')->where('username', $username)->countAllResults();
            if ($checkUsername > 0) return $this->respond(['status' => false, 'message' => 'Username already exists.'], 400);

            // Handle Profile Picture
            $fileName = 'default.jpg';
            $file = $this->request->getFile('file');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $fileName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/users/', $fileName);
                $image = \Config\Services::image();
                $image->withFile(FCPATH . 'uploads/users/' . $fileName)
                    ->fit(100, 100, 'center')
                    ->save(FCPATH . 'uploads/users/thumb/' . $fileName);
            }

            // Add user
            $options = array('cost' => 12);
            $password_hash = password_hash($password, PASSWORD_BCRYPT, $options);

            $company_info = $db->table('ci_erp_users')->where('user_id', $company_id)->get()->getRowArray();
            $company_name = $company_info['company_name'] ?? '';

            $userData = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'user_type' => 'staff',
                'username' => $username,
                'password' => $password_hash,
                'contact_number' => $contact_number,
                'country' => 0,
                'user_role_id' => $role_id,
                'gender' => $gender,
                'profile_photo' => $fileName,
                'company_id' => $company_id,
                'company_name' => $company_name,
                'is_active' => 1,
                'created_at' => date('d-m-Y h:i:s')
            ];

            $db->table('ci_erp_users')->insert($userData);
            $inserted_user_id = $db->insertID();

            // Add staff details
            $detailsData = [
                'user_id' => $inserted_user_id,
                'employee_id' => $employee_id,
                'department_id' => $department_id,
                'designation_id' => $designation_id,
                'office_shift_id' => $office_shift_id,
                'status_work' => $status_work,
                'date_of_joining' => date('d-m-Y'),
                'basic_salary' => $basic_salary,
                'hourly_rate' => $hourly_rate,
                'salay_type' => $salay_type,
                'worklog' => $worklog,
                'worklog_active' => $worklog_active,
                'worklog_active_since' => $worklog_active == 1 ? date('Y-m-d') : null,
                'created_at' => date('d-m-Y h:i:s')
            ];

            $db->table('ci_erp_users_details')->insert($detailsData);

            return $this->respond(['status' => true, 'message' => 'Karyawan berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }
}