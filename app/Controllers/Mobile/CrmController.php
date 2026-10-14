<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;
use App\Libraries\CrmWaChat;

class CrmController extends BaseMobileController
{
    private function resolveCompanyId($user)
    {
        if (empty($user)) return 2;
        if (($user['user_type'] ?? '') === 'staff') {
            return !empty($user['company_id']) ? (int)$user['company_id'] : 2;
        } elseif (($user['user_type'] ?? '') === 'company') {
            return (int)$user['user_id'];
        } else {
            return !empty($user['company_id']) ? (int)$user['company_id'] : 2;
        }
    }

    public function get_crm_categories()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $categories = $db->table('ci_crm_categories')
                ->where('company_id', $company_id)
                ->orWhere('company_id', 0)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();

            return $this->respond(['status' => true, 'data' => $categories]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: LIST & STATS

    public function get_crm_leads()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $page = (int)($this->request->getGet('page') ?: 1);
            $limit = (int)($this->request->getGet('limit') ?: 10);
            $search = $this->request->getGet('search');
            $category_id = $this->request->getGet('category_id');
            $status = $this->request->getGet('status');

            // Stats
            $total_leads = $db->table('ci_crm_leads')->where('company_id', $company_id)->countAllResults();
            $new_leads = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('status', 'Lead Baru')->countAllResults();
            $uncontacted = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('status', 'Lead Baru')->countAllResults();
            $today = date('Y-m-d');
            $today_followups = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('next_followup', $today)->countAllResults();
            $deal_leads = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('status', 'Deal')->countAllResults();

            $builder = $db->table('ci_crm_leads l')
                ->select('l.*, c.name as category_name, NULLIF(TRIM(CONCAT(COALESCE(wu.first_name, ""), " ", COALESCE(wu.last_name, ""))), "") as wa_clicked_by_name, wu.username as wa_clicked_by_username')
                ->join('ci_crm_categories c', 'c.category_id = l.category_id', 'left')
                ->join('ci_erp_users wu', 'wu.user_id = l.wa_clicked_by', 'left')
                ->where('l.company_id', $company_id);

            if ($search) {
                $builder->groupStart()
                    ->like('l.client_name', $search)
                    ->orLike('l.company_name', $search)
                    ->orLike('l.contact_number', $search)
                    ->orLike('l.email', $search)
                    ->orLike('l.city', $search)
                    ->groupEnd();
            }

            if ($category_id && $category_id != 'all') {
                $builder->where('l.category_id', $category_id);
            }

            if ($status && $status != 'all') {
                $builder->where('l.status', $status);
            }

            $count_builder = clone $builder;
            $total_records = $count_builder->countAllResults();
            $total_pages = ceil($total_records / $limit);
            $offset = ($page - 1) * $limit;

            $data = $builder->orderBy('l.lead_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            $categories = $db->table('ci_crm_categories')
                ->where('company_id', $company_id)
                ->orWhere('company_id', 0)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'stats' => [
                    'total_leads' => $total_leads,
                    'new_leads' => $new_leads,
                    'uncontacted' => $uncontacted,
                    'today_followups' => $today_followups,
                    'deal_leads' => $deal_leads
                ],
                'categories' => $categories,
                'data' => $data,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total_records,
                    'total_pages' => $total_pages
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: DETAIL

    public function get_crm_lead_detail()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        $lead_id = $this->request->getGet('lead_id') ?: $this->request->getPost('lead_id');
        if (!$user_id || !$lead_id) return $this->respond(['status' => false, 'message' => 'User ID and Lead ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $lead = $db->table('ci_crm_leads l')
                ->select('l.*, c.name as category_name, NULLIF(TRIM(CONCAT(COALESCE(wu.first_name, ""), " ", COALESCE(wu.last_name, ""))), "") as wa_clicked_by_name, wu.username as wa_clicked_by_username')
                ->join('ci_crm_categories c', 'c.category_id = l.category_id', 'left')
                ->join('ci_erp_users wu', 'wu.user_id = l.wa_clicked_by', 'left')
                ->where('l.lead_id', $lead_id)
                ->get()->getRowArray();

            if (!$lead) return $this->respond(['status' => false, 'message' => 'Lead not found'], 404);

            // Riwayat follow-up: kolom penanggung jawab di ci_crm_leads_followup adalah `created_by`
            // (dulu controller ini memakai `staff_user_id` yang tidak ada -> query gagal/HTTP 500).
            // `followup_notes` & `followup_date` dikirim sebagai alias supaya APK versi lama
            // (yang masih membaca nama lama) ikut menampilkan riwayatnya.
            $followups = $db->table('ci_crm_leads_followup f')
                ->select('f.*, f.notes AS followup_notes, f.created_at AS followup_date, u.first_name, u.last_name, u.username, NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ""), " ", COALESCE(u.last_name, ""))), "") as staff_name')
                ->join('ci_erp_users u', 'u.user_id = f.created_by', 'left')
                ->where('f.lead_id', $lead_id)
                ->orderBy('f.followup_id', 'DESC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'lead' => $lead,
                'followups' => $followups
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1b. CRM LEADS: SIAPKAN CHAT WA — template chat + tandai staf yang menekan tombol.
    // Satu-satunya jalur yang dipakai aplikasi Android; logikanya sama dengan versi web
    // (Erp\CrmLeads::send_wa) karena keduanya memakai App\Libraries\CrmWaChat.

    public function crm_lead_wa()
    {
        $user_id  = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        $lead_id  = $this->request->getGet('lead_id') ?: $this->request->getPost('lead_id');
        $rawDraft = $this->request->getGet('use_draft') ?? $this->request->getPost('use_draft');
        $useDraft = in_array(strtolower((string) $rawDraft), ['1', 'true', 'yes'], true);

        if (!$user_id || !$lead_id) {
            return $this->respond(['status' => false, 'message' => 'User ID and Lead ID required'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $lead = $db->table('ci_crm_leads l')
                ->select('l.*, c.name as category_name')
                ->join('ci_crm_categories c', 'c.category_id = l.category_id', 'left')
                ->where('l.lead_id', $lead_id)
                ->where('l.company_id', $company_id)
                ->get()->getRowArray();

            if (!$lead) return $this->respond(['status' => false, 'message' => 'Lead not found'], 404);

            $phone = CrmWaChat::normalisePhone($lead['contact_number'] ?? '');
            if ($phone === '') {
                return $this->respond(['status' => false, 'message' => 'Nomor WhatsApp lead ini kosong'], 400);
            }

            $composed = CrmWaChat::composeMessage($db, (int) $company_id, (int) $user_id, $lead, $useDraft);
            CrmWaChat::recordClick($db, $lead, (int) $user_id);

            return $this->respond([
                'status'             => true,
                'lead_id'            => (int) $lead_id,
                'phone'              => $phone,
                'message'            => $composed['message'],
                'sumber_pesan'       => $composed['source'],
                'template_id'        => $composed['template_id'],
                'template_name'      => $composed['template_name'],
                'wa_url'             => 'https://wa.me/' . $phone . '?text=' . urlencode($composed['message']),
                'wa_clicked_by'      => (int) $user_id,
                'wa_clicked_by_name' => CrmWaChat::staffName($user, $user_id),
                'wa_clicked_at'      => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: SAVE (ADD / EDIT)
    public function save_crm_lead()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $lead_id = $this->request->getPost('lead_id');
            $data = [
                'company_id' => $company_id,
                'client_name' => $this->request->getPost('client_name') ?: '',
                'company_name' => $this->request->getPost('company_name') ?: '',
                'category_id' => (int)($this->request->getPost('category_id') ?: 0),
                'address' => $this->request->getPost('address') ?: '',
                'city' => $this->request->getPost('city') ?: '',
                'contact_number' => $this->request->getPost('contact_number') ?: '',
                'email' => $this->request->getPost('email') ?: '',
                'website' => $this->request->getPost('website') ?: '',
                'notes' => $this->request->getPost('notes') ?: '',
                'status' => $this->request->getPost('status') ?: 'Lead Baru',
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($this->request->getPost('next_followup')) {
                $data['next_followup'] = $this->request->getPost('next_followup');
            }

            if ($lead_id) {
                $db->table('ci_crm_leads')->where('lead_id', $lead_id)->where('company_id', $company_id)->update($data);
                return $this->respond(['status' => true, 'message' => 'Lead berhasil diperbarui']);
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('ci_crm_leads')->insert($data);
                return $this->respond(['status' => true, 'message' => 'Lead berhasil ditambahkan']);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: DELETE

    public function delete_crm_lead()
    {
        $user_id = $this->request->getPost('user_id');
        $lead_id = $this->request->getPost('lead_id');
        if (!$user_id || !$lead_id) return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);

        try {
            $db = \Config\Database::connect();
            $db->table('ci_crm_leads_followup')->where('lead_id', $lead_id)->delete();
            $db->table('ci_crm_leads')->where('lead_id', $lead_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Lead berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: ADD FOLLOWUP

    public function add_crm_lead_followup()
    {
        $user_id = $this->request->getPost('user_id');
        $lead_id = $this->request->getPost('lead_id');
        // Nama kolom yang diterima dari APK: `followup_notes`/`new_status` (versi lama) atau
        // `notes`/`status` (versi web) — dua-duanya diterima supaya APK lama tetap jalan.
        $notes = $this->request->getPost('followup_notes') ?: $this->request->getPost('notes');
        $next_followup = $this->request->getPost('next_followup');
        $new_status = $this->request->getPost('new_status') ?: $this->request->getPost('status');

        if (!$user_id || !$lead_id || !$notes) return $this->respond(['status' => false, 'message' => 'User ID, Lead ID, and notes required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $lead = $db->table('ci_crm_leads')->where('lead_id', $lead_id)->get()->getRowArray();
            if (!$lead) return $this->respond(['status' => false, 'message' => 'Lead not found'], 404);

            $now = date('Y-m-d H:i:s');

            // Struktur nyata ci_crm_leads_followup: notes / status_updated / next_followup / created_by.
            // (Versi lama menulis `staff_user_id`, `followup_date`, `followup_notes` yang tidak ada
            // di tabel -> follow-up dari HP selalu gagal.)
            $db->table('ci_crm_leads_followup')->insert([
                'lead_id'        => $lead_id,
                'company_id'     => $lead['company_id'] ?? $company_id,
                'notes'          => $notes,
                'status_updated' => $new_status ?: ($lead['status'] ?? 'Lead Baru'),
                'next_followup'  => $next_followup ?: null,
                'created_at'     => $now,
                'created_by'     => (int) $user_id,
            ]);

            $lead_update = [
                'last_followup' => $now,
                'updated_at'    => $now,
            ];
            if ($next_followup) $lead_update['next_followup'] = $next_followup;
            if ($new_status) $lead_update['status'] = $new_status;

            $db->table('ci_crm_leads')->where('lead_id', $lead_id)->update($lead_update);

            return $this->respond(['status' => true, 'message' => 'Follow up berhasil ditambahkan']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: LIST

    public function get_crm_customers()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $page = (int)($this->request->getGet('page') ?: 1);
            $limit = (int)($this->request->getGet('limit') ?: 10);
            $search = $this->request->getGet('search');
            $category_id = $this->request->getGet('category_id');
            $status = $this->request->getGet('status');
            $customer_type = $this->request->getGet('customer_type');

            $builder = $db->table('ci_crm_customers cu')
                ->select('cu.*, c.name as category_name')
                ->join('ci_crm_categories c', 'c.category_id = cu.category_id', 'left')
                ->where('cu.company_id', $company_id);

            if ($search) {
                $builder->groupStart()
                    ->like('cu.client_name', $search)
                    ->orLike('cu.company_name', $search)
                    ->orLike('cu.contact_number', $search)
                    ->orLike('cu.email', $search)
                    ->orLike('cu.city', $search)
                    ->groupEnd();
            }

            if ($category_id && $category_id != 'all') {
                $builder->where('cu.category_id', $category_id);
            }

            if ($status && $status != 'all') {
                $builder->where('cu.status', $status);
            }

            if ($customer_type && $customer_type != 'all') {
                $builder->where('cu.customer_type', $customer_type);
            }

            $count_builder = clone $builder;
            $total_records = $count_builder->countAllResults();
            $total_pages = ceil($total_records / $limit);
            $offset = ($page - 1) * $limit;

            $data = $builder->orderBy('cu.customer_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            $categories = $db->table('ci_crm_categories')
                ->where('company_id', $company_id)
                ->orWhere('company_id', 0)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'categories' => $categories,
                'data' => $data,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total_records,
                    'total_pages' => $total_pages
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: DETAIL

    public function get_crm_customer_detail()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        $customer_id = $this->request->getGet('customer_id') ?: $this->request->getPost('customer_id');
        if (!$user_id || !$customer_id) return $this->respond(['status' => false, 'message' => 'User ID and Customer ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $customer = $db->table('ci_crm_customers cu')
                ->select('cu.*, c.name as category_name')
                ->join('ci_crm_categories c', 'c.category_id = cu.category_id', 'left')
                ->where('cu.customer_id', $customer_id)
                ->get()->getRowArray();

            if (!$customer) return $this->respond(['status' => false, 'message' => 'Customer not found'], 404);

            $followups = $db->table('ci_crm_customer_followup f')
                ->select('f.*, f.notes AS followup_notes, u.first_name, u.last_name, u.username, NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ""), " ", COALESCE(u.last_name, ""))), "") as staff_name')
                ->join('ci_erp_users u', 'u.user_id = f.created_by', 'left')
                ->where('f.customer_id', $customer_id)
                ->orderBy('f.followup_id', 'DESC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'customer' => $customer,
                'followups' => $followups
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: SAVE (ADD / EDIT)

    public function save_crm_customer()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $customer_id = $this->request->getPost('customer_id');
            $data = [
                'company_id' => $company_id,
                'customer_type' => $this->request->getPost('customer_type') ?: 'Customer Baru',
                'client_name' => $this->request->getPost('client_name') ?: '',
                'company_name' => $this->request->getPost('company_name') ?: '',
                'category_id' => (int)($this->request->getPost('category_id') ?: 0),
                'contact_number' => $this->request->getPost('contact_number') ?: '',
                'email' => $this->request->getPost('email') ?: '',
                'city' => $this->request->getPost('city') ?: '',
                'address' => $this->request->getPost('address') ?: '',
                'notes' => $this->request->getPost('notes') ?: '',
                'followup_period_months' => (int)($this->request->getPost('followup_period_months') ?: 1),
                'status' => $this->request->getPost('status') ?: 'Active',
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($this->request->getPost('next_followup')) {
                $data['next_followup'] = $this->request->getPost('next_followup');
            }

            if ($customer_id) {
                $db->table('ci_crm_customers')->where('customer_id', $customer_id)->where('company_id', $company_id)->update($data);
                return $this->respond(['status' => true, 'message' => 'Customer berhasil diperbarui']);
            } else {
                $data['created_by'] = $user_id;
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('ci_crm_customers')->insert($data);
                return $this->respond(['status' => true, 'message' => 'Customer berhasil ditambahkan']);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: DELETE

    public function delete_crm_customer()
    {
        $user_id = $this->request->getPost('user_id');
        $customer_id = $this->request->getPost('customer_id');
        if (!$user_id || !$customer_id) return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);

        try {
            $db = \Config\Database::connect();
            $db->table('ci_crm_customer_followup')->where('customer_id', $customer_id)->delete();
            $db->table('ci_crm_customers')->where('customer_id', $customer_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Customer berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: ADD FOLLOWUP

    public function add_crm_customer_followup()
    {
        $user_id = $this->request->getPost('user_id');
        $customer_id = $this->request->getPost('customer_id');
        // Terima nama kolom lama (APK terpasang) maupun nama baru.
        $notes = $this->request->getPost('followup_notes') ?: $this->request->getPost('notes');
        $next_followup = $this->request->getPost('next_followup');
        $new_status = $this->request->getPost('new_status') ?: $this->request->getPost('status');

        if (!$user_id || !$customer_id || !$notes) return $this->respond(['status' => false, 'message' => 'User ID, Customer ID, and notes required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $customer = $db->table('ci_crm_customers')->where('customer_id', $customer_id)->get()->getRowArray();
            if (!$customer) return $this->respond(['status' => false, 'message' => 'Customer not found'], 404);

            $now = date('Y-m-d H:i:s');

            // Struktur nyata ci_crm_customer_followup: notes / followup_date / next_followup / created_by.
            // (Versi lama menulis `staff_user_id` & `followup_notes` yang tidak ada di tabel.)
            $db->table('ci_crm_customer_followup')->insert([
                'customer_id'   => $customer_id,
                'company_id'    => $customer['company_id'] ?? $company_id,
                'notes'         => $notes,
                'followup_date' => date('Y-m-d'),
                'next_followup' => $next_followup ?: null,
                'created_by'    => (int) $user_id,
                'created_at'    => $now,
            ]);

            $cust_update = [
                'last_followup' => $now,
                'updated_at'    => $now,
            ];
            if ($next_followup) $cust_update['next_followup'] = $next_followup;
            if ($new_status) $cust_update['status'] = $new_status;

            $db->table('ci_crm_customers')->where('customer_id', $customer_id)->update($cust_update);

            return $this->respond(['status' => true, 'message' => 'Follow up customer berhasil ditambahkan']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: LIST

    public function get_crm_competitors()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $page = (int)($this->request->getGet('page') ?: 1);
            $limit = (int)($this->request->getGet('limit') ?: 10);
            $search = $this->request->getGet('search');
            $type_category = $this->request->getGet('type_category');
            $status = $this->request->getGet('status');

            $builder = $db->table('ci_crm_competitors c')
                ->where('c.company_id', $company_id);

            if ($search) {
                $builder->groupStart()
                    ->like('c.name', $search)
                    ->orLike('c.business_category', $search)
                    ->orLike('c.city', $search)
                    ->orLike('c.address', $search)
                    ->groupEnd();
            }

            if ($type_category && $type_category != 'all') {
                $builder->where('c.type_category', $type_category);
            }

            if ($status && $status != 'all') {
                $builder->where('c.status', $status);
            }

            $count_builder = clone $builder;
            $total_records = $count_builder->countAllResults();
            $total_pages = ceil($total_records / $limit);
            $offset = ($page - 1) * $limit;

            $data = $builder->orderBy('c.competitor_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => $data,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total_records,
                    'total_pages' => $total_pages
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: DETAIL

    public function get_crm_competitor_detail()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        $competitor_id = $this->request->getGet('competitor_id') ?: $this->request->getPost('competitor_id');
        if (!$user_id || !$competitor_id) return $this->respond(['status' => false, 'message' => 'User ID and Competitor ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $competitor = $db->table('ci_crm_competitors c')
                ->where('c.competitor_id', $competitor_id)
                ->get()->getRowArray();

            if (!$competitor) return $this->respond(['status' => false, 'message' => 'Competitor not found'], 404);

            $logs = $db->table('ci_crm_competitor_logs l')
                ->select('l.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'u.user_id = l.user_id', 'left')
                ->where('l.competitor_id', $competitor_id)
                ->orderBy('l.log_id', 'DESC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'competitor' => $competitor,
                'logs' => $logs
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: SAVE

    public function save_crm_competitor()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = $this->resolveCompanyId($user);

            $competitor_id = $this->request->getPost('competitor_id');
            $data = [
                'company_id' => $company_id,
                'name' => $this->request->getPost('name') ?: '',
                'type_category' => $this->request->getPost('type_category') ?: 'kompetitor',
                'business_category' => $this->request->getPost('business_category') ?: '',
                'address' => $this->request->getPost('address') ?: '',
                'city' => $this->request->getPost('city') ?: '',
                'latitude' => (float)($this->request->getPost('latitude') ?: 0),
                'longitude' => (float)($this->request->getPost('longitude') ?: 0),
                'google_rating' => (float)($this->request->getPost('google_rating') ?: 0),
                'google_reviews_count' => (int)($this->request->getPost('google_reviews_count') ?: 0),
                'operating_hours' => $this->request->getPost('operating_hours') ?: '',
                'photo_url' => $this->request->getPost('photo_url') ?: '',
                'description' => $this->request->getPost('description') ?: '',
                'status' => $this->request->getPost('status') ?: 'Active',
                'website' => $this->request->getPost('website') ?: '',
                'google_maps_url' => $this->request->getPost('google_maps_url') ?: '',
                'whatsapp' => $this->request->getPost('whatsapp') ?: '',
                'instagram' => $this->request->getPost('instagram') ?: '',
                'facebook' => $this->request->getPost('facebook') ?: '',
                'tiktok' => $this->request->getPost('tiktok') ?: '',
                'shopee' => $this->request->getPost('shopee') ?: '',
                'tokopedia' => $this->request->getPost('tokopedia') ?: '',
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($competitor_id) {
                $db->table('ci_crm_competitors')->where('competitor_id', $competitor_id)->where('company_id', $company_id)->update($data);
                $db->table('ci_crm_competitor_logs')->insert([
                    'competitor_id' => $competitor_id,
                    'user_id' => $user_id,
                    'action_type' => 'Update Info',
                    'notes' => 'Memperbarui data kompetitor dari mobile app',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                return $this->respond(['status' => true, 'message' => 'Data kompetitor berhasil diperbarui']);
            } else {
                $data['pic_user_id'] = $user_id;
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('ci_crm_competitors')->insert($data);
                $new_id = $db->insertID();
                $db->table('ci_crm_competitor_logs')->insert([
                    'competitor_id' => $new_id,
                    'user_id' => $user_id,
                    'action_type' => 'Kunjungan/Observasi',
                    'notes' => 'Menambahkan data kompetitor baru dari mobile app',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                return $this->respond(['status' => true, 'message' => 'Data kompetitor berhasil ditambahkan']);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: DELETE

    public function delete_crm_competitor()
    {
        $user_id = $this->request->getPost('user_id');
        $competitor_id = $this->request->getPost('competitor_id');
        if (!$user_id || !$competitor_id) return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);

        try {
            $db = \Config\Database::connect();
            $db->table('ci_crm_competitor_logs')->where('competitor_id', $competitor_id)->delete();
            $db->table('ci_crm_competitors')->where('competitor_id', $competitor_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Data kompetitor berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}