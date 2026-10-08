<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\CrmCategoriesModel;
use App\Models\CrmCustomersModel;
use App\Models\CrmCustomerFollowupModel;
use App\Models\CrmLeadsModel;

class CrmCustomers extends BaseController {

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
            'user_id' => $usession['sup_user_id'],
            'company_id' => $company_id,
            'user_type' => $user_info['user_type']
        ];
    }

    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/desk'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_customers1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak.');
        }

        $SystemModel = new SystemModel();
        $CrmCategoriesModel = new CrmCategoriesModel();
        $CrmCustomersModel = new CrmCustomersModel();
        
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'CRM Customer Management | ' . $xin_system['application_name'];
        $data['path_url'] = 'crm_customers';
        $data['breadcrumbs'] = 'CRM Customer Management';

        // Fetch categories for dropdown
        $data['categories'] = $CrmCategoriesModel->where('company_id', $ctx['company_id'])
            ->orWhere('company_id', 0)
            ->orderBy('name', 'ASC')
            ->findAll();

        $today = date('Y-m-d');
        $current_month = date('Y-m');

        // Auto-sync initial company rentals if CRM customers is empty (#5811)
        if ($CrmCustomersModel->where('company_id', $ctx['company_id'])->countAllResults() === 0) {
            $CrmCustomersModel->syncAllCompanyRentals($ctx['company_id']);
        }

        // Dashboard statistics
        $data['total_customers'] = $CrmCustomersModel->where('company_id', $ctx['company_id'])->countAllResults();
        
        $data['company_customers'] = $CrmCustomersModel->where('company_id', $ctx['company_id'])
            ->where('customer_type', 'Perusahaan')
            ->countAllResults();

        $data['pribadi_customers'] = $CrmCustomersModel->where('company_id', $ctx['company_id'])
            ->where('customer_type', 'Pribadi')
            ->countAllResults();

        $data['due_followups'] = $CrmCustomersModel->where('company_id', $ctx['company_id'])
            ->where('next_followup IS NOT NULL')
            ->where('next_followup <=', $today)
            ->where('status !=', 'Nonaktif')
            ->countAllResults();

        $db = \Config\Database::connect();
        $followedup_month = $db->table('ci_crm_customer_followup')
            ->select('COUNT(DISTINCT customer_id) as total')
            ->where('company_id', $ctx['company_id'])
            ->where("DATE_FORMAT(created_at, '%Y-%m')", $current_month)
            ->get()->getRowArray();
            
        $data['followedup_this_month'] = intval($followedup_month['total'] ?? 0);

        // Reminders list
        $data['reminders'] = $CrmCustomersModel->where('company_id', $ctx['company_id'])
            ->where('next_followup IS NOT NULL')
            ->where('next_followup <=', $today)
            ->where('status !=', 'Nonaktif')
            ->orderBy('next_followup', 'ASC')
            ->limit(10)
            ->findAll();

        $data['subview'] = view('erp/crm_customers/customers_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_customers()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['data' => []]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_customers1', staff_role_resource())) {
            return $this->response->setJSON(['data' => []]);
        }

        $CrmCustomersModel = new CrmCustomersModel();

        $customer_type = $this->request->getGet('customer_type');
        $period = $this->request->getGet('followup_period_months');
        $status = $this->request->getGet('status');

        $builder = $CrmCustomersModel->builder();
        $builder->select('ci_crm_customers.*, ci_crm_categories.name as category_name');
        $builder->join('ci_crm_categories', 'ci_crm_categories.category_id = ci_crm_customers.category_id', 'left');
        $builder->where('ci_crm_customers.company_id', $ctx['company_id']);

        if (!empty($customer_type)) {
            $builder->where('ci_crm_customers.customer_type', $customer_type);
        }
        if (!empty($period)) {
            $builder->where('ci_crm_customers.followup_period_months', $period);
        }
        if (!empty($status)) {
            $builder->where('ci_crm_customers.status', $status);
        }

        $customers = $builder->orderBy('customer_id', 'DESC')->get()->getResultArray();

        $limitWords = function($str, $max = 4) {
            $str = trim($str ?? '');
            if (empty($str)) return '';
            $words = preg_split('/\s+/', $str);
            if (count($words) > $max) {
                return implode(' ', array_slice($words, 0, $max)) . '...';
            }
            return $str;
        };

        $today = date('Y-m-d');
        $data = [];

        foreach ($customers as $r) {
            $custIdEnc = uencode($r['customer_id']);

            $rawClient  = trim($r['client_name'] ?? '');
            $rawCompany = trim($r['company_name'] ?? '');

            $clientNameDisplay = !empty($rawClient) ? esc($limitWords($rawClient, 4)) : '-';
            
            $typeBadge = ($r['customer_type'] === 'Perusahaan') 
                ? '<span class="badge badge-light-primary mr-1">Perusahaan</span>' 
                : '<span class="badge badge-light-info mr-1">Pribadi</span>';

            $subtextHtml = '';
            if (!empty($rawCompany) && strtolower($rawCompany) !== strtolower($rawClient)) {
                $companyDisplay = esc($limitWords($rawCompany, 4));
                $subtextHtml = '<br><small class="text-muted" title="' . esc($rawCompany) . '">' . $companyDisplay . '</small>';
            }

            // Contact & WhatsApp Button
            $cleanPhone = preg_replace('/[^0-9]/', '', $r['contact_number']);
            if (substr($cleanPhone, 0, 1) === '0') {
                $cleanPhone = '62' . substr($cleanPhone, 1);
            }
            $waUrl = site_url('erp/crm-customers/send-wa/' . $r['customer_id']);
            $waBtn = '<a href="' . $waUrl . '" target="_blank" class="badge badge-light-success ml-1 crm-wa-btn" style="font-size: 80%; padding: 4px 6px; vertical-align: middle;"><i class="fab fa-whatsapp"></i> Chat</a>';

            // Period badge
            $periodMonths = intval($r['followup_period_months'] ?: 3);
            $periodBadge = '<span class="badge badge-light-dark">Setiap ' . $periodMonths . ' Bulan</span>';

            // Follow-up Schedule Badge
            $nextFollowupHtml = '<span class="text-muted">-</span>';
            if ($r['next_followup']) {
                $nf = $r['next_followup'];
                if ($nf < $today) {
                    $nextFollowupHtml = '<span class="badge badge-danger" title="Lewat Jadwal">' . date('d M Y', strtotime($nf)) . ' (Lewat Jadwal)</span>';
                } else if ($nf == $today) {
                    $nextFollowupHtml = '<span class="badge badge-warning" title="Jadwal Hari Ini">' . date('d M Y', strtotime($nf)) . ' (Hari Ini)</span>';
                } else {
                    $nextFollowupHtml = '<span class="badge badge-light-success">' . date('d M Y', strtotime($nf)) . '</span>';
                }
            }

            // Status badge
            $st = $r['status'] ?: 'Aktif';
            $stClass = 'badge-light-success';
            if ($st === 'Jadwal Follow Up' || $st === 'Follow Up') $stClass = 'badge-light-warning';
            else if ($st === 'Sudah WhatsApp') $stClass = 'badge-light-info';
            else if ($st === 'Selesai Follow Up') $stClass = 'badge-light-primary';
            else if ($st === 'Nonaktif') $stClass = 'badge-light-danger';

            $statusBadge = '<span class="badge ' . $stClass . '">' . esc($st) . '</span>';

            // Actions
            $actions = '
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-sm btn-info icon-btn waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'.$custIdEnc.'" title="Detail & Log Follow Up"><i class="feather icon-eye"></i></button>
                    <button type="button" class="btn btn-sm btn-primary icon-btn waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="'.$custIdEnc.'" title="Edit Customer"><i class="feather icon-edit"></i></button>
                    <button type="button" class="btn btn-sm btn-danger icon-btn waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'.$custIdEnc.'" title="Hapus"><i class="feather icon-trash-2"></i></button>
                </div>';

            $data[] = [
                $typeBadge . '<b title="' . esc($rawClient) . '">' . $clientNameDisplay . '</b>' . $subtextHtml,
                '<span class="badge badge-light-secondary">' . esc($r['category_name'] ?? 'Umum') . '</span>',
                esc($r['contact_number']) . ' ' . $waBtn,
                $periodBadge,
                $r['last_followup'] ? date('d M Y', strtotime($r['last_followup'])) : '<span class="text-muted">-</span>',
                $nextFollowupHtml,
                $statusBadge,
                $actions
            ];
        }

        // Stats update
        $total_customers = $CrmCustomersModel->where('company_id', $ctx['company_id'])->countAllResults();
        $company_customers = $CrmCustomersModel->where('company_id', $ctx['company_id'])->where('customer_type', 'Perusahaan')->countAllResults();
        $pribadi_customers = $CrmCustomersModel->where('company_id', $ctx['company_id'])->where('customer_type', 'Pribadi')->countAllResults();
        $due_followups = $CrmCustomersModel->where('company_id', $ctx['company_id'])->where('next_followup IS NOT NULL')->where('next_followup <=', $today)->where('status !=', 'Nonaktif')->countAllResults();

        return $this->response->setJSON([
            'data' => $data,
            'total_customers' => $total_customers,
            'company_customers' => $company_customers,
            'pribadi_customers' => $pribadi_customers,
            'due_followups' => $due_followups
        ]);
    }

    public function add_customer()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_customers2', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCustomersModel = new CrmCustomersModel();

        $customer_type = $this->request->getPost('customer_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Perusahaan';
        $client_name = $this->request->getPost('client_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $company_name = $this->request->getPost('company_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $category_id = intval($this->request->getPost('category_id'));
        $contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $email = $this->request->getPost('email', FILTER_SANITIZE_EMAIL);
        $city = $this->request->getPost('city', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $address = $this->request->getPost('address', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $notes = $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $followup_period = intval($this->request->getPost('followup_period_months')) ?: 3;
        $next_followup = $this->request->getPost('next_followup', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (empty($client_name) || empty($contact_number)) {
            return $this->response->setJSON(['error' => 'Nama Customer dan Nomor HP wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        // Auto calculate next followup date if empty (+period_months from today)
        if (empty($next_followup)) {
            $next_followup = date('Y-m-d', strtotime("+{$followup_period} months"));
        }

        $data = [
            'company_id' => $ctx['company_id'],
            'customer_type' => $customer_type,
            'client_name' => $client_name,
            'company_name' => $company_name,
            'category_id' => $category_id,
            'contact_number' => $contact_number,
            'email' => $email,
            'city' => $city,
            'address' => $address,
            'notes' => $notes,
            'followup_period_months' => $followup_period,
            'last_followup' => null,
            'next_followup' => $next_followup,
            'status' => 'Aktif',
            'created_by' => $ctx['user_id'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($CrmCustomersModel->insert($data)) {
            return $this->response->setJSON(['result' => 'Customer CRM berhasil ditambahkan.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menyimpan data customer.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function update_customer()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_customers3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCustomersModel = new CrmCustomersModel();

        $customer_id = intval($this->request->getPost('customer_id'));
        $customer = $CrmCustomersModel->where('customer_id', $customer_id)->where('company_id', $ctx['company_id'])->first();

        if (!$customer) {
            return $this->response->setJSON(['error' => 'Data customer tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $customer_type = $this->request->getPost('customer_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Perusahaan';
        $client_name = $this->request->getPost('client_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $company_name = $this->request->getPost('company_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $category_id = intval($this->request->getPost('category_id'));
        $contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $email = $this->request->getPost('email', FILTER_SANITIZE_EMAIL);
        $city = $this->request->getPost('city', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $address = $this->request->getPost('address', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $notes = $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $followup_period = intval($this->request->getPost('followup_period_months')) ?: 3;
        $next_followup = $this->request->getPost('next_followup', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $status = $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Aktif';

        if (empty($client_name) || empty($contact_number)) {
            return $this->response->setJSON(['error' => 'Nama Customer dan Nomor HP wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $data = [
            'customer_type' => $customer_type,
            'client_name' => $client_name,
            'company_name' => $company_name,
            'category_id' => $category_id,
            'contact_number' => $contact_number,
            'email' => $email,
            'city' => $city,
            'address' => $address,
            'notes' => $notes,
            'followup_period_months' => $followup_period,
            'next_followup' => $next_followup,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($CrmCustomersModel->update($customer_id, $data)) {
            return $this->response->setJSON(['result' => 'Data customer berhasil diperbarui.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal mengunggah data customer.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function delete_customer()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_customers4', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }

        $raw_id = $this->request->getVar('field_id') 
            ?: ($this->request->getVar('token_type') 
            ?: ($this->request->getVar('record_id') 
            ?: ($this->request->getPost('field_id') 
            ?: $this->request->getPost('token_type'))));

        $field_id = udecode($raw_id);
        if (empty($field_id) && is_numeric($raw_id)) {
            $field_id = intval($raw_id);
        }

        if (empty($field_id)) {
            return $this->response->setJSON(['error' => 'ID Customer tidak valid.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCustomersModel = new CrmCustomersModel();
        $CrmCustomerFollowupModel = new CrmCustomerFollowupModel();

        $customer = $CrmCustomersModel->where('customer_id', $field_id)->where('company_id', $ctx['company_id'])->first();
        if (!$customer) {
            return $this->response->setJSON(['error' => 'Data customer tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        // Delete associated followups
        $CrmCustomerFollowupModel->where('customer_id', $field_id)->delete();

        if ($CrmCustomersModel->delete($field_id)) {
            return $this->response->setJSON(['result' => 'Data customer berhasil dihapus.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menghapus data.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function read_customer()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) return '';

        $type = $this->request->getGet('type');
        $field_id = udecode($this->request->getGet('field_id'));

        $CrmCustomersModel = new CrmCustomersModel();
        $CrmCategoriesModel = new CrmCategoriesModel();
        $CrmCustomerFollowupModel = new CrmCustomerFollowupModel();

        $customer = $CrmCustomersModel->where('customer_id', $field_id)->where('company_id', $ctx['company_id'])->first();
        if (!$customer) return '<div class="alert alert-danger">Data customer tidak ditemukan.</div>';

        $data['customer'] = $customer;
        $data['categories'] = $CrmCategoriesModel->where('company_id', $ctx['company_id'])->orWhere('company_id', 0)->orderBy('name', 'ASC')->findAll();

        if ($type === 'edit') {
            return view('erp/crm_customers/dialog_customer', $data);
        } else if ($type === 'view') {
            $data['followups'] = $CrmCustomerFollowupModel->where('customer_id', $field_id)->orderBy('followup_id', 'DESC')->findAll();
            
            // Join user names for followup author
            $db = \Config\Database::connect();
            $data['followup_logs'] = $db->table('ci_crm_customer_followup')
                ->select('ci_crm_customer_followup.*, ci_erp_users.first_name, ci_erp_users.last_name')
                ->join('ci_erp_users', 'ci_erp_users.user_id = ci_crm_customer_followup.created_by', 'left')
                ->where('ci_crm_customer_followup.customer_id', $field_id)
                ->orderBy('ci_crm_customer_followup.followup_id', 'DESC')
                ->get()->getResultArray();

            return view('erp/crm_customers/view_customer', $data);
        }
        return '';
    }

    public function add_followup()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCustomersModel = new CrmCustomersModel();
        $CrmCustomerFollowupModel = new CrmCustomerFollowupModel();

        $customer_id = intval($this->request->getPost('customer_id'));
        $notes = $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $status = $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Sudah WhatsApp';
        $manual_next = $this->request->getPost('next_followup', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $customer = $CrmCustomersModel->where('customer_id', $customer_id)->where('company_id', $ctx['company_id'])->first();
        if (!$customer) {
            return $this->response->setJSON(['error' => 'Customer tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        if (empty($notes)) {
            return $this->response->setJSON(['error' => 'Catatan hasil follow up wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $today = date('Y-m-d');
        $periodMonths = intval($customer['followup_period_months'] ?: 3);

        // Auto calculate next follow-up (+periodMonths from today) unless manually specified
        if (!empty($manual_next)) {
            $calc_next = $manual_next;
        } else {
            $calc_next = date('Y-m-d', strtotime("+{$periodMonths} months"));
        }

        // Insert log
        $followupData = [
            'customer_id' => $customer_id,
            'company_id' => $ctx['company_id'],
            'notes' => $notes,
            'followup_date' => $today,
            'next_followup' => $calc_next,
            'created_by' => $ctx['user_id'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        $CrmCustomerFollowupModel->insert($followupData);

        // Update customer last & next follow-up dates and status
        $CrmCustomersModel->update($customer_id, [
            'last_followup' => $today,
            'next_followup' => $calc_next,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'result' => 'Follow up berhasil dicatat! Jadwal follow up berikutnya otomatis diset tanggal ' . date('d M Y', strtotime($calc_next)) . ' (' . $periodMonths . ' bulan dari sekarang).',
            'csrf_hash' => csrf_hash()
        ]);
    }

    public function import_from_lead($lead_id = 0)
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/crm-leads'))->with('error', 'Unauthorized');
        }

        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCustomersModel = new CrmCustomersModel();

        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return redirect()->to(site_url('erp/crm-leads'))->with('error', 'Lead tidak ditemukan.');
        }

        // Determine customer type based on company_name
        $cType = !empty($lead['company_name']) ? 'Perusahaan' : 'Pribadi';
        $nextF = date('Y-m-d', strtotime("+3 months"));

        $data = [
            'company_id' => $ctx['company_id'],
            'customer_type' => $cType,
            'client_name' => $lead['client_name'],
            'company_name' => $lead['company_name'],
            'category_id' => $lead['category_id'],
            'contact_number' => $lead['contact_number'],
            'email' => $lead['email'],
            'city' => $lead['city'],
            'address' => $lead['address'],
            'notes' => 'Terapik dari CRM Lead: ' . ($lead['notes'] ?? ''),
            'followup_period_months' => 3,
            'last_followup' => date('Y-m-d'),
            'next_followup' => $nextF,
            'status' => 'Aktif',
            'created_by' => $ctx['user_id'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $CrmCustomersModel->insert($data);
        return redirect()->to(site_url('erp/crm-customers'))->with('success', 'Berhasil mengonversi Lead ' . esc($lead['client_name']) . ' menjadi CRM Customer!');
    }

    public function send_wa($id)
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return "Unauthorized";
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_customers1', staff_role_resource())) {
            return "Akses ditolak.";
        }

        $CrmCustomersModel = new CrmCustomersModel();
        $customer = $CrmCustomersModel->where('customer_id', $id)->where('company_id', $ctx['company_id'])->first();
        if (!$customer) {
            return "Customer tidak ditemukan.";
        }

        $phone = trim($customer['contact_number']);
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }

        $message = "Halo Kak " . $customer['client_name'] . " dari " . ($customer['company_name'] ?? 'Perusahaan') . ",\n\nPerkenalkan kami dari Tim Istana Komputer. Ingin menanyakan ketersediaan & jadwal follow up rutin kebutuhan IT / rental laptop instansi Anda. Terima kasih.";

        // Log this action in follow-up history
        $CrmCustomerFollowupModel = new CrmCustomerFollowupModel();
        $CrmCustomerFollowupModel->insert([
            'customer_id' => $customer['customer_id'],
            'company_id' => $ctx['company_id'],
            'notes' => 'Mengirim pesan WhatsApp (Klik Tombol WhatsApp)',
            'status_updated' => 'Sudah WhatsApp',
            'created_at' => date('Y-m-d H:i:s'),
            'created_by' => $ctx['user_id']
        ]);

        // Update customer status & last_followup
        $CrmCustomersModel->update($customer['customer_id'], [
            'status' => 'Sudah WhatsApp',
            'last_followup' => date('Y-m-d H:i:s')
        ]);

        $url = "https://wa.me/" . $phone . "?text=" . urlencode($message);
        return redirect()->to($url);
    }

    public function sync_rentals()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_customers2', staff_role_resource()) && !in_array('crm_customers1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $CrmCustomersModel = new CrmCustomersModel();
        $count = $CrmCustomersModel->syncAllCompanyRentals($ctx['company_id']);

        return $this->response->setJSON([
            'result' => "Berhasil menyinkronkan data sewa klien perusahaan ke CRM Customer!",
            'synced' => $count,
            'csrf_hash' => csrf_hash()
        ]);
    }
}
