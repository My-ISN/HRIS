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

        $this->ensure_crm_leads_source_columns();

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

        // Fetch staff list for the "Diklik oleh Staff" filter
        $data['staff_members_filter'] = \Config\Database::connect()->table('ci_erp_users')
            ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name')
            ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id', 'inner')
            ->where('ci_erp_users.company_id', $ctx['company_id'])
            ->where('ci_erp_users.is_active', 1)
            ->orderBy('ci_erp_users.first_name', 'ASC')
            ->get()->getResultArray();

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

        // 4b. Prospek baru DITAMBAHKAN hari ini, dan breakdown oleh staff siapa saja
        $data['today_new_leads'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('DATE(created_at)', $today)
            ->countAllResults();

        $todayByStaffRows = $db->table('ci_crm_leads cl')
            ->select('cl.created_by, COUNT(cl.lead_id) as total, CONCAT(u.first_name, " ", u.last_name) as staff_name')
            ->join('ci_erp_users u', 'u.user_id = cl.created_by', 'left')
            ->where('cl.company_id', $ctx['company_id'])
            ->where('DATE(cl.created_at)', $today)
            ->groupBy('cl.created_by')
            ->orderBy('total', 'DESC')
            ->get()->getResultArray();

        $data['today_new_leads_by_staff'] = [];
        foreach ($todayByStaffRows as $row) {
            $name = !empty($row['created_by']) && !empty(trim($row['staff_name'] ?? ''))
                ? trim($row['staff_name'])
                : 'Tidak diketahui';
            $data['today_new_leads_by_staff'][] = [
                'name'  => $name,
                'total' => (int) $row['total'],
            ];
        }

        // 5. Deal
        $data['deal_leads'] = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Deal')
            ->countAllResults();

        // 6. Staff Deal Statistics (Total Deal Bulan Ini & Tahun Ini per Karyawan)
        $current_month = date('Y-m');
        $current_year  = date('Y');

        $staff_members = $db->table('ci_erp_users')
            ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.user_type')
            ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id', 'inner')
            ->where('ci_erp_users.company_id', $ctx['company_id'])
            ->where('ci_erp_users.user_type', 'staff')
            ->where('ci_erp_users.is_active', 1)
            ->get()->getResultArray();

        $admin_exists = false;
        foreach ($staff_members as $sm) {
            if ($sm['user_id'] == $ctx['company_id']) {
                $admin_exists = true;
                break;
            }
        }
        if (!$admin_exists) {
            $admin_user = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name, user_type')
                ->where('user_id', $ctx['company_id'])
                ->get()->getRowArray();
            if ($admin_user) {
                array_unshift($staff_members, $admin_user);
            }
        }

        $staff_deal_stats = [];
        $total_deal_this_month = 0;
        $total_deal_this_year  = 0;

        foreach ($staff_members as $staff) {
            $u_id = $staff['user_id'];
            $full_name = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));
            if (empty($full_name)) {
                $full_name = ($staff['user_type'] == 'company') ? 'Admin Perusahaan' : 'Karyawan #' . $u_id;
            }

            // Count distinct leads updated/followed-up to 'Deal' this month by staff
            $deals_month_followup = $db->table('ci_crm_leads_followup')
                ->select('COUNT(DISTINCT lead_id) as total')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->where('status_updated', 'Deal')
                ->where("DATE_FORMAT(created_at, '%Y-%m')", $current_month)
                ->get()->getRowArray();

            $deal_month_count = intval($deals_month_followup['total'] ?? 0);

            // Count distinct leads updated/followed-up to 'Deal' this year by staff
            $deals_year_followup = $db->table('ci_crm_leads_followup')
                ->select('COUNT(DISTINCT lead_id) as total')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->where('status_updated', 'Deal')
                ->where("DATE_FORMAT(created_at, '%Y')", $current_year)
                ->get()->getRowArray();

            $deal_year_count = intval($deals_year_followup['total'] ?? 0);

            $total_deal_this_month += $deal_month_count;
            $total_deal_this_year  += $deal_year_count;

            $staff_deal_stats[] = [
                'user_id'     => $u_id,
                'name'        => $full_name,
                'user_type'   => $staff['user_type'],
                'deals_month' => $deal_month_count,
                'deals_year'  => $deal_year_count,
            ];
        }

        // Fallback check for overall deals
        $overall_deal_month = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Deal')
            ->where("DATE_FORMAT(updated_at, '%Y-%m')", $current_month)
            ->countAllResults();

        $overall_deal_year = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Deal')
            ->where("DATE_FORMAT(updated_at, '%Y')", $current_year)
            ->countAllResults();

        $data['staff_deal_stats']      = $staff_deal_stats;
        $data['total_deal_this_month'] = max($total_deal_this_month, $overall_deal_month);
        $data['total_deal_this_year']  = max($total_deal_this_year, $overall_deal_year);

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

    public function sales_deals()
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
        $CrmLeadsModel = new CrmLeadsModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        
        $data['title'] = 'Rekap Deal Sales | ' . $xin_system['application_name'];
        $data['path_url'] = 'sales_deals';
        $data['breadcrumbs'] = 'Rekap Deal Sales';

        $db = \Config\Database::connect();
        $current_date  = date('Y-m-d');
        $current_month = date('Y-m');
        $current_year  = date('Y');

        $staff_members = $db->table('ci_erp_users')
            ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.user_type')
            ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id', 'inner')
            ->where('ci_erp_users.company_id', $ctx['company_id'])
            ->where('ci_erp_users.user_type', 'staff')
            ->where('ci_erp_users.is_active', 1)
            ->get()->getResultArray();

        $admin_exists = false;
        foreach ($staff_members as $sm) {
            if ($sm['user_id'] == $ctx['company_id']) {
                $admin_exists = true;
                break;
            }
        }
        if (!$admin_exists) {
            $admin_user = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name, user_type')
                ->where('user_id', $ctx['company_id'])
                ->get()->getRowArray();
            if ($admin_user) {
                array_unshift($staff_members, $admin_user);
            }
        }

        $staff_deal_stats = [];
        $total_deal_this_month     = 0;
        $total_deal_this_year      = 0;
        $total_followup_today      = 0;
        $total_followup_this_month = 0;
        $total_followup_this_year  = 0;
        $total_followup_overall    = 0;

        $has_cust_followup_table = $db->tableExists('ci_crm_customer_followup');

        foreach ($staff_members as $staff) {
            $u_id = $staff['user_id'];
            $full_name = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));
            if (empty($full_name)) {
                $full_name = ($staff['user_type'] == 'company') ? 'Admin Perusahaan' : 'Karyawan #' . $u_id;
            }

            // Deal Bulan Ini
            $deals_month_followup = $db->table('ci_crm_leads_followup')
                ->select('COUNT(DISTINCT lead_id) as total')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->where('status_updated', 'Deal')
                ->where("DATE_FORMAT(created_at, '%Y-%m')", $current_month)
                ->get()->getRowArray();

            $deal_month_count = intval($deals_month_followup['total'] ?? 0);

            // Deal Tahun Ini
            $deals_year_followup = $db->table('ci_crm_leads_followup')
                ->select('COUNT(DISTINCT lead_id) as total')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->where('status_updated', 'Deal')
                ->where("DATE_FORMAT(created_at, '%Y')", $current_year)
                ->get()->getRowArray();

            $deal_year_count = intval($deals_year_followup['total'] ?? 0);

            // Total Follow-up Hari Ini (Leads + Customers)
            $fu_today_lead = $db->table('ci_crm_leads_followup')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->where("DATE_FORMAT(created_at, '%Y-%m-%d')", $current_date)
                ->countAllResults();

            $fu_today_cust = 0;
            if ($has_cust_followup_table) {
                $fu_today_cust = $db->table('ci_crm_customer_followup')
                    ->where('company_id', $ctx['company_id'])
                    ->where('created_by', $u_id)
                    ->where("DATE_FORMAT(created_at, '%Y-%m-%d')", $current_date)
                    ->countAllResults();
            }
            $followup_today_count = $fu_today_lead + $fu_today_cust;

            // Total Follow-up Bulan Ini (Leads + Customers)
            $fu_month_lead = $db->table('ci_crm_leads_followup')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->where("DATE_FORMAT(created_at, '%Y-%m')", $current_month)
                ->countAllResults();

            $fu_month_cust = 0;
            if ($has_cust_followup_table) {
                $fu_month_cust = $db->table('ci_crm_customer_followup')
                    ->where('company_id', $ctx['company_id'])
                    ->where('created_by', $u_id)
                    ->where("DATE_FORMAT(created_at, '%Y-%m')", $current_month)
                    ->countAllResults();
            }
            $followup_month_count = $fu_month_lead + $fu_month_cust;

            // Total Follow-up Tahun Ini (Leads + Customers)
            $fu_year_lead = $db->table('ci_crm_leads_followup')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->where("DATE_FORMAT(created_at, '%Y')", $current_year)
                ->countAllResults();

            $fu_year_cust = 0;
            if ($has_cust_followup_table) {
                $fu_year_cust = $db->table('ci_crm_customer_followup')
                    ->where('company_id', $ctx['company_id'])
                    ->where('created_by', $u_id)
                    ->where("DATE_FORMAT(created_at, '%Y')", $current_year)
                    ->countAllResults();
            }
            $followup_year_count = $fu_year_lead + $fu_year_cust;

            // Total Follow-up Akumulasi (Leads + Customers)
            $fu_all_lead = $db->table('ci_crm_leads_followup')
                ->where('company_id', $ctx['company_id'])
                ->where('created_by', $u_id)
                ->countAllResults();

            $fu_all_cust = 0;
            if ($has_cust_followup_table) {
                $fu_all_cust = $db->table('ci_crm_customer_followup')
                    ->where('company_id', $ctx['company_id'])
                    ->where('created_by', $u_id)
                    ->countAllResults();
            }
            $followup_total_count = $fu_all_lead + $fu_all_cust;

            $total_deal_this_month     += $deal_month_count;
            $total_deal_this_year      += $deal_year_count;
            $total_followup_today      += $followup_today_count;
            $total_followup_this_month += $followup_month_count;
            $total_followup_this_year  += $followup_year_count;
            $total_followup_overall    += $followup_total_count;

            $staff_deal_stats[] = [
                'user_id'          => $u_id,
                'name'             => $full_name,
                'user_type'        => $staff['user_type'],
                'deals_month'      => $deal_month_count,
                'deals_year'       => $deal_year_count,
                'followups_today'  => $followup_today_count,
                'followups_month'  => $followup_month_count,
                'followups_year'   => $followup_year_count,
                'total_followups'  => $followup_total_count,
            ];
        }

        // ORDER BY staff dengan follow-up terbanyak
        usort($staff_deal_stats, function($a, $b) {
            if ($b['total_followups'] === $a['total_followups']) {
                if ($b['followups_year'] === $a['followups_year']) {
                    if ($b['followups_month'] === $a['followups_month']) {
                        if ($b['followups_today'] === $a['followups_today']) {
                            return $b['deals_month'] <=> $a['deals_month'];
                        }
                        return $b['followups_today'] <=> $a['followups_today'];
                    }
                    return $b['followups_month'] <=> $a['followups_month'];
                }
                return $b['followups_year'] <=> $a['followups_year'];
            }
            return $b['total_followups'] <=> $a['total_followups'];
        });

        $overall_deal_month = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Deal')
            ->where("DATE_FORMAT(updated_at, '%Y-%m')", $current_month)
            ->countAllResults();

        $overall_deal_year = $CrmLeadsModel->where('company_id', $ctx['company_id'])
            ->where('status', 'Deal')
            ->where("DATE_FORMAT(updated_at, '%Y')", $current_year)
            ->countAllResults();

        // Overall follow-up across company
        $company_fu_today_lead = $db->table('ci_crm_leads_followup')
            ->where('company_id', $ctx['company_id'])
            ->where("DATE_FORMAT(created_at, '%Y-%m-%d')", $current_date)
            ->countAllResults();
        $company_fu_today_cust = $has_cust_followup_table ? $db->table('ci_crm_customer_followup')
            ->where('company_id', $ctx['company_id'])
            ->where("DATE_FORMAT(created_at, '%Y-%m-%d')", $current_date)
            ->countAllResults() : 0;
        $overall_fu_today = $company_fu_today_lead + $company_fu_today_cust;

        $company_fu_month_lead = $db->table('ci_crm_leads_followup')
            ->where('company_id', $ctx['company_id'])
            ->where("DATE_FORMAT(created_at, '%Y-%m')", $current_month)
            ->countAllResults();
        $company_fu_month_cust = $has_cust_followup_table ? $db->table('ci_crm_customer_followup')
            ->where('company_id', $ctx['company_id'])
            ->where("DATE_FORMAT(created_at, '%Y-%m')", $current_month)
            ->countAllResults() : 0;
        $overall_fu_month = $company_fu_month_lead + $company_fu_month_cust;

        $company_fu_year_lead = $db->table('ci_crm_leads_followup')
            ->where('company_id', $ctx['company_id'])
            ->where("DATE_FORMAT(created_at, '%Y')", $current_year)
            ->countAllResults();
        $company_fu_year_cust = $has_cust_followup_table ? $db->table('ci_crm_customer_followup')
            ->where('company_id', $ctx['company_id'])
            ->where("DATE_FORMAT(created_at, '%Y')", $current_year)
            ->countAllResults() : 0;
        $overall_fu_year = $company_fu_year_lead + $company_fu_year_cust;

        $company_fu_total_lead = $db->table('ci_crm_leads_followup')
            ->where('company_id', $ctx['company_id'])
            ->countAllResults();
        $company_fu_total_cust = $has_cust_followup_table ? $db->table('ci_crm_customer_followup')
            ->where('company_id', $ctx['company_id'])
            ->countAllResults() : 0;
        $overall_fu_total = $company_fu_total_lead + $company_fu_total_cust;

        $data['staff_deal_stats']          = $staff_deal_stats;
        $data['total_deal_this_month']     = max($total_deal_this_month, $overall_deal_month);
        $data['total_deal_this_year']      = max($total_deal_this_year, $overall_deal_year);
        $data['total_followup_today']      = max($total_followup_today, $overall_fu_today);
        $data['total_followup_this_month'] = max($total_followup_this_month, $overall_fu_month);
        $data['total_followup_this_year']  = max($total_followup_this_year, $overall_fu_year);
        $data['total_followup_overall']    = max($total_followup_overall, $overall_fu_total);

        $data['subview'] = view('erp/crm_leads/sales_deals_list', $data);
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

        $this->ensure_crm_leads_source_columns();

        $CrmLeadsModel = new CrmLeadsModel();

        // Grab filters from request
        $category_id = $this->request->getGet('category_id');
        $status = $this->request->getGet('status');
        $city = $this->request->getGet('city');
        $staff_id = $this->request->getGet('staff_id');

        $builder = $CrmLeadsModel->builder();
        $builder->select('ci_crm_leads.*, ci_crm_categories.name as category_name, CONCAT(wa_user.first_name, " ", wa_user.last_name) as wa_clicked_by_name');
        $builder->join('ci_crm_categories', 'ci_crm_categories.category_id = ci_crm_leads.category_id', 'left');
        $builder->join('ci_erp_users wa_user', 'wa_user.user_id = ci_crm_leads.wa_clicked_by', 'left');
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
        if (!empty($staff_id)) {
            $builder->where('ci_crm_leads.wa_clicked_by', $staff_id);
        }

        $leads = $builder->orderBy('lead_id', 'DESC')->get()->getResultArray();
        
        $data = [];
        $limitWords = function($str, $max = 4) {
            $str = trim($str ?? '');
            if (empty($str)) return '';
            $words = preg_split('/\s+/', $str);
            if (count($words) > $max) {
                return implode(' ', array_slice($words, 0, $max)) . '...';
            }
            return $str;
        };

        foreach ($leads as $r) {
            $leadIdEnc = uencode($r['lead_id']);

            $rawClient  = trim($r['client_name'] ?? '');
            $rawCompany = trim($r['company_name'] ?? '');

            $clientNameDisplay = !empty($rawClient) ? esc($limitWords($rawClient, 4)) : '-';
            
            $subtextHtml = '';
            if (!empty($rawCompany) && strtolower($rawCompany) !== strtolower($rawClient)) {
                $companyDisplay = esc($limitWords($rawCompany, 4));
                $subtextHtml = '<br><small class="text-muted" title="' . esc($rawCompany) . '">' . $companyDisplay . '</small>';
            }

            // View / Edit / Convert / Delete buttons
            $convertBtn = ($ctx['user_type'] == 'company' || in_array('crm_customers2', staff_role_resource())) 
                ? '<a href="'.site_url('erp/crm-customers/import-lead/'.$r['lead_id']).'" class="btn btn-sm btn-success icon-btn waves-effect waves-light" title="Jadikan CRM Customer (Rutin 3 Bulan)"><i class="feather icon-user-check"></i></a>' 
                : '';

            $actions = '
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-sm btn-info icon-btn waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'.$leadIdEnc.'" title="Detail & Follow-up"><i class="feather icon-eye"></i></button>
                    ' . $convertBtn . '
                    <button type="button" class="btn btn-sm btn-primary icon-btn waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="'.$leadIdEnc.'" title="Edit"><i class="feather icon-edit"></i></button>
                    <button type="button" class="btn btn-sm btn-danger icon-btn waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'.$leadIdEnc.'" title="Delete"><i class="feather icon-trash-2"></i></button>
                </div>';

            // WhatsApp action button (only when a phone number exists)
            $waBtn = '';
            if (!empty($r['contact_number'])) {
                $waBtn = '<a href="javascript:void(0)" onclick="openCrmWaTab(\''.site_url('erp/crm-leads/send-wa/'.$r['lead_id']).'\')" class="badge badge-light-success ml-1" style="font-size: 80%; padding: 4px 6px; vertical-align: middle;"><i class="fab fa-whatsapp"></i> Chat</a>';

                // Show who last clicked the Chat WA button for this lead
                if (!empty($r['wa_clicked_by']) && !empty($r['wa_clicked_by_name']) && trim($r['wa_clicked_by_name']) !== '') {
                    $clickedAt = !empty($r['wa_clicked_at']) ? date('d M H:i', strtotime($r['wa_clicked_at'])) : '';
                    $waBtn .= '<br><small class="text-muted" style="font-size: 70%;" title="Diklik pada '.esc($clickedAt).'"><i class="feather icon-check-circle text-success"></i> '.esc(trim($r['wa_clicked_by_name'])).'</small>';
                }
            }

            // Email action button (only when an email exists) - opens preview modal via JS
            $emailBtn = '';
            if (!empty($r['email'])) {
                $emailBtn = '<a href="javascript:void(0)" onclick="openEmailPreview(\''.$leadIdEnc.'\')" class="badge badge-light-primary ml-1" style="font-size: 80%; padding: 4px 6px; vertical-align: middle;" title="Kirim Email"><i class="feather icon-mail"></i> Email</a>';
            }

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

            $contactDisplay = (!empty($r['contact_number']) ? esc($r['contact_number']) : '<span class="text-muted">-</span>') . ' ' . $waBtn . ' ' . $emailBtn;
            $contactDisplay .= '<div class="mt-1">' . $statusBadge . '</div>';

            $data[] = [
                '<b title="' . esc($rawClient) . '">' . $clientNameDisplay . '</b>' . $subtextHtml,
                '<span class="badge badge-light-dark">' . esc($r['category_name'] ?? 'Lainnya') . '</span>',
                $contactDisplay,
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

            $templatePreview = !empty($r['template_wa']) 
                ? '<span class="text-dark font-weight-bold" data-toggle="tooltip" title="'.esc($r['template_wa']).'"><i class="fab fa-whatsapp text-success mr-1"></i>'.esc(mb_strimwidth($r['template_wa'], 0, 45, '...')).'</span>'
                : '<span class="text-muted font-italic"><i class="feather icon-minus-circle mr-1"></i> Default AI</span>';

            $data[] = [
                esc($r['name']),
                $templatePreview,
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

        $this->ensure_crm_leads_source_columns();
        $CrmLeadsModel = new CrmLeadsModel();

        $client_name = $this->request->getPost('client_name');
        $contact_number = $this->request->getPost('contact_number');
        $email = $this->request->getPost('email');

        if (empty($client_name)) {
            return $this->response->setJSON(['error' => 'Nama Client wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        if (!empty($contact_number)) {
            if (!$this->is_valid_wa_number($contact_number)) {
                return $this->response->setJSON(['error' => 'Nomor HP tidak valid atau bukan nomor WhatsApp (harus nomor seluler diawali 08 / 628).', 'csrf_hash' => csrf_hash()]);
            }
            $contact_number = $this->clean_phone_number($contact_number);

            // Duplicate checks
            $check_phone = $CrmLeadsModel->where('company_id', $ctx['company_id'])
                ->where('contact_number', $contact_number)
                ->first();
            if ($check_phone) {
                return $this->response->setJSON(['error' => 'Nomor HP sudah terdaftar di database prospek.', 'csrf_hash' => csrf_hash()]);
            }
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
            'created_by' => $ctx['user_id'],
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
        
        if (empty($client_name)) {
            return $this->response->setJSON(['error' => 'Nama Client wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        if (!empty($contact_number)) {
            if (!$this->is_valid_wa_number($contact_number)) {
                return $this->response->setJSON(['error' => 'Nomor HP tidak valid atau bukan nomor WhatsApp (harus nomor seluler diawali 08 / 628).', 'csrf_hash' => csrf_hash()]);
            }
            $contact_number = $this->clean_phone_number($contact_number);

            // Duplicate checks
            $check_phone = $CrmLeadsModel->where('company_id', $ctx['company_id'])
                ->where('contact_number', $contact_number)
                ->where('lead_id !=', $lead_id)
                ->first();
            if ($check_phone) {
                return $this->response->setJSON(['error' => 'Nomor HP sudah digunakan oleh lead lain.', 'csrf_hash' => csrf_hash()]);
            }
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

        // Auto ensure template_wa column exists in DB table
        try {
            $db = \Config\Database::connect();
            $fields = $db->getFieldNames('ci_crm_categories');
            if (!in_array('template_wa', $fields)) {
                $db->query("ALTER TABLE `ci_crm_categories` ADD COLUMN `template_wa` TEXT NULL DEFAULT NULL AFTER `name`");
            }
        } catch (\Throwable $e) {}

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

        $template_wa = trim($this->request->getPost('template_wa') ?? '');
        $data = [
            'company_id' => $ctx['company_id'],
            'name' => $name,
            'template_wa' => !empty($template_wa) ? $template_wa : null,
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

        // Auto ensure template_wa column exists in DB table
        try {
            $db = \Config\Database::connect();
            $fields = $db->getFieldNames('ci_crm_categories');
            if (!in_array('template_wa', $fields)) {
                $db->query("ALTER TABLE `ci_crm_categories` ADD COLUMN `template_wa` TEXT NULL DEFAULT NULL AFTER `name`");
            }
        } catch (\Throwable $e) {}

        $CrmCategoriesModel = new CrmCategoriesModel();
        
        $category_id = $this->request->getPost('category_id');
        $name = trim($this->request->getPost('name') ?? '');
        
        if (empty($name)) {
            return $this->response->setJSON(['error' => 'Nama kategori wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $check = $CrmCategoriesModel->where('name', $name)
            ->groupStart()
                ->where('company_id', $ctx['company_id'])
                ->orWhere('company_id', 0)
            ->groupEnd()
            ->where('category_id !=', $category_id)
            ->first();
        if ($check) {
            return $this->response->setJSON(['error' => 'Kategori ini sudah ada.', 'csrf_hash' => csrf_hash()]);
        }

        $template_wa = trim($this->request->getPost('template_wa') ?? '');
        $data = [
            'name' => $name,
            'template_wa' => !empty($template_wa) ? $template_wa : null
        ];

        if ($CrmCategoriesModel->update($category_id, $data) !== false) {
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

        // Only use the saved AI draft when explicitly requested (e.g. "Kirim WA" button inside
        // the lead detail modal, after the user reviewed/edited the AI draft there). Otherwise
        // (plain "Chat" button in the leads table) always use the staff/company chat template,
        // so messages stay consistent instead of silently depending on whether this lead happened
        // to have a leftover AI draft from an earlier session.
        $useDraft = $this->request->getGet('use_draft') == '1';
        $message = $useDraft ? $lead['ai_draft_message'] : '';
        if (empty($message)) {
            $this->ensure_chat_templates_table();
            $db = \Config\Database::connect();

            // Priority: this staff's own default -> any template assigned to this staff ->
            // company-wide default -> any company-wide template -> hardcoded fallback below.
            $tmpl = $db->table('ci_crm_chat_templates')
                ->where('company_id', $ctx['company_id'])
                ->where('staff_user_id', $ctx['user_id'])
                ->where('is_default', 1)
                ->get()->getRowArray();

            if (!$tmpl) {
                $tmpl = $db->table('ci_crm_chat_templates')
                    ->where('company_id', $ctx['company_id'])
                    ->where('staff_user_id', $ctx['user_id'])
                    ->orderBy('template_id', 'DESC')
                    ->get()->getRowArray();
            }

            if (!$tmpl) {
                $tmpl = $db->table('ci_crm_chat_templates')
                    ->where('company_id', $ctx['company_id'])
                    ->where('staff_user_id', null)
                    ->where('is_default', 1)
                    ->get()->getRowArray();
            }

            if (!$tmpl) {
                $tmpl = $db->table('ci_crm_chat_templates')
                    ->where('company_id', $ctx['company_id'])
                    ->where('staff_user_id', null)
                    ->get()->getRowArray();
            }

            if ($tmpl && !empty($tmpl['template_content'])) {
                $rawMsg = $tmpl['template_content'];
            } else {
                $rawMsg = "Halo Kak {nama_client} dari {nama_perusahaan},\n\nPerkenalkan saya dari Tim Istana Komputer. Kami ingin menanyakan perihal kebutuhan IT, rental laptop, atau program pengadaan yang bisa kami bantu kerja samakan. Terima kasih.";
            }

            $compName = !empty($lead['company_name']) ? $lead['company_name'] : ($lead['client_name'] . ' Company');
            $message = str_replace(
                ['{nama_client}', '{nama_perusahaan}', '{kategori}', '{kota}', '{alamat}', '{email}'],
                [$lead['client_name'], $compName, $lead['category_name'] ?? '', $lead['city'] ?? '', $lead['address'] ?? '', $lead['email'] ?? ''],
                $rawMsg
            );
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

        // Update lead status + record which staff clicked the Chat WA button
        $this->ensure_crm_leads_source_columns();
        $CrmLeadsModel->update($lead['lead_id'], [
            'status' => 'Sudah WhatsApp',
            'last_followup' => date('Y-m-d H:i:s'),
            'whatsapp_status' => 'Sent',
            'wa_clicked_by' => $ctx['user_id'],
            'wa_clicked_at' => date('Y-m-d H:i:s')
        ]);

        // Plain, reliable redirect straight to wa.me — WhatsApp's own page handles the
        // "open in app vs web" choice far more reliably than we can from here.
        //
        // We tried two client-side tricks to auto-close this tab and both proved
        // unreliable in practice, so they were reverted:
        //  1) Opening wa.me in a second tab and calling .close() on it from here — blocked
        //     by browsers once that tab navigates to a different origin (whatsapp.com).
        //  2) Trying the "whatsapp://" app-protocol link and watching for a blur/
        //     visibilitychange event to infer the app opened — false-positives constantly,
        //     because the browser's own "Open WhatsApp?" permission prompt also triggers
        //     blur, so the tab closed itself before the user could even confirm it.
        //
        // The actual fix for tabs piling up lives on the frontend: every "Chat" button
        // opens this URL into one reusable named window (window.open(url,
        // 'crm_wa_chat_window')) instead of a fresh tab each time, so repeated clicks
        // reuse a single WhatsApp tab rather than stacking up new ones.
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

        $lead_id      = $this->request->getPost('lead_id');
        $topic        = $this->request->getPost('topic') ?? 'penawaran_rental';
        $custom_topic = $this->request->getPost('custom_topic') ?? '';

        $topic_descriptions = [
            'sapaan_awal'       => 'Penyapaan awal, perkenalan ramah, dan penawaran kerja sama IT / Rental Laptop',
            'penawaran_rental'   => 'Penawaran rental laptop, PC desktop, & gadget untuk operasional kantor, instansi, atau event',
            'followup_penawaran' => 'Follow up penawaran IT / rental laptop yang telah dikirimkan sebelumnya dengan menanyakan progres',
            'promo_khusus'       => 'Informasi promo khusus harga pengadaan & sewa laptop bulan ini dengan benefit terbaik',
        ];
        $chosen_topic = !empty($custom_topic) ? $custom_topic : ($topic_descriptions[$topic] ?? $topic);

        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCategoriesModel = new CrmCategoriesModel();

        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.']);
        }

        $cat = $CrmCategoriesModel->find($lead['category_id']);
        $catName = $cat ? $cat['name'] : 'Lainnya';
        $catTemplate = $cat ? ($cat['template_wa'] ?? '') : '';

        $catTemplateInstruction = "";
        if (!empty($catTemplate)) {
            $catTemplateInstruction = "\n- TEMPLATE ACUAN KHUSUS KATEGORI ({$catName}):\n\"{$catTemplate}\"\n"
                . "WAJIB gunakan penawaran/materi dari template acuan kategori di atas sebagai panduan utama, namun susun ulang kata-kata & struktur kalimatnya secara unik, ramah, dan personal untuk {$lead['client_name']} (perusahaan: " . ($lead['company_name'] ?? 'Perusahaan') . ") agar tiap klien menerima pesan yang berbeda-beda.";
        }

        $seed = md5($lead['lead_id'] . microtime());
        $systemPrompt = "Kamu adalah AI Copywriter profesional untuk Istana Komputer (Vendor IT, Rental Laptop/PC, Pengadaan & Servis IT).\n"
            . "Tugasmu: Buatlah 1 draf pesan WhatsApp yang SANGAT ALAMI, RAMAH, HUMANIS, dan UNIK untuk prospek ini berdasarkan TOPIK UTAMA: \"{$chosen_topic}\".\n\n"
            . "INFORMASI PROSPEK:\n"
            . "- Nama Client: {$lead['client_name']}\n"
            . "- Perusahaan/Instansi: " . ($lead['company_name'] ?? 'Perusahaan') . "\n"
            . "- Kategori Prospek: {$catName}\n"
            . "- Kota/Lokasi: " . ($lead['city'] ?? 'Indonesia') . "\n"
            . "- Catatan Prospek: " . ($lead['notes'] ?? '-') . "\n"
            . $catTemplateInstruction . "\n\n"
            . "ATURAN WA ANTI-BOT SPAM (WAJIB DIPATUHI):\n"
            . "1. Maksud dan topik utama HARUS SAMA PERSIS dengan: \"{$chosen_topic}\" dan template acuan kategori jika ada.\n"
            . "2. Namun struktur kalimat, kata pembuka, dan susunan paragraf HARUS UNIK, bervariasi, dan disesuaikan khusus untuk {$lead['client_name']} dari {$lead['company_name']} agar TIDAK terdeteksi sebagai pesan bot/spam broadcast berulang oleh WhatsApp.\n"
            . "3. Gunakan nada bicara yang hangat, profesional (sesuaikan dengan kategori {$catName}).\n"
            . "4. JANGAN gunakan tanda asteriks (*) berlebihan atau format markdown kaku, gunakan baris baru (line breaks) secara rapi untuk WhatsApp. Seed: {$seed}.";

        $draft = $this->_callGemini($systemPrompt, "Buat draf pesan WhatsApp unik untuk prospek tersebut.");
        
        if (!empty($draft)) {
            $CrmLeadsModel->update($lead_id, ['ai_draft_message' => $draft]);
            return $this->response->setJSON(['success' => true, 'draft' => $draft, 'topic' => $chosen_topic]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal terhubung dengan layanan AI. Silakan coba lagi.']);
        }
    }

    public function save_wa_draft()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        $lead_id = $this->request->getPost('lead_id');
        $message = $this->request->getPost('ai_draft_message');

        $CrmLeadsModel = new CrmLeadsModel();
        $lead = $CrmLeadsModel->where('lead_id', $lead_id)->where('company_id', $ctx['company_id'])->first();
        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.']);
        }

        $CrmLeadsModel->update($lead_id, ['ai_draft_message' => $message]);
        return $this->response->setJSON(['success' => true, 'message' => 'Draft WhatsApp berhasil disimpan!']);
    }

    public function ai_generate_bulk_drafts()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $category_id  = $this->request->getPost('category_id');
        $topic        = $this->request->getPost('topic') ?? 'penawaran_rental';
        $custom_topic = $this->request->getPost('custom_topic') ?? '';
        $offset       = intval($this->request->getPost('offset') ?? 0);
        $limit        = intval($this->request->getPost('limit') ?? 5);
        if ($limit < 1 || $limit > 10) $limit = 5;

        $topic_descriptions = [
            'sapaan_awal'       => 'Penyapaan awal, perkenalan ramah, dan penawaran kerja sama IT / Rental Laptop',
            'penawaran_rental'   => 'Penawaran rental laptop, PC desktop, & gadget untuk operasional kantor, instansi, atau event',
            'followup_penawaran' => 'Follow up penawaran IT / rental laptop yang telah dikirimkan sebelumnya dengan menanyakan progres',
            'promo_khusus'       => 'Informasi promo khusus harga pengadaan & sewa laptop bulan ini dengan benefit terbaik',
        ];
        $chosen_topic = !empty($custom_topic) ? $custom_topic : ($topic_descriptions[$topic] ?? $topic);

        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCategoriesModel = new CrmCategoriesModel();

        // Hitung total leads untuk kriteria ini
        $countQuery = $CrmLeadsModel->where('company_id', $ctx['company_id']);
        if (!empty($category_id) && $category_id != 'all') {
            $countQuery->where('category_id', $category_id);
        }
        $total_leads = $countQuery->countAllResults();

        if ($total_leads == 0) {
            return $this->response->setJSON(['error' => 'Tidak ada prospek/lead yang ditemukan pada kriteria tersebut.']);
        }

        // Ambil batch leads sesuai offset & limit
        $dataQuery = $CrmLeadsModel->where('company_id', $ctx['company_id']);
        if (!empty($category_id) && $category_id != 'all') {
            $dataQuery->where('category_id', $category_id);
        }
        $leads = $dataQuery->orderBy('lead_id', 'ASC')->findAll($limit, $offset);

        if (empty($leads)) {
            return $this->response->setJSON([
                'success'     => true,
                'total'       => $total_leads,
                'offset'      => $offset,
                'processed'   => 0,
                'completed'   => true,
                'topic'       => $chosen_topic,
                'results'     => []
            ]);
        }

        // Buat Multi-lead Batch Prompt untuk 1 AI Request saja per batch
        $leads_list_text = "";
        foreach ($leads as $lead) {
            $cat = $CrmCategoriesModel->find($lead['category_id']);
            $catName = $cat ? $cat['name'] : 'Lainnya';
            $catTplNote = (!empty($cat['template_wa'])) ? " | Template Acuan Kategori: \"" . $cat['template_wa'] . "\"" : "";
            $leads_list_text .= "ID: {$lead['lead_id']} | Nama: {$lead['client_name']} | Perusahaan: " . ($lead['company_name'] ?? 'Perusahaan') . " | Kategori: {$catName}{$catTplNote} | Kota: " . ($lead['city'] ?? 'Indonesia') . "\n";
        }

        $seed = md5($offset . microtime());
        $systemPrompt = "Kamu adalah AI Copywriter profesional Istana Komputer (Vendor IT, Rental Laptop/PC).\n"
            . "Tugasmu: Buat 1 draf pesan WhatsApp yang SANGAT UNIK, ALAMI, RAMAH, dan BERVARIASI untuk MASING-MASING prospek dalam daftar berikut berdasarkan TOPIK: \"{$chosen_topic}\".\n\n"
            . "DAFTAR PROSPEK BATCH:\n"
            . $leads_list_text . "\n"
            . "ATURAN WA ANTI-BOT (PENTING):\n"
            . "1. Maksud/topik utama HARUS SAMA PERSIS yaitu \"{$chosen_topic}\" dan template acuan kategori jika tersedia pada prospek tersebut.\n"
            . "2. Namun variasi kalimat, pembuka, dan diksi HARUS BERBEDA untuk setiap prospek (jangan ada 2 prospek dapat kalimat identik agar aman dari spam filter WA).\n"
            . "3. Output WAJIB berupa JSON Array murni berikut tanpa tag markdown:\n"
            . '[{"lead_id": 123, "draft": "isi pesan WA unik..."}, ...]' . "\nSeed: {$seed}";

        $aiRaw = $this->_callBotWAAI($systemPrompt, "Buat variasi pesan WA untuk daftar prospek batch tersebut dalam format JSON Array.");

        // Parse Batch JSON Response
        $drafts_map = [];
        $cleaned = trim($aiRaw);
        if (preg_match('/^```json\s*(.+?)\s*```$/is', $cleaned, $matches)) {
            $cleaned = trim($matches[1]);
        }
        $parsed = json_decode($cleaned, true);
        if (is_array($parsed)) {
            foreach ($parsed as $item) {
                if (isset($item['lead_id']) && !empty($item['draft'])) {
                    $drafts_map[$item['lead_id']] = trim($item['draft']);
                }
            }
        }

        $processed = [];
        foreach ($leads as $lead) {
            $draft = $drafts_map[$lead['lead_id']] ?? '';

            // Fallback jika batch JSON missed lead ini
            if (empty($draft)) {
                $cat = $CrmCategoriesModel->find($lead['category_id']);
                $catName = $cat ? $cat['name'] : 'Lainnya';
                $singlePrompt = "Buat 1 pesan WA unik anti-bot untuk {$lead['client_name']} dari " . ($lead['company_name'] ?? 'Perusahaan') . " ({$catName}) tentang topik: \"{$chosen_topic}\". Ramah & profesional.";
                $draft = $this->_callBotWAAI($singlePrompt, "Buat pesan WA singkat.");
            }

            if (empty($draft)) {
                $draft = "Halo Kak " . $lead['client_name'] . " dari " . ($lead['company_name'] ?? 'Perusahaan') . ",\n\nPerkenalkan kami dari Tim Istana Komputer. Ingin menanyakan perihal " . $chosen_topic . ". Apakah ada kebutuhan IT atau rental laptop yang bisa kami bantu? Terima kasih.";
            }

            // Update lead draft di DB
            $CrmLeadsModel->update($lead['lead_id'], ['ai_draft_message' => $draft]);

            // Formatting nomor HP untuk link WA
            $phone = trim($lead['contact_number']);
            $phone = preg_replace('/[^0-9]/', '', $phone);
            if (substr($phone, 0, 1) === '0') {
                $phone = '62' . substr($phone, 1);
            }

            $wa_url = "https://wa.me/" . $phone . "?text=" . urlencode($draft);

            $processed[] = [
                'lead_id'      => $lead['lead_id'],
                'client_name'  => $lead['client_name'],
                'company_name' => $lead['company_name'] ?? '-',
                'phone'        => $lead['contact_number'],
                'draft'        => $draft,
                'wa_url'       => $wa_url
            ];
        }

        $next_offset = $offset + count($leads);
        $completed   = ($next_offset >= $total_leads);

        return $this->response->setJSON([
            'success'     => true,
            'total'       => $total_leads,
            'offset'      => $next_offset,
            'processed'   => count($leads),
            'completed'   => $completed,
            'topic'       => $chosen_topic,
            'results'     => $processed
        ]);
    }

    public function bulk_update_wa_status()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        $lead_ids = $this->request->getPost('lead_ids');
        if (empty($lead_ids) || !is_array($lead_ids)) {
            return $this->response->setJSON(['error' => 'Tidak ada lead yang dipilih.']);
        }

        $CrmLeadsModel = new CrmLeadsModel();
        $CrmLeadsFollowupModel = new CrmLeadsFollowupModel();

        $updated = 0;
        foreach ($lead_ids as $id) {
            $lead = $CrmLeadsModel->where('lead_id', $id)->where('company_id', $ctx['company_id'])->first();
            if ($lead) {
                $CrmLeadsModel->update($id, [
                    'status' => 'Sudah WhatsApp',
                    'last_followup' => date('Y-m-d H:i:s'),
                    'whatsapp_status' => 'Sent'
                ]);

                $CrmLeadsFollowupModel->insert([
                    'lead_id' => $id,
                    'company_id' => $ctx['company_id'],
                    'notes' => 'Mengirim pesan WhatsApp (Bulk Action)',
                    'status_updated' => 'Sudah WhatsApp',
                    'next_followup' => $lead['next_followup'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $ctx['user_id']
                ]);
                $updated++;
            }
        }

        return $this->response->setJSON(['success' => true, 'updated' => $updated]);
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
            
        return $this->_callBotWAAI($systemPrompt, "Buat ringkasan interaksi.");
    }

    private function _callGemini($systemPrompt, $userPrompt)
    {
        return $this->_callBotWAAI($systemPrompt, $userPrompt);
    }

    private function _callBotWAAI($systemPrompt, $userPrompt)
    {
        $ctx = $this->get_company_context();
        $company_id = $ctx['company_id'] ?? 0;

        $db = \Config\Database::connect();
        
        $cfg = null;

        // 1. Ambil config dari ci_bot_wa_config DB table (tabel yang dipakai BotWA.php)
        try {
            $row = $db->table('ci_bot_wa_config')->where('company_id', $company_id)->get()->getRowArray();
            if (!$row) {
                $row = $db->table('ci_bot_wa_config')->get()->getRowArray();
            }
            if ($row && !empty($row['config_json'])) {
                $cfg = json_decode($row['config_json'], true);
            }
        } catch (\Throwable $e) {
            log_message('error', '[CRM AI DB Error] ' . $e->getMessage());
        }

        // 2. Jika tidak ada di DB, baca dari file bot_config.json
        if (!$cfg) {
            $possiblePaths = [
                ROOTPATH . '../bot/bot_config.json',
                FCPATH . '../../bot/bot_config.json',
                ROOTPATH . 'bot/bot_config.json',
            ];
            foreach ($possiblePaths as $bPath) {
                if (file_exists($bPath)) {
                    $cfg = json_decode(file_get_contents($bPath), true);
                    if ($cfg) break;
                }
            }
        }

        $apiKey   = '';
        $model    = '';
        $endpoint = '';
        $provider = '';

        if ($cfg && !empty($cfg['providers'])) {
            $provider = $cfg['provider'] ?? 'deepseek';
            $provCfg  = $cfg['providers'][$provider] ?? [];
            $apiKey   = trim($provCfg['api_key'] ?? '');
            $model    = trim($provCfg['model'] ?? '');
            $endpoint = trim($provCfg['endpoint'] ?? '');

            // Fallback jika provider utama tidak ada API key
            if (empty($apiKey)) {
                foreach ($cfg['providers'] as $pName => $pData) {
                    if (!empty(trim($pData['api_key'] ?? ''))) {
                        $provider = $pName;
                        $apiKey   = trim($pData['api_key'] ?? '');
                        $model    = trim($pData['model'] ?? '');
                        $endpoint = trim($pData['endpoint'] ?? '');
                        break;
                    }
                }
            }
        }

        // 3. Fallback ke OPENAI_API_KEY dari .env
        if (empty($apiKey)) {
            $openaiKey = env('OPENAI_API_KEY', '');
            if (!empty($openaiKey)) {
                $provider = 'openai';
                $apiKey   = $openaiKey;
                $model    = 'gpt-4o-mini';
                $endpoint = 'https://api.openai.com/v1/chat/completions';
            }
        }

        // 4. Fallback ke GEMINI_API_KEY dari .env
        if (empty($apiKey)) {
            $envGeminiKey = env('GEMINI_API_KEY', '');
            if (!empty($envGeminiKey)) {
                return $this->_callGeminiNative($envGeminiKey, 'gemini-1.5-flash', $systemPrompt, $userPrompt);
            }
            log_message('error', '[CRM AI Error] Tidak ada API Key aktif ditemukan di BotWA config maupun .env');
            return '';
        }

        // Jika endpoint Gemini Native REST API
        if (strpos($endpoint, 'generativelanguage.googleapis.com') !== false && strpos($endpoint, '/chat/completions') === false) {
            return $this->_callGeminiNative($apiKey, $model, $systemPrompt, $userPrompt);
        }

        // Default OpenAI-Compatible Endpoints (DeepSeek, Groq, OpenAI, Gemini OpenAI-compatible)
        if (empty($endpoint)) {
            $endpoint = match($provider) {
                'deepseek' => 'https://api.deepseek.com/v1/chat/completions',
                'groq'     => 'https://api.groq.com/openai/v1/chat/completions',
                'openai'   => 'https://api.openai.com/v1/chat/completions',
                'gemini'   => 'https://generativelanguage.googleapis.com/v1/openai/chat/completions',
                default    => 'https://api.deepseek.com/v1/chat/completions'
            };
        }

        if (empty($model)) {
            $model = match($provider) {
                'deepseek' => 'deepseek-chat',
                'groq'     => 'llama-3.1-8b-instant',
                'openai'   => 'gpt-4o-mini',
                'gemini'   => 'gemini-1.5-flash',
                default    => 'deepseek-chat'
            };
        }

        $body = json_encode([
            'model'       => $model,
            'messages'    => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt]
            ],
            'max_tokens'  => 600,
            'temperature' => 0.75
        ]);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($code === 200 && !empty($raw)) {
            $data = json_decode($raw, true);
            if (isset($data['choices'][0]['message']['content'])) {
                return trim($data['choices'][0]['message']['content']);
            }
        }

        log_message('error', "[CRM AI Error] BotWA AI call ($provider) failed HTTP $code: $raw / err: $err");

        // Last fallback: Jika provider yang dicoba gagal, coba OPENAI_API_KEY dari .env (jika ada)
        $openaiKey = env('OPENAI_API_KEY', '');
        if (!empty($openaiKey) && $apiKey !== $openaiKey) {
            $ch = curl_init('https://api.openai.com/v1/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $openaiKey
                ],
                CURLOPT_POSTFIELDS     => json_encode([
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt]
                    ],
                    'max_tokens' => 600
                ]),
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0
            ]);
            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 200 && !empty($raw)) {
                $data = json_decode($raw, true);
                if (isset($data['choices'][0]['message']['content'])) {
                    return trim($data['choices'][0]['message']['content']);
                }
            }
        }

        return '';
    }

    private function _callGeminiNative($key, $model, $systemPrompt, $userPrompt)
    {
        if (empty($model)) {
            $model = 'gemini-1.5-flash';
        }
        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $systemPrompt . "\n\nPermintaan: " . $userPrompt]]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.75,
                'maxOutputTokens' => 600,
            ]
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $key;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 25,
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
        return trim($res['candidates'][0]['content']['parts'][0]['text'] ?? '');
    }

    /**
     * Helper to normalize a single phone string
     */
    private function normalize_single_phone($phoneStr)
    {
        if (empty($phoneStr)) {
            return '';
        }

        // Clean formatting characters but keep digits and leading plus
        $cleaned = preg_replace('/[^\d+]/', '', (string)$phoneStr);

        // Normalize Indonesian country code & zero format
        if (strpos($cleaned, '+62') === 0) {
            $cleaned = '0' . substr($cleaned, 3);
        } elseif (strpos($cleaned, '62') === 0) {
            $cleaned = '0' . substr($cleaned, 2);
        } elseif (strpos($cleaned, '8') === 0 && strlen($cleaned) >= 9 && strlen($cleaned) <= 13) {
            $cleaned = '0' . $cleaned;
        }

        return $cleaned;
    }

    /**
     * Checks if a normalized phone number is a valid mobile WhatsApp number
     */
    private function check_is_mobile_wa($cleaned)
    {
        if (empty($cleaned)) {
            return false;
        }

        // Indonesian Mobile (WhatsApp) numbers start with '08'
        if (strpos($cleaned, '08') === 0) {
            // Exclude toll-free / call center / non-mobile prefixes
            $prefix4 = substr($cleaned, 0, 4);
            if (in_array($prefix4, ['0800', '0804', '0807', '0809'])) {
                return false;
            }
            $len = strlen($cleaned);
            return ($len >= 10 && $len <= 15);
        }

        // International mobile numbers: must be 10-15 digits and NOT Indonesian landlines (02x, 03x, 04x, 05x, 06x, 07x, 09x)
        $digitsOnly = preg_replace('/[^\d]/', '', $cleaned);
        $digitsLen = strlen($digitsOnly);
        if ($digitsLen >= 10 && $digitsLen <= 15 && !preg_match('/^0[2345679]/', $cleaned)) {
            // Must not start with single '0' followed by landline digit
            if (strpos($cleaned, '0') !== 0 || strpos($cleaned, '+') === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cleans, normalizes, and extracts a usable phone number from scraped data or Excel.
     * Handles Excel scientific notation, multiple numbers, and extracts the WhatsApp mobile number if available.
     */
    private function clean_phone_number($rawPhone)
    {
        if (empty($rawPhone)) {
            return '';
        }

        $str = trim((string)$rawPhone);

        // 1. Handle Scientific Notation in Excel (e.g. 6.28123E+11, 6.28E+12)
        if (stripos($str, 'E+') !== false || stripos($str, 'E-') !== false) {
            $floatVal = (float)$str;
            $str = number_format($floatVal, 0, '', '');
        }

        // 2. Remove .0 decimal suffix from Excel floats (e.g. 628123456789.0)
        $str = preg_replace('/\.0+$/', '', $str);

        // 3. If multiple phone numbers are separated by / or , or ; or newline or 'atau' or '|'
        $parts = preg_split('/[\/,\r\n;|]|\batau\b/i', $str);

        // Prioritize finding an actual WhatsApp mobile number
        foreach ($parts as $p) {
            $p = trim($p);
            if (empty($p)) continue;

            $norm = $this->normalize_single_phone($p);
            if ($this->check_is_mobile_wa($norm)) {
                return $norm;
            }
        }

        // Fallback to first non-empty part
        foreach ($parts as $p) {
            $p = trim($p);
            if (!empty($p)) {
                return $this->normalize_single_phone($p);
            }
        }

        return '';
    }

    /**
     * Validates whether a phone number is a valid WhatsApp mobile number.
     * Rejects non-mobile numbers like landlines (021..., 022..., 031..., etc.) and short codes.
     */
    private function is_valid_wa_number($phone)
    {
        if (empty($phone)) {
            return false;
        }

        $cleaned = $this->clean_phone_number($phone);
        return $this->check_is_mobile_wa($cleaned);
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

        $this->ensure_crm_leads_source_columns();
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

        if (empty($rows)) {
            return redirect()->back()->with('error', 'File Excel kosong.');
        }

        $header = array_shift($rows);
        
        // Find positions of columns in header with broad scraper compatibility
        $fieldMap = [
            // Client Name / Title / Place Name / Business Name
            'nama client'          => 'client_name',
            'client name'          => 'client_name',
            'nama klien'           => 'client_name',
            'client'               => 'client_name',
            'klien'                => 'client_name',
            'nama'                 => 'client_name',
            'name'                 => 'client_name',
            'title'                => 'client_name',
            'nama tempat'          => 'client_name',
            'place name'           => 'client_name',
            'place_name'           => 'client_name',
            'nama bisnis'          => 'client_name',
            'business name'        => 'client_name',
            'business_name'        => 'client_name',
            'store name'           => 'client_name',
            'nama toko'            => 'client_name',
            'nama usaha'           => 'client_name',
            
            // Company Name
            'nama perusahaan'      => 'company_name',
            'perusahaan'           => 'company_name',
            'company name'         => 'company_name',
            'company_name'         => 'company_name',
            'company'              => 'company_name',
            'organisasi'           => 'company_name',
            'instansi'             => 'company_name',
            'badan usaha'          => 'company_name',
            
            // Category
            'kategori'             => 'category_name',
            'category'             => 'category_name',
            'categories'           => 'category_name',
            'type'                 => 'category_name',
            'tipe'                 => 'category_name',
            'primary category'     => 'category_name',
            'primary_category'     => 'category_name',
            'kategori bisnis'      => 'category_name',
            'industry'             => 'category_name',
            'bidang usaha'         => 'category_name',
            'sub kategori'         => 'category_name',
            
            // Address
            'alamat'               => 'address',
            'address'              => 'address',
            'full address'         => 'address',
            'full_address'         => 'address',
            'formatted address'    => 'address',
            'formatted_address'    => 'address',
            'street'               => 'address',
            'street address'       => 'address',
            'street_address'       => 'address',
            'lokasi'               => 'address',
            'location'             => 'address',
            'alamat lengkap'       => 'address',
            
            // City
            'kota'                 => 'city',
            'city'                 => 'city',
            'kabupaten'            => 'city',
            'kabupaten/kota'       => 'city',
            'kota/kabupaten'       => 'city',
            'wilayah'              => 'city',
            'daerah'               => 'city',
            'province'             => 'city',
            'provinsi'             => 'city',
            'state'                => 'city',
            
            // Phone / WA / Mobile / Contact
            'nomor hp'             => 'contact_number',
            'no hp'                => 'contact_number',
            'no. hp'               => 'contact_number',
            'nomor handphone'      => 'contact_number',
            'nomor telp'           => 'contact_number',
            'no telp'              => 'contact_number',
            'no. telp'             => 'contact_number',
            'nomor telepon'        => 'contact_number',
            'no telepon'           => 'contact_number',
            'no. telepon'          => 'contact_number',
            'telepon'              => 'contact_number',
            'telp'                 => 'contact_number',
            'telephone'            => 'contact_number',
            'phone'                => 'contact_number',
            'phones'               => 'contact_number',
            'phone number'         => 'contact_number',
            'phone_number'         => 'contact_number',
            'full phone'           => 'contact_number',
            'full_phone'           => 'contact_number',
            'full phone number'    => 'contact_number',
            'hp'                   => 'contact_number',
            'mobile'               => 'contact_number',
            'mobile number'        => 'contact_number',
            'mobile_number'        => 'contact_number',
            'whatsapp'             => 'contact_number',
            'wa'                   => 'contact_number',
            'no wa'                => 'contact_number',
            'nomor wa'             => 'contact_number',
            'contact'              => 'contact_number',
            'contact number'       => 'contact_number',
            'contact_number'       => 'contact_number',
            'kontak'               => 'contact_number',
            'no kontak'            => 'contact_number',
            
            // Email
            'email'                => 'email',
            'e-mail'               => 'email',
            'mail'                 => 'email',
            'surel'                => 'email',
            
            // Website
            'website'              => 'website',
            'web'                  => 'website',
            'url'                  => 'website',
            'site'                 => 'website',
            'domain'               => 'website',
            'link'                 => 'website',
            
            // Notes / Reviews / Rating
            'catatan'              => 'notes',
            'notes'                => 'notes',
            'description'          => 'notes',
            'deskripsi'            => 'notes',
            'about'                => 'notes',
            'tentang'              => 'notes',
            'rating'               => 'notes',
            'google rating'        => 'notes',
            'reviews'              => 'notes',
            'review count'         => 'notes',
        ];

        $colIndexes = [];
        foreach ($header as $colKey => $colHeaderName) {
            $normalizedHeader = strtolower(trim((string)$colHeaderName));
            if (isset($fieldMap[$normalizedHeader])) {
                // If not set yet, or prefer explicit client_name / contact_number
                if (!isset($colIndexes[$fieldMap[$normalizedHeader]])) {
                    $colIndexes[$fieldMap[$normalizedHeader]] = $colKey;
                }
            }
        }

        // Validate minimal headers: Either Name / Company and Phone must be mapped
        $hasNameCol = isset($colIndexes['client_name']) || isset($colIndexes['company_name']);
        $hasPhoneCol = isset($colIndexes['contact_number']);

        if (!$hasNameCol || !$hasPhoneCol) {
            return redirect()->back()->with('error', 'Format file belum sesuai. Pastikan ada kolom Nama / Tempat / Perusahaan dan Nomor Telepon / HP.');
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

        // Retrieve existing phone & emails for duplication checks (normalized to pure digits)
        $existingLeads = $CrmLeadsModel->where('company_id', $ctx['company_id'])->findAll();
        $existingPhones = [];
        $existingEmails = [];
        foreach ($existingLeads as $l) {
            $cleanEx = preg_replace('/\D/', '', (string)$l['contact_number']);
            if (strpos($cleanEx, '62') === 0) {
                $cleanEx = '0' . substr($cleanEx, 2);
            }
            if (!empty($cleanEx)) {
                $existingPhones[$cleanEx] = true;
            }
            if (!empty($l['email'])) {
                $existingEmails[strtolower(trim($l['email']))] = true;
            }
        }

        $insertedCount = 0;
        $duplicateCount = 0;
        $invalidCount = 0;
        $noWaCount = 0;

        foreach ($rows as $row) {
            $rawClient = isset($colIndexes['client_name']) ? trim((string)($row[$colIndexes['client_name']] ?? '')) : '';
            $rawCompany = isset($colIndexes['company_name']) ? trim((string)($row[$colIndexes['company_name']] ?? '')) : '';
            $rawPhone = isset($colIndexes['contact_number']) ? trim((string)($row[$colIndexes['contact_number']] ?? '')) : '';

            // Clean & normalize phone number (prioritizing mobile WhatsApp number if multiple)
            $contactNumber = $this->clean_phone_number($rawPhone);

            // Fallback for name: If client name empty, use company name, and vice versa
            $clientName = !empty($rawClient) ? $rawClient : $rawCompany;
            $companyName = !empty($rawCompany) ? $rawCompany : $rawClient;

            // Basic Validation: must have name and phone
            if (empty($clientName) || empty($contactNumber)) {
                $invalidCount++;
                continue;
            }

            // WhatsApp Validation: Nomor yang tidak punya WhatsApp (misal telepon kantor/landline 021, 022, dll atau nomor tidak valid) tidak di-insert!
            if (!$this->is_valid_wa_number($contactNumber)) {
                $noWaCount++;
                continue;
            }

            // Duplication check using normalized phone digits
            $cleanCheck = preg_replace('/\D/', '', $contactNumber);
            if (strpos($cleanCheck, '62') === 0) {
                $cleanCheck = '0' . substr($cleanCheck, 2);
            }

            if (!empty($cleanCheck) && isset($existingPhones[$cleanCheck])) {
                $duplicateCount++;
                continue;
            }

            $email = isset($colIndexes['email']) ? strtolower(trim((string)($row[$colIndexes['email']] ?? ''))) : '';
            if (!empty($email) && isset($existingEmails[$email])) {
                $duplicateCount++;
                continue;
            }

            // Category resolution (dynamic)
            $catName = isset($colIndexes['category_name']) ? trim((string)($row[$colIndexes['category_name']] ?? '')) : '';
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
                'created_by' => $ctx['user_id'],
                'client_name' => $clientName,
                'company_name' => !empty($companyName) ? $companyName : null,
                'category_id' => $catId,
                'address' => isset($colIndexes['address']) ? trim((string)($row[$colIndexes['address']] ?? '')) : null,
                'city' => isset($colIndexes['city']) ? trim((string)($row[$colIndexes['city']] ?? '')) : null,
                'contact_number' => $contactNumber,
                'email' => !empty($email) ? $email : null,
                'website' => isset($colIndexes['website']) ? trim((string)($row[$colIndexes['website']] ?? '')) : null,
                'notes' => isset($colIndexes['notes']) ? trim((string)($row[$colIndexes['notes']] ?? '')) : null,
                'status' => 'Lead Baru',
                'lead_score' => 20, // default starting score
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($CrmLeadsModel->insert($leadData)) {
                $insertedCount++;
                if (!empty($cleanCheck)) {
                    $existingPhones[$cleanCheck] = true;
                }
                if (!empty($email)) {
                    $existingEmails[$email] = true;
                }
            } else {
                $invalidCount++;
            }
        }

        $msg = "Proses Impor Selesai. $insertedCount prospek berhasil diimpor ke CRM.";
        if ($noWaCount > 0) {
            $msg .= " $noWaCount data dilewati karena bukan nomor WhatsApp (seperti telepon kantor/landline).";
        }
        if ($duplicateCount > 0) {
            $msg .= " $duplicateCount data duplikat dilewati.";
        }
        if ($invalidCount > 0) {
            $msg .= " $invalidCount data kosong tanpa nomor kontak dilewati.";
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

    // ==========================================
    // CHAT TEMPLATES MANAGEMENT (WA TEMPLATES)
    // ==========================================

    private function ensure_chat_templates_table()
    {
        $db = \Config\Database::connect();
        $sql = "CREATE TABLE IF NOT EXISTS `ci_crm_chat_templates` (
          `template_id` int(11) NOT NULL AUTO_INCREMENT,
          `company_id` int(11) NOT NULL DEFAULT 0,
          `staff_user_id` int(11) DEFAULT NULL,
          `template_name` varchar(255) NOT NULL,
          `template_content` text NOT NULL,
          `is_default` tinyint(1) NOT NULL DEFAULT 0,
          `created_at` datetime DEFAULT NULL,
          `updated_at` datetime DEFAULT NULL,
          PRIMARY KEY (`template_id`),
          KEY `company_id` (`company_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $db->query($sql);

        // Migrate older installs that pre-date per-staff template assignment
        $existingFields = $db->getFieldNames('ci_crm_chat_templates');
        if (!in_array('staff_user_id', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_chat_templates` ADD COLUMN `staff_user_id` int(11) DEFAULT NULL AFTER `company_id`");
        }

        $ctx = $this->get_company_context();
        if ($ctx) {
            $count = $db->table('ci_crm_chat_templates')
                ->where('company_id', $ctx['company_id'])
                ->countAllResults();

            if ($count == 0) {
                $defaultContent = "Halo Kak {nama_client} dari {nama_perusahaan},\n\nPerkenalkan saya dari Tim Istana Komputer. Kami ingin menanyakan perihal kebutuhan IT, rental laptop, atau program pengadaan yang bisa kami bantu kerja samakan. Terima kasih.";

                $db->table('ci_crm_chat_templates')->insert([
                    'company_id'       => $ctx['company_id'],
                    'staff_user_id'    => null,
                    'template_name'    => 'Template Perkenalan & Penawaran Rental',
                    'template_content' => $defaultContent,
                    'is_default'       => 1,
                    'created_at'       => date('Y-m-d H:i:s'),
                    'updated_at'       => date('Y-m-d H:i:s')
                ]);
            }
        }
    }

    public function chat_templates()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/login'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_chat_templates1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak.');
        }

        $this->ensure_chat_templates_table();
        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = 'Template Chat WA | ' . $xin_system['application_name'];
        $data['path_url'] = 'chat_templates';
        $data['breadcrumbs'] = 'Template Chat WA';

        $db = \Config\Database::connect();
        $data['templates'] = $db->table('ci_crm_chat_templates ct')
            ->select('ct.*, CONCAT(u.first_name, " ", u.last_name) as staff_name')
            ->join('ci_erp_users u', 'u.user_id = ct.staff_user_id', 'left')
            ->where('ct.company_id', $ctx['company_id'])
            ->orderBy('ct.is_default', 'DESC')
            ->orderBy('ct.template_id', 'DESC')
            ->get()->getResultArray();

        // Staff list for the "assign to staff" dropdown
        $data['staff_members'] = $db->table('ci_erp_users')
            ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name')
            ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id', 'inner')
            ->where('ci_erp_users.company_id', $ctx['company_id'])
            ->where('ci_erp_users.user_type', 'staff')
            ->where('ci_erp_users.is_active', 1)
            ->orderBy('ci_erp_users.first_name', 'ASC')
            ->get()->getResultArray();

        $data['subview'] = view('erp/crm_leads/chat_templates_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_chat_templates()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['templates' => []]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_chat_templates1', staff_role_resource())) {
            return $this->response->setJSON(['templates' => []]);
        }

        $this->ensure_chat_templates_table();
        $CrmChatTemplatesModel = new \App\Models\CrmChatTemplatesModel();
        $templates = $CrmChatTemplatesModel
            ->where('company_id', $ctx['company_id'])
            ->orderBy('is_default', 'DESC')
            ->orderBy('template_id', 'DESC')
            ->findAll();

        return $this->response->setJSON(['templates' => $templates]);
    }

    public function read_chat_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_chat_templates1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $id = $this->request->getGet('id');
        $CrmChatTemplatesModel = new \App\Models\CrmChatTemplatesModel();
        $tmpl = $CrmChatTemplatesModel
            ->where('company_id', $ctx['company_id'])
            ->where('template_id', $id)
            ->first();

        if ($tmpl) {
            return $this->response->setJSON(['success' => true, 'template' => $tmpl]);
        }
        return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
    }

    public function add_chat_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_chat_templates2', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk menambah template chat.']);
        }

        $name = trim($this->request->getPost('template_name') ?? '');
        $content = trim($this->request->getPost('template_content') ?? '');
        $isDefault = intval($this->request->getPost('is_default') ?? 0);
        $staffUserId = $this->request->getPost('staff_user_id');
        $staffUserId = !empty($staffUserId) ? intval($staffUserId) : null;

        if (empty($name) || empty($content)) {
            return $this->response->setJSON(['error' => 'Nama template dan isi pesan wajib diisi.']);
        }

        $this->ensure_chat_templates_table();
        $CrmChatTemplatesModel = new \App\Models\CrmChatTemplatesModel();

        if ($isDefault == 1) {
            // Only unset the default within the same scope: this staff, or the company-wide (no-staff) group
            $resetBuilder = $CrmChatTemplatesModel->where('company_id', $ctx['company_id']);
            if ($staffUserId) {
                $resetBuilder->where('staff_user_id', $staffUserId);
            } else {
                $resetBuilder->where('staff_user_id', null);
            }
            $resetBuilder->set(['is_default' => 0])->update();
        }

        $CrmChatTemplatesModel->insert([
            'company_id'       => $ctx['company_id'],
            'staff_user_id'    => $staffUserId,
            'template_name'    => $name,
            'template_content' => $content,
            'is_default'       => $isDefault,
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON(['success' => true, 'message' => 'Template Chat WA berhasil ditambahkan!']);
    }

    public function edit_chat_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_chat_templates3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk mengedit template chat.']);
        }

        $id = $this->request->getPost('template_id');
        $name = trim($this->request->getPost('template_name') ?? '');
        $content = trim($this->request->getPost('template_content') ?? '');
        $isDefault = intval($this->request->getPost('is_default') ?? 0);
        $staffUserId = $this->request->getPost('staff_user_id');
        $staffUserId = !empty($staffUserId) ? intval($staffUserId) : null;

        if (empty($id) || empty($name) || empty($content)) {
            return $this->response->setJSON(['error' => 'Data tidak lengkap.']);
        }

        $CrmChatTemplatesModel = new \App\Models\CrmChatTemplatesModel();
        $tmpl = $CrmChatTemplatesModel->where('company_id', $ctx['company_id'])->where('template_id', $id)->first();
        if (!$tmpl) {
            return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
        }

        if ($isDefault == 1) {
            $resetBuilder = $CrmChatTemplatesModel->where('company_id', $ctx['company_id']);
            if ($staffUserId) {
                $resetBuilder->where('staff_user_id', $staffUserId);
            } else {
                $resetBuilder->where('staff_user_id', null);
            }
            $resetBuilder->set(['is_default' => 0])->update();
        }

        $CrmChatTemplatesModel->update($id, [
            'staff_user_id'    => $staffUserId,
            'template_name'    => $name,
            'template_content' => $content,
            'is_default'       => $isDefault,
            'updated_at'       => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON(['success' => true, 'message' => 'Template Chat WA berhasil diperbarui!']);
    }

    public function delete_chat_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_chat_templates4', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk menghapus template chat.']);
        }

        $id = $this->request->getPost('id');
        $CrmChatTemplatesModel = new \App\Models\CrmChatTemplatesModel();
        $tmpl = $CrmChatTemplatesModel->where('company_id', $ctx['company_id'])->where('template_id', $id)->first();

        if (!$tmpl) {
            return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
        }

        if ($tmpl['is_default'] == 1) {
            return $this->response->setJSON(['error' => 'Template default tidak dapat dihapus. Silakan set template lain sebagai default terlebih dahulu.']);
        }

        $CrmChatTemplatesModel->delete($id);
        return $this->response->setJSON(['success' => true, 'message' => 'Template Chat WA berhasil dihapus.']);
    }

    public function set_default_chat_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_chat_templates3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk mengubah default template.']);
        }

        $id = $this->request->getPost('id');
        $CrmChatTemplatesModel = new \App\Models\CrmChatTemplatesModel();
        $tmpl = $CrmChatTemplatesModel->where('company_id', $ctx['company_id'])->where('template_id', $id)->first();

        if (!$tmpl) {
            return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
        }

        $resetBuilder = $CrmChatTemplatesModel->where('company_id', $ctx['company_id']);
        if (!empty($tmpl['staff_user_id'])) {
            $resetBuilder->where('staff_user_id', $tmpl['staff_user_id']);
        } else {
            $resetBuilder->where('staff_user_id', null);
        }
        $resetBuilder->set(['is_default' => 0])->update();
        $CrmChatTemplatesModel->update($id, ['is_default' => 1, 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON(['success' => true, 'message' => 'Template \'' . $tmpl['template_name'] . '\' berhasil dijadikan default!']);
    }

    // ==========================================
    // AI LEAD LOSS & REJECTION ANALYSIS
    // ==========================================

    public function ai_analysis()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/login'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_ai_analysis1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak.');
        }

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = 'Analisis AI Lead Loss | ' . $xin_system['application_name'];
        $data['path_url'] = 'crm_ai_analysis';
        $data['breadcrumbs'] = 'Analisis AI Lead Loss';

        $analysisData = $this->_process_ai_leads_analysis($ctx['company_id']);
        $data['stats'] = $analysisData['stats'];
        $data['breakdown'] = $analysisData['breakdown'];
        $data['analyzed_leads'] = $analysisData['analyzed_leads'];

        $data['subview'] = view('erp/crm_leads/ai_analysis', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function ai_run_analysis()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_ai_analysis1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $analysisData = $this->_process_ai_leads_analysis($ctx['company_id'], true);
        return $this->response->setJSON([
            'success' => true,
            'message' => 'Analisis AI berhasil memproses ' . ($analysisData['stats']['total_analyzed'] ?? 0) . ' prospek!',
            'stats' => $analysisData['stats']
        ]);
    }

    private function _process_ai_leads_analysis($company_id, $forceRefresh = false)
    {
        $CrmLeadsModel = new CrmLeadsModel();
        $CrmCategoriesModel = new CrmCategoriesModel();

        $leads = $CrmLeadsModel->where('company_id', $company_id)->orderBy('lead_id', 'DESC')->findAll();
        $categories = $CrmCategoriesModel->where('company_id', $company_id)->findAll();
        $catMap = [];
        foreach ($categories as $c) {
            $catMap[$c['category_id']] = $c['name'];
        }

        $db = \Config\Database::connect();
        $followups = $db->table('ci_crm_leads_followup')
            ->where('company_id', $company_id)
            ->orderBy('followup_id', 'DESC')
            ->get()->getResultArray();

        $followupNotesMap = [];
        foreach ($followups as $f) {
            $lid = $f['lead_id'];
            if (!isset($followupNotesMap[$lid])) {
                $followupNotesMap[$lid] = [];
            }
            if (!empty($f['notes'])) {
                $followupNotesMap[$lid][] = $f['notes'];
            }
        }

        $breakdown = [
            'harga'        => 0,
            'jarak'        => 0,
            'kompetitor'   => 0,
            'stok'         => 0,
            'syarat'       => 0,
            'belum_respon' => 0
        ];

        $analyzed_leads = [];
        $recoverable_count = 0;

        $kwHarga      = ['mahal', 'harga', 'budget', 'anggaran', 'kemahalan', 'diskon', 'kurang', 'pikir', 'penawaran', 'murah', 'biaya', 'ongkos'];
        $kwJarak      = ['jarak', 'jauh', 'lokasi', 'ongkir', 'pengiriman', 'luar kota', 'wilayah', 'cabang', 'posisi', 'tempat', 'antar', 'jemput', 'ekspedisi'];
        $kwKompetitor = ['kompetitor', 'vendor lain', 'toko sebelah', 'pihak lain', 'penawaran lain', 'pembanding', 'supplier', 'rekanan lain', 'sewa di'];
        $kwStok       = ['stok', 'kosong', 'unit', 'spesifikasi', 'spek', 'ready', 'ketersediaan', 'i7', 'i5', 'laptop', 'jumlah', 'unit kurang'];
        $kwSyarat     = ['syarat', 'prosedur', 'dp', 'deposit', 'jaminan', 'kontrak', 'lama', 'waktu', 'singkat'];

        foreach ($leads as $l) {
            $lid = $l['lead_id'];
            $notesText = trim(($l['notes'] ?? '') . ' ' . ($l['ai_draft_message'] ?? ''));
            if (isset($followupNotesMap[$lid])) {
                $notesText .= ' ' . implode(' ', $followupNotesMap[$lid]);
            }
            $notesLower = strtolower($notesText);

            $reasonKey = 'belum_respon';
            $scoreMax = 0;

            $matchHarga = 0;
            foreach ($kwHarga as $w) { if (strpos($notesLower, $w) !== false) $matchHarga++; }
            if ($matchHarga > $scoreMax) { $scoreMax = $matchHarga; $reasonKey = 'harga'; }

            $matchJarak = 0;
            foreach ($kwJarak as $w) { if (strpos($notesLower, $w) !== false) $matchJarak++; }
            if ($matchJarak > $scoreMax) { $scoreMax = $matchJarak; $reasonKey = 'jarak'; }

            $matchKomp = 0;
            foreach ($kwKompetitor as $w) { if (strpos($notesLower, $w) !== false) $matchKomp++; }
            if ($matchKomp > $scoreMax) { $scoreMax = $matchKomp; $reasonKey = 'kompetitor'; }

            $matchStok = 0;
            foreach ($kwStok as $w) { if (strpos($notesLower, $w) !== false) $matchStok++; }
            if ($matchStok > $scoreMax) { $scoreMax = $matchStok; $reasonKey = 'stok'; }

            $matchSyarat = 0;
            foreach ($kwSyarat as $w) { if (strpos($notesLower, $w) !== false) $matchSyarat++; }
            if ($matchSyarat > $scoreMax) { $scoreMax = $matchSyarat; $reasonKey = 'syarat'; }

            $breakdown[$reasonKey]++;
            if (in_array($reasonKey, ['harga', 'jarak', 'stok', 'kompetitor'])) {
                $recoverable_count++;
            }

            $cname = $l['client_name'];
            $compName = !empty($l['company_name']) ? $l['company_name'] : 'Perusahaan Anda';

            switch ($reasonKey) {
                case 'harga':
                    $title = 'Kendala Harga / Budget Overload';
                    $solution = 'Tawarkan Paket Rental Ekonomis / Diskon Durasi Sewa Panjangan.';
                    $waMsg = "Halo Kak {$cname}, perkenalkan kami dari Tim Istana Komputer. Terkait rencana sewa IT di {$compName}, kami ada penawaran Paket Diskon Khusus Rental Laptop agar lebih hemat & pas dengan anggaran Anda. Boleh kami infokan pricelistnya?";
                    break;
                case 'jarak':
                    $title = 'Kendala Jarak / Lokasi Pengiriman';
                    $solution = 'Berikan Promo Subsidi Gratis Ongkir & Layanan Antar-Jemput.';
                    $waMsg = "Halo Kak {$cname}, kami dari Tim Istana Komputer. Untuk kelancaran operasional di {$compName}, kami siap berikan Promo Bebas Ongkir & Garansi Penggantian Unit Cepat langsung ke lokasi Kakak! Boleh kami jadwalkan pengirimannya?";
                    break;
                case 'kompetitor':
                    $title = 'Kalah Penawaran Kompetitor';
                    $solution = 'Tonjolkan Garansi Tukar Unit Instant 2 Jam & Maintenance Gratis.';
                    $waMsg = "Halo Kak {$cname}, dari Tim Istana Komputer. Kami ingin menginformasikan keunggulan rental kami mencakup Garansi Replacement Unit Instan dalam 2 Jam & Free Maintenance Rutin. Boleh kami samakan penawaran terbaik untuk {$compName}?";
                    break;
                case 'stok':
                    $title = 'Stok Kosong / Spek Tidak Sesuai';
                    $solution = 'Tawarkan Alternative Specs / Pre-order Unit Ready.';
                    $waMsg = "Halo Kak {$cname}, stok unit laptop spesifikasi kebutuhan {$compName} saat ini sudah kembali READY & terkalibrasi penuh! Boleh kami kirimkan spek detailnya untuk diuji coba?";
                    break;
                case 'syarat':
                    $title = 'Kendala Syarat / Deposit Jaminan';
                    $solution = 'Berikan Kemudahan Syarat Legalitas Perusahaan Tanpa Deposit Berat.';
                    $waMsg = "Halo Kak {$cname}, kami dari Tim Istana Komputer. Khusus untuk {$compName}, kami menyediakan skema sewa fleksibel dengan syarat verifikasi resmi perusahaan yang sangat ringkas tanpa deposit memberatkan.";
                    break;
                default:
                    $title = 'Belum Ada Respon / Pending';
                    $solution = 'Kirimkan WA Touchup Menyapa & Tanya Perkembangan Kebutuhan IT.';
                    $waMsg = "Halo Kak {$cname} dari {$compName}, perkenalkan kembali dari Tim Istana Komputer. Kami ingin menyapa perihal perkembangan rencana kebutuhan rental laptop/IT kemarin. Apakah ada yang bisa kami bantu fasilitasi?";
                    break;
            }

            $analyzed_leads[] = [
                'lead_id' => $l['lead_id'],
                'client_name' => $l['client_name'],
                'company_name' => $l['company_name'],
                'contact_number' => $l['contact_number'],
                'category_name' => $catMap[$l['category_id']] ?? 'Lainnya',
                'notes_text' => $notesText ?: 'Belum ada catatan interaksi',
                'ai_reason_key' => $reasonKey,
                'ai_reason_title' => $title,
                'ai_solution_suggestion' => $solution,
                'negotiation_wa_draft' => $waMsg
            ];
        }

        $total_analyzed = count($leads);

        $topKey = 'harga';
        $topVal = 0;
        foreach ($breakdown as $k => $v) {
            if ($v > $topVal) {
                $topVal = $v;
                $topKey = $k;
            }
        }

        $reason_labels = [
            'harga'        => 'Harga / Budget',
            'jarak'        => 'Jarak / Lokasi Ongkir',
            'kompetitor'   => 'Kalah Kompetitor',
            'stok'         => 'Stok Kosong / Spek',
            'syarat'       => 'Syarat & Deposit',
            'belum_respon' => 'Belum Ada Respon'
        ];

        $top_reason_label = $reason_labels[$topKey] ?? 'Belum ada data';
        $top_reason_pct = $total_analyzed > 0 ? round(($topVal / $total_analyzed) * 100, 1) : 0;

        $recText = "1. Kendala Utama ({$top_reason_label}): Terdeteksi sebanyak {$topVal} prospek ({$top_reason_pct}%) mengalami kendala ini. Disarankan melakukan penyesuaian penawaran.\n"
            . "2. Potensi Recovery: Terdapat {$recoverable_count} prospek potensial yang dapat di-followup ulang dengan menggunakan tombol WA Negosiasi di bawah.\n"
            . "3. Strategi Tim Sales: Gunakan templat WA Negosiasi yang telah disesuaikan otomatis oleh AI untuk masing-masing kendala prospek.";

        $stats = [
            'total_analyzed' => $total_analyzed,
            'top_reason_key' => $topKey,
            'top_reason_label' => $top_reason_label,
            'top_reason_pct' => $top_reason_pct,
            'recoverable_count' => $recoverable_count,
            'ai_recommendation' => $recText
        ];

        return [
            'stats' => $stats,
            'breakdown' => $breakdown,
            'analyzed_leads' => $analyzed_leads
        ];
    }

    // ==========================================
    // EMAIL TEMPLATES (Marketing Email)
    // ==========================================

    private function ensure_email_templates_table()
    {
        $db = \Config\Database::connect();
        $sql = "CREATE TABLE IF NOT EXISTS `ci_crm_email_templates` (
          `template_id` int(11) NOT NULL AUTO_INCREMENT,
          `company_id` int(11) NOT NULL DEFAULT 0,
          `template_name` varchar(255) NOT NULL,
          `subject` varchar(255) NOT NULL,
          `template_content` text NOT NULL,
          `is_default` tinyint(1) NOT NULL DEFAULT 0,
          `attachment_type` varchar(20) NOT NULL DEFAULT 'none',
          `attachment_path` varchar(500) DEFAULT NULL,
          `attachment_name` varchar(255) DEFAULT NULL,
          `pdf_title` varchar(255) DEFAULT NULL,
          `pdf_content` text DEFAULT NULL,
          `created_at` datetime DEFAULT NULL,
          `updated_at` datetime DEFAULT NULL,
          PRIMARY KEY (`template_id`),
          KEY `company_id` (`company_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $db->query($sql);

        // Migrate older installs of this table that pre-date the attachment feature(s)
        $existingFields = $db->getFieldNames('ci_crm_email_templates');
        if (!in_array('attachment_path', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_email_templates` ADD COLUMN `attachment_path` varchar(500) DEFAULT NULL AFTER `is_default`");
        }
        if (!in_array('attachment_name', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_email_templates` ADD COLUMN `attachment_name` varchar(255) DEFAULT NULL AFTER `attachment_path`");
        }
        if (!in_array('attachment_type', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_email_templates` ADD COLUMN `attachment_type` varchar(20) NOT NULL DEFAULT 'none' AFTER `is_default`");
            // Backfill: any row that already has a static file becomes type 'file'
            $db->query("UPDATE `ci_crm_email_templates` SET `attachment_type` = 'file' WHERE `attachment_path` IS NOT NULL AND `attachment_path` != ''");
        }
        if (!in_array('pdf_title', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_email_templates` ADD COLUMN `pdf_title` varchar(255) DEFAULT NULL AFTER `attachment_name`");
        }
        if (!in_array('pdf_content', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_email_templates` ADD COLUMN `pdf_content` text DEFAULT NULL AFTER `pdf_title`");
        }

        $ctx = $this->get_company_context();
        if ($ctx) {
            $count = $db->table('ci_crm_email_templates')
                ->where('company_id', $ctx['company_id'])
                ->countAllResults();

            if ($count == 0) {
                $defaultSubject = "Penawaran Kerja Sama - {nama_perusahaan}";
                $defaultContent = "Halo Kak {nama_client},\n\nPerkenalkan kami dari Tim Istana Komputer. Kami ingin menawarkan kebutuhan IT, rental laptop, atau program pengadaan yang bisa kami bantu kerja samakan dengan {nama_perusahaan}.\n\nTerima kasih,\nTim Istana Komputer";

                $db->table('ci_crm_email_templates')->insert([
                    'company_id'       => $ctx['company_id'],
                    'template_name'    => 'Template Penawaran & Follow Up',
                    'subject'          => $defaultSubject,
                    'template_content' => $defaultContent,
                    'is_default'       => 1,
                    'created_at'       => date('Y-m-d H:i:s'),
                    'updated_at'       => date('Y-m-d H:i:s')
                ]);
            }
        }
    }

    public function email_templates()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/login'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_email_templates1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak.');
        }

        $this->ensure_email_templates_table();
        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = 'Template Email | ' . $xin_system['application_name'];
        $data['path_url'] = 'email_templates';
        $data['breadcrumbs'] = 'Template Email';

        $CrmEmailTemplatesModel = new \App\Models\CrmEmailTemplatesModel();
        $data['templates'] = $CrmEmailTemplatesModel
            ->where('company_id', $ctx['company_id'])
            ->orderBy('is_default', 'DESC')
            ->orderBy('template_id', 'DESC')
            ->findAll();

        $data['subview'] = view('erp/crm_leads/email_templates_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_email_templates()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['templates' => []]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_email_templates1', staff_role_resource())) {
            return $this->response->setJSON(['templates' => []]);
        }

        $this->ensure_email_templates_table();
        $CrmEmailTemplatesModel = new \App\Models\CrmEmailTemplatesModel();
        $templates = $CrmEmailTemplatesModel
            ->where('company_id', $ctx['company_id'])
            ->orderBy('is_default', 'DESC')
            ->orderBy('template_id', 'DESC')
            ->findAll();

        return $this->response->setJSON(['templates' => $templates]);
    }

    public function read_email_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_email_templates1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $id = $this->request->getGet('id');
        $CrmEmailTemplatesModel = new \App\Models\CrmEmailTemplatesModel();
        $tmpl = $CrmEmailTemplatesModel
            ->where('company_id', $ctx['company_id'])
            ->where('template_id', $id)
            ->first();

        if ($tmpl) {
            return $this->response->setJSON(['success' => true, 'template' => $tmpl]);
        }
        return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
    }

    /**
     * Handles the optional attachment file upload for an email template.
     * Returns ['attachment_path' => ..., 'attachment_name' => ...] or null if no valid file was sent.
     */
    private function handle_email_template_attachment_upload($companyId)
    {
        $file = $this->request->getFile('attachment');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return null;
        }

        $targetFolder = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'crm_email_attachments' . DIRECTORY_SEPARATOR . $companyId;
        if (!is_dir($targetFolder)) {
            mkdir($targetFolder, 0755, true);
        }
        $originalName = $file->getClientName();
        $newName = $file->getRandomName();
        $file->move($targetFolder, $newName);

        return [
            'attachment_path' => $targetFolder . DIRECTORY_SEPARATOR . $newName,
            'attachment_name' => $originalName
        ];
    }

    /**
     * Generates a one-off PDF from a template's pdf_title/pdf_content, with placeholders
     * filled in from the given lead's data (mirrors send_wa()'s/render_email_draft()'s
     * str_replace pattern). Uses mPDF, same library already used by Offers.php.
     * Returns ['path' => <temp file path>, 'name' => <suggested filename>] or null on failure.
     * The caller is responsible for deleting the temp file after it's done with it.
     */
    private function generate_dynamic_pdf_attachment($lead, $tmpl)
    {
        if (empty($tmpl['pdf_content'])) {
            return null;
        }

        $compName = !empty($lead['company_name']) ? $lead['company_name'] : ($lead['client_name'] . ' Company');
        $placeholders = ['{nama_client}', '{nama_perusahaan}', '{kategori}', '{kota}', '{alamat}', '{email}'];
        $values = [$lead['client_name'], $compName, $lead['category_name'] ?? '', $lead['city'] ?? '', $lead['address'] ?? '', $lead['email'] ?? ''];

        $rawTitle = !empty($tmpl['pdf_title']) ? $tmpl['pdf_title'] : 'Penawaran Kerja Sama - {nama_perusahaan}';
        $title = str_replace($placeholders, $values, $rawTitle);
        $body = str_replace($placeholders, $values, $tmpl['pdf_content']);

        $html = '<html><head><meta charset="utf-8"><style>
            body { font-family: sans-serif; font-size: 12px; color: #1a202c; line-height: 1.7; }
            h2 { color: #1a202c; margin-bottom: 16px; }
        </style></head><body>';
        if (!empty($title)) {
            $html .= '<h2>' . esc($title) . '</h2>';
        }
        $html .= nl2br(esc($body));
        $html .= '</body></html>';

        try {
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 15,
                'margin_right' => 15,
                'margin_top' => 15,
                'margin_bottom' => 15
            ]);
            $mpdf->SetTitle($title);
            $mpdf->WriteHTML($html);
        } catch (\Exception $e) {
            log_message('error', 'Gagal generate PDF dinamis template email: ' . $e->getMessage());
            return null;
        }

        $targetFolder = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'crm_email_attachments_tmp';
        if (!is_dir($targetFolder)) {
            mkdir($targetFolder, 0755, true);
        }

        // Filename follows the (placeholder-filled) title, sanitized, e.g. "Penawaran Kerja Sama - PT ABC.pdf"
        $safeName = preg_replace('/[^A-Za-z0-9\-\_\. ]/', '', $title);
        $safeName = trim(preg_replace('/\s+/', ' ', $safeName));
        if (empty($safeName)) {
            $safeName = 'Penawaran - ' . $compName;
        }
        $fileName = substr($safeName, 0, 150) . '_' . uniqid() . '.pdf';
        $filePath = $targetFolder . DIRECTORY_SEPARATOR . $fileName;

        $mpdf->Output($filePath, 'F');

        return [
            'path' => $filePath,
            'name' => substr($safeName, 0, 150) . '.pdf'
        ];
    }

    public function add_email_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_email_templates2', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk menambah template email.']);
        }

        $name = trim($this->request->getPost('template_name') ?? '');
        $subject = trim($this->request->getPost('subject') ?? '');
        $content = trim($this->request->getPost('template_content') ?? '');
        $isDefault = intval($this->request->getPost('is_default') ?? 0);
        $attachmentType = $this->request->getPost('attachment_type') ?? 'none';
        if (!in_array($attachmentType, ['none', 'file', 'dynamic_pdf'])) {
            $attachmentType = 'none';
        }
        $pdfTitle = trim($this->request->getPost('pdf_title') ?? '');
        $pdfContent = trim($this->request->getPost('pdf_content') ?? '');

        if (empty($name) || empty($subject) || empty($content)) {
            return $this->response->setJSON(['error' => 'Nama template, subject, dan isi pesan wajib diisi.']);
        }
        if ($attachmentType == 'dynamic_pdf' && empty($pdfContent)) {
            return $this->response->setJSON(['error' => 'Isi PDF wajib diisi untuk lampiran PDF Otomatis.']);
        }

        $this->ensure_email_templates_table();
        $CrmEmailTemplatesModel = new \App\Models\CrmEmailTemplatesModel();

        if ($isDefault == 1) {
            $CrmEmailTemplatesModel->where('company_id', $ctx['company_id'])->set(['is_default' => 0])->update();
        }

        $insertData = [
            'company_id'       => $ctx['company_id'],
            'template_name'    => $name,
            'subject'          => $subject,
            'template_content' => $content,
            'is_default'       => $isDefault,
            'attachment_type'  => $attachmentType,
            'attachment_path'  => null,
            'attachment_name'  => null,
            'pdf_title'        => null,
            'pdf_content'      => null,
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s')
        ];

        if ($attachmentType == 'file') {
            $uploaded = $this->handle_email_template_attachment_upload($ctx['company_id']);
            if ($uploaded) {
                $insertData['attachment_path'] = $uploaded['attachment_path'];
                $insertData['attachment_name'] = $uploaded['attachment_name'];
            }
        } else if ($attachmentType == 'dynamic_pdf') {
            $insertData['pdf_title'] = $pdfTitle ?: null;
            $insertData['pdf_content'] = $pdfContent;
        }

        $CrmEmailTemplatesModel->insert($insertData);

        return $this->response->setJSON(['success' => true, 'message' => 'Template Email berhasil ditambahkan!']);
    }

    public function edit_email_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_email_templates3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk mengedit template email.']);
        }

        $id = $this->request->getPost('template_id');
        $name = trim($this->request->getPost('template_name') ?? '');
        $subject = trim($this->request->getPost('subject') ?? '');
        $content = trim($this->request->getPost('template_content') ?? '');
        $isDefault = intval($this->request->getPost('is_default') ?? 0);
        $removeAttachment = intval($this->request->getPost('remove_attachment') ?? 0);
        $attachmentType = $this->request->getPost('attachment_type') ?? 'none';
        if (!in_array($attachmentType, ['none', 'file', 'dynamic_pdf'])) {
            $attachmentType = 'none';
        }
        $pdfTitle = trim($this->request->getPost('pdf_title') ?? '');
        $pdfContent = trim($this->request->getPost('pdf_content') ?? '');

        if (empty($id) || empty($name) || empty($subject) || empty($content)) {
            return $this->response->setJSON(['error' => 'Data tidak lengkap.']);
        }
        if ($attachmentType == 'dynamic_pdf' && empty($pdfContent)) {
            return $this->response->setJSON(['error' => 'Isi PDF wajib diisi untuk lampiran PDF Otomatis.']);
        }

        $CrmEmailTemplatesModel = new \App\Models\CrmEmailTemplatesModel();
        $tmpl = $CrmEmailTemplatesModel->where('company_id', $ctx['company_id'])->where('template_id', $id)->first();
        if (!$tmpl) {
            return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
        }

        if ($isDefault == 1) {
            $CrmEmailTemplatesModel->where('company_id', $ctx['company_id'])->set(['is_default' => 0])->update();
        }

        $updateData = [
            'template_name'    => $name,
            'subject'          => $subject,
            'template_content' => $content,
            'is_default'       => $isDefault,
            'attachment_type'  => $attachmentType,
            'updated_at'       => date('Y-m-d H:i:s')
        ];

        // Clean up a previously-uploaded static file whenever we're not keeping type 'file'
        $hadOldFile = !empty($tmpl['attachment_path']);

        if ($attachmentType == 'file') {
            $uploaded = $this->handle_email_template_attachment_upload($ctx['company_id']);
            if ($uploaded) {
                if ($hadOldFile && file_exists($tmpl['attachment_path'])) {
                    @unlink($tmpl['attachment_path']);
                }
                $updateData['attachment_path'] = $uploaded['attachment_path'];
                $updateData['attachment_name'] = $uploaded['attachment_name'];
            } else if ($removeAttachment == 1) {
                if ($hadOldFile && file_exists($tmpl['attachment_path'])) {
                    @unlink($tmpl['attachment_path']);
                }
                $updateData['attachment_path'] = null;
                $updateData['attachment_name'] = null;
            }
            // else: keep existing uploaded file untouched
            $updateData['pdf_title'] = null;
            $updateData['pdf_content'] = null;
        } else if ($attachmentType == 'dynamic_pdf') {
            if ($hadOldFile && file_exists($tmpl['attachment_path'])) {
                @unlink($tmpl['attachment_path']);
            }
            $updateData['attachment_path'] = null;
            $updateData['attachment_name'] = null;
            $updateData['pdf_title'] = $pdfTitle ?: null;
            $updateData['pdf_content'] = $pdfContent;
        } else {
            // 'none' - clear everything
            if ($hadOldFile && file_exists($tmpl['attachment_path'])) {
                @unlink($tmpl['attachment_path']);
            }
            $updateData['attachment_path'] = null;
            $updateData['attachment_name'] = null;
            $updateData['pdf_title'] = null;
            $updateData['pdf_content'] = null;
        }

        $CrmEmailTemplatesModel->update($id, $updateData);

        return $this->response->setJSON(['success' => true, 'message' => 'Template Email berhasil diperbarui!']);
    }

    public function delete_email_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_email_templates4', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk menghapus template email.']);
        }

        $id = $this->request->getPost('id');
        $CrmEmailTemplatesModel = new \App\Models\CrmEmailTemplatesModel();
        $tmpl = $CrmEmailTemplatesModel->where('company_id', $ctx['company_id'])->where('template_id', $id)->first();

        if (!$tmpl) {
            return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
        }

        if ($tmpl['is_default'] == 1) {
            return $this->response->setJSON(['error' => 'Template default tidak dapat dihapus. Silakan set template lain sebagai default terlebih dahulu.']);
        }

        if (!empty($tmpl['attachment_path']) && file_exists($tmpl['attachment_path'])) {
            @unlink($tmpl['attachment_path']);
        }

        $CrmEmailTemplatesModel->delete($id);
        return $this->response->setJSON(['success' => true, 'message' => 'Template Email berhasil dihapus.']);
    }

    public function set_default_email_template()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_email_templates3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk mengubah default template.']);
        }

        $id = $this->request->getPost('id');
        $CrmEmailTemplatesModel = new \App\Models\CrmEmailTemplatesModel();
        $tmpl = $CrmEmailTemplatesModel->where('company_id', $ctx['company_id'])->where('template_id', $id)->first();

        if (!$tmpl) {
            return $this->response->setJSON(['error' => 'Template tidak ditemukan.']);
        }

        $CrmEmailTemplatesModel->where('company_id', $ctx['company_id'])->set(['is_default' => 0])->update();
        $CrmEmailTemplatesModel->update($id, ['is_default' => 1, 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON(['success' => true, 'message' => 'Template \'' . $tmpl['template_name'] . '\' berhasil dijadikan default!']);
    }

    /**
     * Fills a template's subject + body with a lead's data for preview purposes.
     * Does NOT send anything - used to populate the Email Preview modal.
     */
    public function render_email_draft()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $leadId = udecode($this->request->getPost('lead_id'));
        $templateId = $this->request->getPost('template_id');

        $CrmLeadsModel = new CrmLeadsModel();
        $lead = $CrmLeadsModel->builder()
            ->select('ci_crm_leads.*, ci_crm_categories.name as category_name')
            ->join('ci_crm_categories', 'ci_crm_categories.category_id = ci_crm_leads.category_id', 'left')
            ->where('ci_crm_leads.lead_id', $leadId)
            ->where('ci_crm_leads.company_id', $ctx['company_id'])
            ->get()->getRowArray();

        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.']);
        }
        if (empty($lead['email'])) {
            return $this->response->setJSON(['error' => 'Lead ini belum memiliki alamat email.']);
        }

        $this->ensure_email_templates_table();
        $db = \Config\Database::connect();

        if (!empty($templateId)) {
            $tmpl = $db->table('ci_crm_email_templates')
                ->where('company_id', $ctx['company_id'])
                ->where('template_id', $templateId)
                ->get()->getRowArray();
        } else {
            $tmpl = $db->table('ci_crm_email_templates')
                ->where('company_id', $ctx['company_id'])
                ->where('is_default', 1)
                ->get()->getRowArray();

            if (!$tmpl) {
                $tmpl = $db->table('ci_crm_email_templates')
                    ->where('company_id', $ctx['company_id'])
                    ->get()->getRowArray();
            }
        }

        if ($tmpl && !empty($tmpl['template_content'])) {
            $rawSubject = $tmpl['subject'];
            $rawBody = $tmpl['template_content'];
        } else {
            $rawSubject = "Penawaran Kerja Sama - {nama_perusahaan}";
            $rawBody = "Halo Kak {nama_client},\n\nPerkenalkan kami dari Tim Istana Komputer. Kami ingin menawarkan kebutuhan IT, rental laptop, atau program pengadaan yang bisa kami bantu kerja samakan dengan {nama_perusahaan}.\n\nTerima kasih,\nTim Istana Komputer";
        }

        $compName = !empty($lead['company_name']) ? $lead['company_name'] : ($lead['client_name'] . ' Company');
        $placeholders = ['{nama_client}', '{nama_perusahaan}', '{kategori}', '{kota}', '{alamat}', '{email}'];
        $values = [$lead['client_name'], $compName, $lead['category_name'] ?? '', $lead['city'] ?? '', $lead['address'] ?? '', $lead['email'] ?? ''];

        $subject = str_replace($placeholders, $values, $rawSubject);
        $body = str_replace($placeholders, $values, $rawBody);

        // Compute attachment preview info depending on attachment_type
        $attachmentName = null;
        $attachmentIsDynamic = false;
        if (!empty($tmpl['attachment_type']) && $tmpl['attachment_type'] == 'file' && !empty($tmpl['attachment_name'])) {
            $attachmentName = $tmpl['attachment_name'];
        } else if (!empty($tmpl['attachment_type']) && $tmpl['attachment_type'] == 'dynamic_pdf' && !empty($tmpl['pdf_content'])) {
            $rawPdfTitle = !empty($tmpl['pdf_title']) ? $tmpl['pdf_title'] : 'Penawaran Kerja Sama - {nama_perusahaan}';
            $pdfTitleFilled = str_replace($placeholders, $values, $rawPdfTitle);
            $safeName = preg_replace('/[^A-Za-z0-9\-\_\. ]/', '', $pdfTitleFilled);
            $safeName = trim(preg_replace('/\s+/', ' ', $safeName));
            $attachmentName = (substr($safeName, 0, 150) ?: ('Penawaran - ' . $compName)) . '.pdf';
            $attachmentIsDynamic = true;
        }

        return $this->response->setJSON([
            'success' => true,
            'to_email' => $lead['email'],
            'to_name' => $compName,
            'subject' => $subject,
            'body' => $body,
            'template_id_used' => $tmpl['template_id'] ?? null,
            'attachment_name' => $attachmentName,
            'attachment_is_dynamic' => $attachmentIsDynamic,
            'templates' => $db->table('ci_crm_email_templates')->where('company_id', $ctx['company_id'])->orderBy('is_default', 'DESC')->orderBy('template_id', 'DESC')->get()->getResultArray()
        ]);
    }

    /**
     * Actually sends the (user-reviewed) email via the marketing@istanakomputer.com
     * SMTP account, using credentials from .env (never hardcoded, never requested in chat).
     */
    public function send_lead_email()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $leadId = udecode($this->request->getPost('lead_id'));
        $subject = trim($this->request->getPost('subject') ?? '');
        $body = trim($this->request->getPost('body') ?? '');
        $templateId = $this->request->getPost('template_id');

        if (empty($subject) || empty($body)) {
            return $this->response->setJSON(['error' => 'Subject dan isi email wajib diisi.']);
        }

        $CrmLeadsModel = new CrmLeadsModel();
        $lead = $CrmLeadsModel->builder()
            ->select('ci_crm_leads.*, ci_crm_categories.name as category_name')
            ->join('ci_crm_categories', 'ci_crm_categories.category_id = ci_crm_leads.category_id', 'left')
            ->where('ci_crm_leads.lead_id', $leadId)
            ->where('ci_crm_leads.company_id', $ctx['company_id'])
            ->get()->getRowArray();
        if (!$lead) {
            return $this->response->setJSON(['error' => 'Lead tidak ditemukan.']);
        }
        if (empty($lead['email'])) {
            return $this->response->setJSON(['error' => 'Lead ini belum memiliki alamat email.']);
        }

        $smtpHost = env('MARKETING_SMTP_HOST');
        $smtpPort = env('MARKETING_SMTP_PORT');
        $smtpCrypto = env('MARKETING_SMTP_CRYPTO');
        $smtpUser = env('MARKETING_SMTP_USER');
        $smtpPass = env('MARKETING_SMTP_PASS');

        if (empty($smtpHost) || empty($smtpUser) || empty($smtpPass)) {
            return $this->response->setJSON(['error' => 'Konfigurasi SMTP marketing@istanakomputer.com belum diatur di .env server. Hubungi admin untuk menambahkan MARKETING_SMTP_HOST / PORT / CRYPTO / USER / PASS.']);
        }

        $emailService = \Config\Services::email();
        $emailService->initialize([
            'protocol'   => 'smtp',
            'SMTPHost'   => $smtpHost,
            'SMTPPort'   => $smtpPort,
            'SMTPCrypto' => $smtpCrypto,
            'SMTPUser'   => $smtpUser,
            'SMTPPass'   => $smtpPass,
            'mailType'   => 'html',
            'charset'    => 'utf-8',
            'newline'    => "\r\n"
        ]);

        $emailService->setFrom($smtpUser, 'Istana Komputer Marketing');
        $emailService->setTo($lead['email']);
        $emailService->setSubject($subject);
        $emailService->setMessage(nl2br(esc($body, 'html')));

        // Attach the template's file or generate+attach a dynamic PDF, depending on attachment_type
        $attachedFileName = null;
        $dynamicPdfTmpPath = null;
        if (!empty($templateId)) {
            $this->ensure_email_templates_table();
            $db = \Config\Database::connect();
            $tmplForAttachment = $db->table('ci_crm_email_templates')
                ->where('company_id', $ctx['company_id'])
                ->where('template_id', $templateId)
                ->get()->getRowArray();

            if ($tmplForAttachment && $tmplForAttachment['attachment_type'] == 'file'
                && !empty($tmplForAttachment['attachment_path']) && file_exists($tmplForAttachment['attachment_path'])) {
                $emailService->attach(
                    $tmplForAttachment['attachment_path'],
                    'attachment',
                    $tmplForAttachment['attachment_name'] ?: basename($tmplForAttachment['attachment_path'])
                );
                $attachedFileName = $tmplForAttachment['attachment_name'];
            } else if ($tmplForAttachment && $tmplForAttachment['attachment_type'] == 'dynamic_pdf'
                && !empty($tmplForAttachment['pdf_content'])) {
                $generated = $this->generate_dynamic_pdf_attachment($lead, $tmplForAttachment);
                if ($generated) {
                    $emailService->attach($generated['path'], 'attachment', $generated['name']);
                    $attachedFileName = $generated['name'];
                    $dynamicPdfTmpPath = $generated['path'];
                }
            }
        }

        if ($emailService->send()) {
            // Log this action in follow-up history, mirroring send_wa()
            $CrmLeadsFollowupModel = new CrmLeadsFollowupModel();
            $CrmLeadsFollowupModel->insert([
                'lead_id' => $lead['lead_id'],
                'company_id' => $ctx['company_id'],
                'notes' => 'Mengirim Email (' . $subject . ')' . ($attachedFileName ? ' + lampiran: ' . $attachedFileName : ''),
                'status_updated' => $lead['status'],
                'next_followup' => $lead['next_followup'],
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => $ctx['user_id']
            ]);

            $CrmLeadsModel->update($lead['lead_id'], [
                'last_followup' => date('Y-m-d H:i:s')
            ]);

            if ($dynamicPdfTmpPath && file_exists($dynamicPdfTmpPath)) {
                @unlink($dynamicPdfTmpPath);
            }

            return $this->response->setJSON(['success' => true, 'message' => 'Email berhasil dikirim ke ' . $lead['email'] . '.']);
        } else {
            if ($dynamicPdfTmpPath && file_exists($dynamicPdfTmpPath)) {
                @unlink($dynamicPdfTmpPath);
            }
            $debugMsg = $emailService->printDebugger(['headers']);
            return $this->response->setJSON(['error' => 'Gagal mengirim email. ' . strip_tags($debugMsg)]);
        }
    }

    // ==========================================
    // CARI TARGET BARU (Google Places API lead discovery)
    // ==========================================

    /**
     * Migration-safe: add lead_source / source_place_id columns to the existing
     * ci_crm_leads table (used to tag + dedupe leads imported from Google Places).
     */
    private function ensure_crm_leads_source_columns()
    {
        $db = \Config\Database::connect();
        $existingFields = $db->getFieldNames('ci_crm_leads');
        if (!in_array('lead_source', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_leads` ADD COLUMN `lead_source` varchar(150) DEFAULT NULL AFTER `notes`");
        }
        if (!in_array('source_place_id', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_leads` ADD COLUMN `source_place_id` varchar(255) DEFAULT NULL AFTER `lead_source`");
        }
        if (!in_array('wa_clicked_by', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_leads` ADD COLUMN `wa_clicked_by` int(11) DEFAULT NULL AFTER `whatsapp_status`");
        }
        if (!in_array('wa_clicked_at', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_leads` ADD COLUMN `wa_clicked_at` datetime DEFAULT NULL AFTER `wa_clicked_by`");
        }
        if (!in_array('created_by', $existingFields)) {
            $db->query("ALTER TABLE `ci_crm_leads` ADD COLUMN `created_by` int(11) DEFAULT NULL AFTER `company_id`");
        }
    }

    /**
     * Calls the Google Places API (legacy Text Search / Place Details, GET + API key),
     * mirroring the raw-curl pattern already used for the Gemini AI calls in this controller.
     */
    private function call_google_places_api($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            log_message('error', '[CRM Find Targets] Google Places API cURL error: ' . $err);
            return null;
        }
        $json = json_decode($raw, true);
        return $json;
    }

    public function find_targets()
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

        $this->ensure_crm_leads_source_columns();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = 'Cari Target Baru | ' . $xin_system['application_name'];
        $data['path_url'] = 'find_targets';
        $data['breadcrumbs'] = 'Cari Target Baru';

        $CrmCategoriesModel = new CrmCategoriesModel();
        $data['categories'] = $CrmCategoriesModel->where('company_id', $ctx['company_id'])
            ->orWhere('company_id', 0)
            ->orderBy('name', 'ASC')
            ->findAll();

        $data['api_key_configured'] = !empty(env('GOOGLE_PLACES_API_KEY'));

        $data['subview'] = view('erp/crm_leads/find_targets', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * AJAX: searches Google Places Text Search for the given keyword/location,
     * and flags results already imported into this company's CRM (by place_id).
     */
    public function search_places()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $apiKey = env('GOOGLE_PLACES_API_KEY');
        if (empty($apiKey)) {
            return $this->response->setJSON(['error' => 'GOOGLE_PLACES_API_KEY belum diatur di .env server. Hubungi admin untuk menambahkannya.']);
        }

        $keyword = trim($this->request->getPost('keyword') ?? '');
        $location = trim($this->request->getPost('location') ?? '');

        if (empty($keyword)) {
            return $this->response->setJSON(['error' => 'Kata kunci pencarian wajib diisi, contoh: event organizer.']);
        }

        $query = $keyword . (!empty($location) ? ' ' . $location : '');
        $url = 'https://maps.googleapis.com/maps/api/place/textsearch/json?query=' . urlencode($query) . '&key=' . urlencode($apiKey);

        $result = $this->call_google_places_api($url);
        if (!$result || !isset($result['status'])) {
            return $this->response->setJSON(['error' => 'Gagal menghubungi Google Places API.']);
        }
        if ($result['status'] == 'REQUEST_DENIED') {
            return $this->response->setJSON(['error' => 'Google Places API menolak request. Cek API key dan pastikan "Places API" (legacy) sudah di-enable di Google Cloud Console.']);
        }
        if ($result['status'] != 'OK' && $result['status'] != 'ZERO_RESULTS') {
            return $this->response->setJSON(['error' => 'Google Places API error: ' . $result['status']]);
        }

        $this->ensure_crm_leads_source_columns();
        $db = \Config\Database::connect();

        $places = [];
        foreach (($result['results'] ?? []) as $r) {
            $placeId = $r['place_id'] ?? null;
            if (!$placeId) continue;

            $alreadyImported = $db->table('ci_crm_leads')
                ->where('company_id', $ctx['company_id'])
                ->where('source_place_id', $placeId)
                ->countAllResults() > 0;

            $places[] = [
                'place_id'    => $placeId,
                'name'        => $r['name'] ?? '-',
                'address'     => $r['formatted_address'] ?? '',
                'rating'      => $r['rating'] ?? null,
                'ratings_total' => $r['user_ratings_total'] ?? null,
                'already_imported' => $alreadyImported
            ];
        }

        return $this->response->setJSON(['success' => true, 'places' => $places, 'query' => $query]);
    }

    /**
     * AJAX: imports the selected Google Places results into ci_crm_leads.
     * Fetches phone/website per place via Place Details (only for selected items, to limit API cost).
     */
    public function import_places_leads()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('crm_leads2', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk menambah data.']);
        }

        $apiKey = env('GOOGLE_PLACES_API_KEY');
        if (empty($apiKey)) {
            return $this->response->setJSON(['error' => 'GOOGLE_PLACES_API_KEY belum diatur di .env server.']);
        }

        $placeIds = $this->request->getPost('place_ids');
        $categoryId = $this->request->getPost('category_id');
        $keyword = trim($this->request->getPost('keyword') ?? '');

        if (empty($placeIds) || !is_array($placeIds)) {
            return $this->response->setJSON(['error' => 'Pilih minimal satu target untuk diimpor.']);
        }
        if (empty($categoryId)) {
            return $this->response->setJSON(['error' => 'Pilih kategori untuk lead yang diimpor.']);
        }

        $this->ensure_crm_leads_source_columns();
        $db = \Config\Database::connect();
        $CrmLeadsModel = new CrmLeadsModel();

        $imported = 0;
        $skipped = 0;

        foreach ($placeIds as $placeId) {
            $placeId = trim($placeId);
            if (empty($placeId)) continue;

            // Dedupe by place_id for this company
            $exists = $db->table('ci_crm_leads')
                ->where('company_id', $ctx['company_id'])
                ->where('source_place_id', $placeId)
                ->countAllResults() > 0;
            if ($exists) {
                $skipped++;
                continue;
            }

            $detailsUrl = 'https://maps.googleapis.com/maps/api/place/details/json?place_id=' . urlencode($placeId)
                . '&fields=name,formatted_address,formatted_phone_number,international_phone_number,website'
                . '&key=' . urlencode($apiKey);
            $detailsResult = $this->call_google_places_api($detailsUrl);

            if (!$detailsResult || ($detailsResult['status'] ?? '') != 'OK') {
                $skipped++;
                continue;
            }
            $place = $detailsResult['result'] ?? [];

            $rawPhone = $place['international_phone_number'] ?? ($place['formatted_phone_number'] ?? '');
            $contactNumber = $this->clean_phone_number($rawPhone);

            // Skip duplicate phone number (same rule as manual add_lead)
            if (!empty($contactNumber)) {
                $dupPhone = $CrmLeadsModel->where('company_id', $ctx['company_id'])
                    ->where('contact_number', $contactNumber)
                    ->first();
                if ($dupPhone) {
                    $skipped++;
                    continue;
                }
            }

            $CrmLeadsModel->insert([
                'company_id'      => $ctx['company_id'],
                'created_by'      => $ctx['user_id'],
                'client_name'     => $place['name'] ?? 'Tanpa Nama',
                'company_name'    => $place['name'] ?? '',
                'category_id'     => $categoryId,
                'address'         => $place['formatted_address'] ?? '',
                'contact_number'  => $contactNumber,
                'website'         => $place['website'] ?? '',
                'notes'           => 'Auto-import dari Google Places (kata kunci: ' . $keyword . ')',
                'status'          => 'Lead Baru',
                'lead_score'      => 20,
                'lead_source'     => 'Google Places: ' . $keyword,
                'source_place_id' => $placeId,
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s')
            ]);
            $imported++;
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => $imported . ' lead berhasil diimpor' . ($skipped > 0 ? ', ' . $skipped . ' dilewati (sudah ada/duplikat).' : '.')
        ]);
    }
}
