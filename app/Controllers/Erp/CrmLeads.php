<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\RolesModel;
use App\Models\CrmCategoriesModel;
use App\Models\CrmLeadsModel;
use App\Models\CrmLeadsFollowupModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CrmLeads extends BaseController {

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
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak.');
        }

        $SystemModel = new SystemModel();
        $CrmCategoriesModel = new CrmCategoriesModel();
        $CrmLeadsModel = new CrmLeadsModel();
        
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'CRM Lead Management | ' . $xin_system['application_name'];
        $data['path_url'] = 'crm_leads';
        $data['breadcrumbs'] = 'CRM Lead Management';

        // Fetch categories for filters
        $data['categories'] = $CrmCategoriesModel->where('company_id', $ctx['company_id'])
            ->orWhere('company_id', 0)
            ->orderBy('name', 'ASC')
            ->findAll();

        // Dashboard statistics
        $db = \Config\Database::connect();
        
        // 1. Total Leads
        $data['total_leads'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])->countAllResults();
        
        // 2. New Leads
        $data['new_leads'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Lead Baru')
            ->countAllResults();

        // 3. Uncontacted / Belum di-follow up (Status = Lead Baru, or no follow-up records)
        $data['uncontacted_leads'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Lead Baru')
            ->countAllResults();
            
        // 4. Follow-up today
        $today = date('Y-m-d');
        $data['today_followups'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('next_followup', $today)
            ->countAllResults();

        // 5. Deal
        $data['deal_leads'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Deal')
            ->countAllResults();

        // Reminder alerts: Leads whose follow-up schedule is past due or due today
        $data['reminders'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('next_followup IS NOT NULL')
            ->where('next_followup <=', $today)
            ->where('status !=', 'Deal')
            ->where('status !=', 'Tidak Deal')
            ->orderBy('next_followup', 'ASC')
            ->limit(10)
            ->findAll();

        $data['subview'] = view('erp/crm_leads/leads_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function categories()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/desk'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak.');
        }

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        
        $data['title'] = 'Lead Categories | ' . $xin_system['application_name'];
        $data['path_url'] = 'crm_categories';
        $data['breadcrumbs'] = 'Lead Categories';
        
        $data['subview'] = view('erp/crm_leads/categories_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_leads()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['data' => []]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return $this->response->setJSON(['data' => []]);
        }

        $CrmLeadsModel = new CrmLeadsModel();
        
        // Grab filters from request
        $category_id = $this->request->getGet('category_id');
        $status = $this->request->getGet('status');
        $city = $this->request->getGet('city');

        $builder = $CrmLeadsModel->builder();
        $builder->select('ci_crm_leads.*, ci_crm_categories.name as category_name');
        $builder->join('ci_crm_categories', 'ci_crm_categories.category_id = ci_crm_leads.category_id', 'left');
        $builder->where('ci_crm_leads.company_id', $ctx['company_id']);

        if (!empty($category_id)) {
            $builder->where('ci_crm_leads.category_id', $category_id);
        }
        if (!empty($status)) {
            $builder->where('ci_crm_leads.status', $status);
        }
        if (!empty($city)) {
            $builder->like('ci_crm_leads.city', $city);
        }

        $leads = $builder->orderBy('lead_id', 'DESC')->get()->getResultArray();
        
        $data = [];
        foreach ($leads as $r) {
            $leadIdEnc = uencode($r['lead_id']);
            
            // View / Edit / Delete buttons
            $actions = '
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-sm btn-info icon-btn waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'.$leadIdEnc.'" title="Detail & Follow-up"><i class="feather icon-eye"></i></button>
                    <button type="button" class="btn btn-sm btn-primary icon-btn waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="'.$leadIdEnc.'" title="Edit"><i class="feather icon-edit"></i></button>
                    <button type="button" class="btn btn-sm btn-danger icon-btn waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'.$leadIdEnc.'" title="Delete"><i class="feather icon-trash-2"></i></button>
                </div>';

            // WhatsApp action button
            $waBtn = '<a href="'.site_url('erp/crm-leads/send-wa/'.$r['lead_id']).'" target="_blank" class="badge badge-light-success ml-1" style="font-size: 80%; padding: 4px 6px; vertical-align: middle;"><i class="fab fa-whatsapp"></i> Chat</a>';

            // Dynamic badges for status
            $badgeClass = 'badge-light-secondary';
            if ($r['status'] === 'Lead Baru') $badgeClass = 'badge-light-primary';
            else if ($r['status'] === 'Sudah WhatsApp') $badgeClass = 'badge-light-info';
            else if ($r['status'] === 'Menunggu Balasan') $badgeClass = 'badge-light-warning';
            else if ($r['status'] === 'Follow Up') $badgeClass = 'badge-light-secondary';
            else if ($r['status'] === 'Penawaran') $badgeClass = 'badge-light-dark';
            else if ($r['status'] === 'Negosiasi') $badgeClass = 'badge-light-info';
            else if ($r['status'] === 'Deal') $badgeClass = 'badge-light-success';
            else if ($r['status'] === 'Tidak Deal') $badgeClass = 'badge-light-danger';

            $statusBadge = '<span class="badge '.$badgeClass.'">'.esc($r['status']).'</span>';

            $leadScoreProgress = '
                <div class="d-flex align-items-center">
                    <span class="mr-2 font-weight-bold">'.$r['lead_score'].'%</span>
                    <div class="progress shadow-none" style="height: 6px; width: 60px;">
                        <div class="progress-bar '.($r['lead_score'] > 75 ? 'bg-success' : ($r['lead_score'] > 40 ? 'bg-warning' : 'bg-danger')).'" role="progressbar" style="width: '.$r['lead_score'].'%"></div>
                    </div>
                </div>';

            $data[] = [
                '<b>' . esc($r['client_name']) . '</b><br><small class="text-muted">' . esc($r['company_name'] ?? '-') . '</small>',
                '<span class="badge badge-light-dark">' . esc($r['category_name'] ?? 'Lainnya') . '</span>',
                esc($r['city'] ?? '-'),
                esc($r['contact_number']) . ' ' . $waBtn,
                $statusBadge,
                $leadScoreProgress,
                $r['next_followup'] ? date('d M Y', strtotime($r['next_followup'])) : '<span class="text-muted">-</span>',
                $actions
            ];
        }

        // Recalculate stats for real-time card updates
        $total_leads = $CrmLeadsModel->where('company_id', $ctx['company_id'])->countAllResults();
        $new_leads = $CrmLeadsModel->where('company_id', $ctx['company_id'])->where('status', 'Lead Baru')->countAllResults();
        $uncontacted_leads = $CrmLeadsModel->where('company_id', $ctx['company_id'])->where('status', 'Lead Baru')->countAllResults();
        $today = date('Y-m-d');
        $today_followups = $CrmLeadsModel->where('company_id', $ctx['company_id'])->where('next_followup', $today)->countAllResults();
        $deal_leads = $CrmLeadsModel->where('company_id', $ctx['company_id'])->where('status', 'Deal')->countAllResults();

        return $this->response->setJSON([
            'data' => $data,
            'total_leads' => $total_leads,
            'new_leads' => $new_leads,
            'uncontacted_leads' => $uncontacted_leads,
            'today_followups' => $today_followups,
            'deal_leads' => $deal_leads
        ]);
    }

    public function get_categories()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['data' => []]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return $this->response->setJSON(['data' => []]);
        }

        $CrmCategoriesModel = new CrmCategoriesModel();
        
        $cats = $CrmCategoriesModel->where('company_id', $ctx['company_id'])
            ->orWhere('company_id', 0)
            ->orderBy('category_id', 'DESC')
            ->findAll();

        $db = \Config\Database::connect();
        
        $data = [];
        foreach ($cats as $r) {
            $catIdEnc = uencode($r['category_id']);
            
            // Count leads in this category
            $leadsCount = $db->table('ci_crm_leads')
                ->where('category_id', $r['category_id'])
                ->where('company_id', $ctx['company_id'])
                ->countAllResults();

            // Prevent deleting system categories (company_id = 0)
            if ($r['company_id'] == 0) {
                $actions = '<span class="text-muted"><i class="feather icon-lock"></i> System Category</span>';
            } else {
                $actions = '
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-primary icon-btn waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="'.$catIdEnc.'" title="Edit"><i class="feather icon-edit"></i></button>
                        <button type="button" class="btn btn-sm btn-danger icon-btn waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'.$catIdEnc.'" title="Delete"><i class="feather icon-trash-2"></i></button>
                    </div>';
            }

            $data[] = [
                esc($r['name']),
                $leadsCount,
                $actions
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    public function add_lead()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads2', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk menambah data.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmLeadsModel = new CrmLeadsModel();
        
        $client_name = $this->request->getPost('client_name');
        $contact_number = $this->request->getPost('contact_number');
        $email = $this->request->getPost('email');
        
        if (empty($client_name) || empty($contact_number)) {
            return $this->response->setJSON(['error' => 'Nama Client dan Nomor HP wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        // Duplicate checks
        $check_phone = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('contact_number', $contact_number)
            ->first();
        if ($check_phone) {
            return $this->response->setJSON(['error' => 'Nomor HP sudah terdaftar di database prospek.', 'csrf_hash' => csrf_hash()]);
        }

        if (!empty($email)) {
            $check_email = $CrmLeadsModel->where('company_id', $ctx['company_id'])
                ->where('email', $email)
                ->first();
            if ($check_email) {
                return $this->response->setJSON(['error' => 'Email sudah terdaftar di database prospek.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $data = [
            'company_id' => $ctx['company_id'],
            'client_name' => $client_name,
            'company_name' => $this->request->getPost('company_name'),
            'category_id' => $this->request->getPost('category_id'),
            'address' => $this->request->getPost('address'),
            'city' => $this->request->getPost('city'),
            'contact_number' => $contact_number,
            'email' => $email,
            'website' => $this->request->getPost('website'),
            'notes' => $this->request->getPost('notes'),
            'status' => 'Lead Baru',
            'lead_score' => intval($this->request->getPost('lead_score') ?? 20),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($CrmLeadsModel->insert($data)) {
            return $this->response->setJSON(['result' => 'Lead berhasil ditambahkan.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menambahkan lead.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function edit_lead()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk mengedit data.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmLeadsModel = new CrmLeadsModel();
        
        $lead_id = $this->request->getPost('lead_id');
        $client_name = $this->request->getPost('client_name');
        $contact_number = $this->request->getPost('contact_number');
        $email = $this->request->getPost('email');
        
        if (empty($client_name) || empty($contact_number)) {
            return $this->response->setJSON(['error' => 'Nama Client dan Nomor HP wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        // Duplicate checks
        $check_phone = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('contact_number', $contact_number)
            ->where('lead_id !=', $lead_id)
            ->first();
        if ($check_phone) {
            return $this->response->setJSON(['error' => 'Nomor HP sudah digunakan oleh lead lain.', 'csrf_hash' => csrf_hash()]);
        }

        if (!empty($email)) {
            $check_email = $CrmLeadsModel->where('company_id', $ctx['company_id'])
                ->where('email', $email)
                ->where('lead_id !=', $lead_id)
                ->first();
            if ($check_email) {
                return $this->response->setJSON(['error' => 'Email sudah digunakan oleh lead lain.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $data = [
            'client_name' => $client_name,
            'company_name' => $this->request->getPost('company_name'),
            'category_id' => $this->request->getPost('category_id'),
            'address' => $this->request->getPost('address'),
            'city' => $this->request->getPost('city'),
            'contact_number' => $contact_number,
            'email' => $email,
            'website' => $this->request->getPost('website'),
            'notes' => $this->request->getPost('notes'),
            'status' => $this->request->getPost('status'),
            'lead_score' => intval($this->request->getPost('lead_score') ?? 20),
            'next_followup' => $this->request->getPost('next_followup') ?: null,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($CrmLeadsModel->update($lead_id, $data)) {
            return $this->response->setJSON(['result' => 'Lead berhasil diperbarui.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal memperbarui lead.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function delete_lead()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads4', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk menghapus data.', 'csrf_hash' => csrf_hash()]);
        }

        $lead_id = udecode($this->request->getPost('field_id'));
        if (empty($lead_id)) {
            $lead_id = udecode($this->request->getPost('record_id'));
        }

        $CrmLeadsModel = new CrmLeadsModel();
        $CrmLeadsFollowupModel = new CrmLeadsFollowupModel();
        
        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        // Delete followups
        $CrmLeadsFollowupModel->where('lead_id', $lead_id)->delete();
        // Delete lead
        if ($CrmLeadsModel->delete($lead_id)) {
            return $this->response->setJSON(['result' => 'Lead berhasil dihapus.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menghapus lead.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function add_category()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads2', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk menambah kategori.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCategoriesModel = new CrmCategoriesModel();
        
        $name = trim($this->request->getPost('name') ?? '');
        if (empty($name)) {
            return $this->response->setJSON(['error' => 'Nama kategori wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $check = $CrmCategoriesModel->where('name', $name)
            ->where('company_id', $ctx['company_id'])
            ->first();
        if ($check) {
            return $this->response->setJSON(['error' => 'Kategori ini sudah ada.', 'csrf_hash' => csrf_hash()]);
        }

        $data = [
            'company_id' => $ctx['company_id'],
            'name' => $name,
            'created_at' => date('Y-m-d H:i:s')
        ];

        if ($CrmCategoriesModel->insert($data)) {
            return $this->response->setJSON(['result' => 'Kategori berhasil ditambahkan.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menambahkan kategori.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function edit_category()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk mengedit kategori.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCategoriesModel = new CrmCategoriesModel();
        
        $category_id = $this->request->getPost('category_id');
        $name = trim($this->request->getPost('name') ?? '');
        
        if (empty($name)) {
            return $this->response->setJSON(['error' => 'Nama kategori wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $check = $CrmCategoriesModel->where('name', $name)
            ->where('company_id', $ctx['company_id'])
            ->where('category_id !=', $category_id)
            ->first();
        if ($check) {
            return $this->response->setJSON(['error' => 'Kategori ini sudah ada.', 'csrf_hash' => csrf_hash()]);
        }

        $data = [
            'name' => $name
        ];

        if ($CrmCategoriesModel->update($category_id, $data)) {
            return $this->response->setJSON(['result' => 'Kategori berhasil diperbarui.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal memperbarui kategori.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function delete_category()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads4', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk menghapus kategori.', 'csrf_hash' => csrf_hash()]);
        }

        $category_id = udecode($this->request->getPost('field_id'));
        if (empty($category_id)) {
            $category_id = udecode($this->request->getPost('record_id'));
        }

        $CrmCategoriesModel = new CrmCategoriesModel();
        $cat = $CrmCategoriesModel->where('category_id', $category_id)->first();
        if (!$cat) {
            return $this->response->setJSON(['error' => 'Kategori tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }
        if ($cat['company_id'] == 0) {
            return $this->response->setJSON(['error' => 'Kategori sistem tidak dapat dihapus.', 'csrf_hash' => csrf_hash()]);
        }

        if ($CrmCategoriesModel->delete($category_id)) {
            return $this->response->setJSON(['result' => 'Kategori berhasil dihapus.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menghapus kategori.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function read_lead()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return "Unauthorized";
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return "Akses ditolak.";
        }

        $lead_id = udecode($this->request->getGet('field_id') ?? $this->request->getGet('user_id'));
        $type = $this->request->getGet('type');

        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCategoriesModel = new CrmCategoriesModel();
        $CrmLeadsFollowupModel = new CrmLeadsFollowupModel();

        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return "Prospek tidak ditemukan.";
        }

        $categories = $CrmCategoriesModel->where('company_id', $ctx['company_id'])
            ->orWhere('company_id', 0)
            ->findAll();

        $followups = $CrmLeadsFollowupModel->select('ci_crm_leads_followup.*, ci_erp_users.first_name, ci_erp_users.last_name')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_crm_leads_followup.created_by', 'left')
            ->where('lead_id', $lead_id)
            ->orderBy('followup_id', 'DESC')
            ->findAll();

        $data = [
            'lead' => $lead,
            'categories' => $categories,
            'followups' => $followups,
            'type' => $type
        ];

        return view('erp/crm_leads/dialog_lead', $data);
    }

    public function read_category()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return "Unauthorized";
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return "Akses ditolak.";
        }

        $category_id = udecode($this->request->getGet('field_id'));
        $CrmCategoriesModel = new CrmCategoriesModel();

        $category = $CrmCategoriesModel->where('category_id', $category_id)->first();
        if (!$category) {
            return "Kategori tidak ditemukan.";
        }

        $data = [
            'category' => $category
        ];

        return view('erp/crm_leads/dialog_category', $data);
    }

    public function add_followup()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk menambah catatan follow-up.', 'csrf_hash' => csrf_hash()]);
        }

        $lead_id = $this->request->getPost('lead_id');
        $notes = $this->request->getPost('notes');
        $status = $this->request->getPost('status');
        $next_followup = $this->request->getPost('next_followup') ?: null;

        if (empty($notes) || empty($status)) {
            return $this->response->setJSON(['error' => 'Catatan dan Status wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmLeadsFollowupModel = new CrmLeadsFollowupModel();
        $CrmLeadsModel = new CrmLeadsModel();

        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $data_followup = [
            'lead_id' => $lead_id,
            'company_id' => $ctx['company_id'],
            'notes' => $notes,
            'status_updated' => $status,
            'next_followup' => $next_followup,
            'created_at' => date('Y-m-d H:i:s'),
            'created_by' => $ctx['user_id']
        ];

        if ($CrmLeadsFollowupModel->insert($data_followup)) {
            // Update Lead state
            $update_lead = [
                'status' => $status,
                'last_followup' => date('Y-m-d H:i:s'),
                'next_followup' => $next_followup
            ];
            
            // If we have AI summary, update that too
            $ai_sum = $this->request->getPost('ai_summary_trigger');
            if ($ai_sum == 1) {
                // Generate a quick AI summary
                $summary = $this->generate_ai_followup_summary($lead, $notes);
                if (!empty($summary)) {
                    $update_lead['ai_summary'] = $summary;
                }
            }

            $CrmLeadsModel->update($lead_id, $update_lead);

            return $this->response->setJSON(['result' => 'Follow-up log berhasil disimpan.', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menyimpan follow-up log.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function send_wa($id)
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return "Unauthorized";
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return "Akses ditolak.";
        }

        $CrmLeadsModel = new CrmLeadsModel();
        $lead = $CrmLeadsModel->where('lead_id', $id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return "Lead tidak ditemukan.";
        }

        // WhatsApp number formatting (replace leading 0 with 62)
        $phone = trim($lead['contact_number']);
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }

        // Check if there is an AI draft message prepared. If not, generate a standard message template.
        $message = $lead['ai_draft_message'];
        if (empty($message)) {
            $message = "Halo Kak " . $lead['client_name'] . " dari " . ($lead['company_name'] ?? 'Perusahaan') . ",\n\nPerkenalkan saya dari Tim Istana Komputer. Kami ingin menanyakan perihal kebutuhan IT, rental laptop, atau program pengadaan yang bisa kami bantu kerja samakan. Terima kasih.";
        }

        // Log this action in follow-up history
        $CrmLeadsFollowupModel = new CrmLeadsFollowupModel();
        $CrmLeadsFollowupModel->insert([
            'lead_id' => $lead['lead_id'],
            'company_id' => $ctx['company_id'],
            'notes' => 'Mengirim pesan WhatsApp (Klik Tombol WhatsApp)',
            'status_updated' => 'Sudah WhatsApp',
            'next_followup' => $lead['next_followup'],
            'created_at' => date('Y-m-d H:i:s'),
            'created_by' => $ctx['user_id']
        ]);

        // Update lead status
        $CrmLeadsModel->update($lead['lead_id'], [
            'status' => 'Sudah WhatsApp',
            'last_followup' => date('Y-m-d H:i:s'),
            'whatsapp_status' => 'Sent'
        ]);

        // Redirect to wa.me
        $url = "https://wa.me/" . $phone . "?text=" . urlencode($message);
        return redirect()->to($url);
    }

    public function ai_generate_draft()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $lead_id = $this->request->getPost('lead_id');
        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCategoriesModel = new CrmCategoriesModel();

        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.']);
        }

        $cat = $CrmCategoriesModel->find($lead['category_id']);
        $catName = $cat ? $cat['name'] : 'Lainnya';

        $systemPrompt = "Kamu adalah Marketing Copywriter profesional untuk Istana Komputer (vendor IT, Rental Laptop, PC & Gadget, Servis & Maintenance). Tugasmu adalah menyusun draft pesan penawaran WhatsApp pertama yang SANGAT MENARIK, ramah, persuasif, ringkas, dan disesuaikan secara khusus berdasarkan kategori calon pelanggan.\n\n"
            . "PROSPEK DETIL:\n"
            . "- Nama Penerima: {$lead['client_name']}\n"
            . "- Nama Perusahaan/Instansi: " . ($lead['company_name'] ?? 'Tidak Diketahui') . "\n"
            . "- Kategori Prospek: {$catName} (Sesuaikan gaya bahasa: Formal untuk BUMN/Instansi, kreatif/semi-formal untuk EO/WO/Kampus)\n"
            . "- Lokasi: " . ($lead['city'] ?? 'Indonesia') . "\n"
            . "- Catatan Prospek: " . ($lead['notes'] ?? 'Ingin bekerja sama pengadaan/rental laptop') . "\n\n"
            . "ATURAN:\n"
            . "- Buatlah pesan yang ramah, tidak terlalu kaku, gunakan bullet points jika memaparkan layanan.\n"
            . "- Layanan Utama Istana Komputer: Rental Laptop bulanan/tahunan/event, pengadaan komputer kantor, maintenance IT.\n"
            . "- Jangan sertakan format markdown apa pun (seperti asterisks), cukup gunakan baris baru \\n secara rapi agar mudah di-copy ke WhatsApp.";

        $draft = $this->_callGemini($systemPrompt, "Buat draf pesan WhatsApp pembuka untuk prospect tersebut.");
        
        if (!empty($draft)) {
            $CrmLeadsModel->update($lead_id, ['ai_draft_message' => $draft]);
            return $this->response->setJSON(['success' => true, 'draft' => $draft]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal terhubung dengan layanan AI. Silakan coba lagi.']);
        }
    }

    public function ai_generate_score()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $lead_id = $this->request->getPost('lead_id');
        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCategoriesModel = new CrmCategoriesModel();

        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.']);
        }

        $cat = $CrmCategoriesModel->find($lead['category_id']);
        $catName = $cat ? $cat['name'] : 'Lainnya';

        $systemPrompt = "Kamu adalah Lead Scoring AI system. Tugasmu adalah menganalisis data profil prospek dan menentukan Lead Quality Score (0 sampai 100) dan ringkasan penilaian potensi prospek (misal: 'Potensi Tinggi untuk Rental Laptop Event', dll).\n\n"
            . "PROSPEK DETIL:\n"
            . "- Nama Client: {$lead['client_name']}\n"
            . "- Nama Perusahaan: " . ($lead['company_name'] ?? 'Tidak Diketahui') . "\n"
            . "- Kategori Prospek: {$catName}\n"
            . "- Kota: " . ($lead['city'] ?? '-') . "\n"
            . "- Website: " . ($lead['website'] ?? '-') . "\n"
            . "- Catatan Prospek: " . ($lead['notes'] ?? '-') . "\n\n"
            . "KRITERIA SCORING:\n"
            . "- Nilai Tinggi (80-100): Perusahaan besar, BUMN, Instansi pemerintah, Event Organizer besar, atau yang memiliki catatan kebutuhan laptop/IT yang jelas.\n"
            . "- Nilai Menengah (40-79): Wedding organizer, Tempat les, Sekolah, Kampus, atau profil menengah.\n"
            . "- Nilai Rendah (0-39): Informasi kosong/minimal, tidak ada nama perusahaan, atau minim kontak.\n\n"
            . "FORMAT OUTPUT:\n"
            . "Harus berupa format JSON string berikut, jangan sertakan teks pembuka atau penutup:\n"
            . '{"score": 85, "reason": "Alasan singkat mengapa nilai ini diberikan dan potensi bisnisnya"}\n';

        $resString = $this->_callGemini($systemPrompt, "Berikan skor prospek.");
        
        // Parse JSON
        $score = 30;
        $reason = "Kurang informasi profil.";
        
        $cleaned = trim($resString);
        if (preg_match('/^```json\s*(.+?)\s*```$/is', $cleaned, $matches)) {
            $cleaned = trim($matches[1]);
        }
        $parsed = json_decode($cleaned, true);
        if ($parsed) {
            $score = intval($parsed['score'] ?? 30);
            $reason = $parsed['reason'] ?? '';
        }

        $update_data = [
            'lead_score' => $score,
            'ai_summary' => $reason
        ];

        $CrmLeadsModel->update($lead_id, $update_data);
        return $this->response->setJSON(['success' => true, 'score' => $score, 'reason' => $reason]);
    }

    private function generate_ai_followup_summary($lead, $latest_notes)
    {
        $systemPrompt = "Kamu adalah AI Assistant. Buat ringkasan follow-up dalam 1 kalimat padat (maksimal 20 kata) berdasarkan catatan interaksi terbaru berikut.\n\n"
            . "Klien: {$lead['client_name']} dari " . ($lead['company_name'] ?? '-') . "\n"
            . "Kategori: " . $lead['status'] . "\n"
            . "Catatan Interaksi Terbaru: {$latest_notes}";
            
        return $this->_callGemini($systemPrompt, "Buat ringkasan interaksi.");
    }

    private function _callGemini($systemPrompt, $userPrompt)
    {
        // Get key from .env
        $key = env('GEMINI_API_KEY', '');
        if (empty($key)) {
            // Read config dynamically if exists
            $configFile = ROOTPATH . '../bot/bot_config.json';
            if (file_exists($configFile)) {
                $cfg = json_decode(file_get_contents($configFile), true);
                $provider = $cfg['provider'] ?? '';
                $provCfg  = $cfg['providers'][$provider] ?? [];
                $key = $provCfg['api_key'] ?? '';
            }
        }

        if (empty($key)) {
            return '';
        }

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $systemPrompt . "\n\nPermintaan: " . $userPrompt]]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.5,
                'maxOutputTokens' => 600,
            ]
        ];

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $key;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) {
            return '';
        }

        $res = json_decode($raw, true);
        return $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
    }

    public function import_excel()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->back()->with('error', 'Unauthorized access.');
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads5', staff_role_resource())) {
            return redirect()->back()->with('error', 'Akses ditolak. Anda tidak memiliki izin untuk mengimpor data.');
        }

        $file = $this->request->getFile('file_excel');
        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'File unggahan tidak valid.');
        }

        $targetFolder = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'excel';
        if (!is_dir($targetFolder)) {
            mkdir($targetFolder, 0755, true);
        }
        $newName = $file->getRandomName();
        $file->move($targetFolder, $newName);
        $filepath = $targetFolder . DIRECTORY_SEPARATOR . $newName;

        try {
            $spreadsheet = IOFactory::load($filepath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);
            @unlink($filepath); // clean up file
        } catch (\Exception $e) {
            @unlink($filepath);
            return redirect()->back()->with('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }

        $header = array_shift($rows);
        
        // Find positions of columns in header
        $fieldMap = [
            'nama client'     => 'client_name',
            'client name'     => 'client_name',
            'nama klien'      => 'client_name',
            'client'          => 'client_name',
            
            'nama perusahaan' => 'company_name',
            'perusahaan'      => 'company_name',
            'company'         => 'company_name',
            
            'kategori'        => 'category_name',
            'category'        => 'category_name',
            
            'alamat'          => 'address',
            'address'         => 'address',
            
            'kota'            => 'city',
            'city'            => 'city',
            
            'nomor hp'        => 'contact_number',
            'no hp'           => 'contact_number',
            'nomor telp'      => 'contact_number',
            'phone'           => 'contact_number',
            'hp'              => 'contact_number',
            
            'email'           => 'email',
            'mail'            => 'email',
            
            'website'         => 'website',
            'web'             => 'website',
            
            'catatan'         => 'notes',
            'notes'           => 'notes',
            'description'     => 'notes',
            'deskripsi'       => 'notes'
        ];

        $colIndexes = [];
        foreach ($header as $colKey => $colHeaderName) {
            $normalizedHeader = strtolower(trim($colHeaderName));
            if (isset($fieldMap[$normalizedHeader])) {
                $colIndexes[$fieldMap[$normalizedHeader]] = $colKey;
            }
        }

        // Validate minimal headers: Nama Client & Nomor HP
        if (!isset($colIndexes['client_name']) || !isset($colIndexes['contact_number'])) {
            return redirect()->back()->with('error', 'Format file salah. Kolom minimal harus berisi "Nama Client" dan "Nomor HP".');
        }

        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCategoriesModel = new CrmCategoriesModel();

        // Retrieve existing categories database cache to avoid redundant queries
        $cats = $CrmCategoriesModel->where('company_id', $ctx['company_id'])
            ->orWhere('company_id', 0)
            ->findAll();
        $catCache = [];
        foreach ($cats as $c) {
            $catCache[strtolower(trim($c['name']))] = $c['category_id'];
        }

        // Retrieve existing phone & emails for duplication checks
        $existingLeads = $CrmLeadsModel->where('company_id', $ctx['company_id'])->findAll();
        $existingPhones = [];
        $existingEmails = [];
        foreach ($existingLeads as $l) {
            $existingPhones[trim($l['contact_number'])] = true;
            if (!empty($l['email'])) {
                $existingEmails[strtolower(trim($l['email']))] = true;
            }
        }

        $insertedCount = 0;
        $duplicateCount = 0;
        $invalidCount = 0;

        foreach ($rows as $row) {
            $clientName = trim($row[$colIndexes['client_name']] ?? '');
            $contactNumber = trim($row[$colIndexes['contact_number']] ?? '');
            
            // Basic Validation
            if (empty($clientName) || empty($contactNumber)) {
                $invalidCount++;
                continue;
            }

            // Duplication check
            $email = isset($colIndexes['email']) ? strtolower(trim($row[$colIndexes['email']] ?? '')) : '';
            if (isset($existingPhones[$contactNumber])) {
                $duplicateCount++;
                continue;
            }
            if (!empty($email) && isset($existingEmails[$email])) {
                $duplicateCount++;
                continue;
            }

            // Category resolution (dynamic)
            $catName = isset($colIndexes['category_name']) ? trim($row[$colIndexes['category_name']] ?? '') : '';
            $catId = null;
            if (!empty($catName)) {
                $normCatName = strtolower($catName);
                if (isset($catCache[$normCatName])) {
                    $catId = $catCache[$normCatName];
                } else {
                    // Create new dynamic category
                    $catId = $CrmCategoriesModel->insert([
                        'company_id' => $ctx['company_id'],
                        'name' => $catName,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                    $catCache[$normCatName] = $catId;
                }
            } else {
                // Default fallback is "Lainnya" or category_id = null
                if (isset($catCache['lainnya'])) {
                    $catId = $catCache['lainnya'];
                }
            }

            // Populate data
            $leadData = [
                'company_id' => $ctx['company_id'],
                'client_name' => $clientName,
                'company_name' => isset($colIndexes['company_name']) ? trim($row[$colIndexes['company_name']] ?? '') : null,
                'category_id' => $catId,
                'address' => isset($colIndexes['address']) ? trim($row[$colIndexes['address']] ?? '') : null,
                'city' => isset($colIndexes['city']) ? trim($row[$colIndexes['city']] ?? '') : null,
                'contact_number' => $contactNumber,
                'email' => $email ?: null,
                'website' => isset($colIndexes['website']) ? trim($row[$colIndexes['website']] ?? '') : null,
                'notes' => isset($colIndexes['notes']) ? trim($row[$colIndexes['notes']] ?? '') : null,
                'status' => 'Lead Baru',
                'lead_score' => 20, // default starting score
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($CrmLeadsModel->insert($leadData)) {
                $insertedCount++;
                $existingPhones[$contactNumber] = true;
                if (!empty($email)) {
                    $existingEmails[$email] = true;
                }
            } else {
                $invalidCount++;
            }
        }

        $msg = "Proses Impor Selesai. $insertedCount prospek berhasil diimpor.";
        if ($duplicateCount > 0) {
            $msg .= " $duplicateCount data duplikat dilewati.";
        }
        if ($invalidCount > 0) {
            $msg .= " $invalidCount data kosong/tidak valid dilewati.";
        }

        return redirect()->to(site_url('erp/crm-leads'))->with('success', $msg);
    }

    public function download_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/login'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $headers = ["Nama Client", "Nama Perusahaan", "Kategori", "Alamat", "Kota", "Nomor HP", "Email", "Website", "Catatan"];
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }
        
        // Set sample rows
        $rows = [
            ["Budi Santoso", "Event Organizer Megah", "Event Organizer (EO)", "Jl. Melati No. 45", "Surabaya", "081234567890", "budi@eomegah.com", "www.eomegah.com", "Butuh rental 10 laptop Core i5 untuk event akhir bulan"],
            ["Siti Aminah", "SMA Negeri 1", "Sekolah", "Jl. Pendidikan No. 1", "Sidoarjo", "087766554433", "info@sman1.sch.id", "www.sman1.sch.id", "Tanya penawaran pengadaan lab komputer baru"],
            ["Hendra Wijaya", "PT Telkom Indonesia", "BUMN", "Jl. Pahlawan No. 10", "Jakarta", "082199887766", "hendra@telkom.co.id", "www.telkom.co.id", "Kebutuhan sewa tahunan 50 unit laptop i7 untuk karyawan baru"]
        ];
        
        foreach ($rows as $rowIndex => $rowData) {
            foreach ($rowData as $colIndex => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValue($colLetter . ($rowIndex + 2), $val);
            }
        }
        
        // Auto size columns
        foreach (range(1, count($headers)) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        
        // Nonaktifkan zlib compression jika aktif untuk mencegah korupsi data
        if (ini_get('zlib.output_compression')) {
            @ini_set('zlib.output_compression', 'Off');
        }
        
        // Bersihkan semua tingkatan output buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template_import_prospek.xlsx"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        
        $writer->save('php://output');
        exit();
    }
}
