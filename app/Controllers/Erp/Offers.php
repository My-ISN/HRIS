<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\OffersModel;
use App\Models\OfferitemsModel;
use App\Models\OfferStatusHistoryModel;
use App\Models\LaptoppriceModel;
use App\Models\ProductsssModel;
use App\Models\NotificationsModel;
use CodeIgniter\HTTP\ResponseInterface;

class Offers extends BaseController
{
    protected $session;
    
    public function __construct()
    {
        $this->session = \Config\Services::session();
    }

    private function get_user_info()
    {
        $usession = $this->session->get('sup_username');
        if (!$usession) {
            return null;
        }
        $UsersModel = new UsersModel();
        return $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    }

    private function get_company_id($user_info)
    {
        return ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];
    }

    private function clean_amount($val)
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float)$val;
        }
        $str = trim((string)$val);
        $str = preg_replace('/[^0-9,\.\-]/', '', $str);
        if ($str === '' || $str === '-' || $str === '.' || $str === ',') {
            return 0.0;
        }

        // Format Indonesia: titik = pemisah ribuan, koma = desimal ("1.500.000,50").
        // Catatan: is_numeric("487.000") bernilai true di PHP, sehingga TIDAK boleh
        // langsung di-cast — harga "487.000" akan terbaca 487. (bug 9 Des 2026)
        $posTitik = strrpos($str, '.');
        $posKoma = strrpos($str, ',');
        $posAkhir = max($posTitik === false ? -1 : $posTitik, $posKoma === false ? -1 : $posKoma);

        if ($posAkhir === -1) {
            return (float)$str;                       // "487000"
        }

        $ekor = substr($str, $posAkhir + 1);
        if (strlen($ekor) === 3) {
            // 3 digit di belakang pemisah terakhir -> pemisah ribuan
            // ("487.000" => 487000, "1.500.000" => 1500000, "500,000" => 500000)
            $str = str_replace([',', '.'], '', $str);
            return (float)$str;
        }

        // Selain itu dianggap desimal: buang pemisah ribuan, pemisah terakhir jadi titik.
        $depan = substr($str, 0, $posAkhir);
        $depan = str_replace([',', '.'], '', $depan);
        return (float)($depan . '.' . $ekor);
    }

    public function index()
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && !in_array('offers1', staff_role_resource())) {
            $this->session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        // Get status counts for the dashboard cards
        $OffersModel = new OffersModel();
        $company_id = $this->get_company_id($user_info);

        $data['title'] = "Penawaran & Tracking | " . $xin_system['application_name'];
        $data['path_url'] = 'offers';
        $data['breadcrumbs'] = "Penawaran & Tracking";

        // Count offers by status:
        // 0: Draft, 1: Sudah Dikirim, 2: Menunggu Respon, 3: Follow Up, 4: Negosiasi, 5: Revisi, 6: Deal, 7: Tidak Deal, 8: Expired
        $data['count_all'] = $OffersModel->where('company_id', $company_id)->countAllResults();
        $data['count_draft'] = $OffersModel->where('company_id', $company_id)->where('status', 0)->countAllResults();
        $data['count_sent'] = $OffersModel->where('company_id', $company_id)->where('status', 1)->countAllResults();
        $data['count_waiting'] = $OffersModel->where('company_id', $company_id)->where('status', 2)->countAllResults();
        $data['count_followup'] = $OffersModel->where('company_id', $company_id)->where('status', 3)->countAllResults();
        $data['count_negotiation'] = $OffersModel->where('company_id', $company_id)->where('status', 4)->countAllResults();
        $data['count_revision'] = $OffersModel->where('company_id', $company_id)->where('status', 5)->countAllResults();
        $data['count_deal'] = $OffersModel->where('company_id', $company_id)->where('status', 6)->countAllResults();
        $data['count_nodeal'] = $OffersModel->where('company_id', $company_id)->where('status', 7)->countAllResults();
        $data['count_expired'] = $OffersModel->where('company_id', $company_id)->where('status', 8)->countAllResults();

        $data['subview'] = view('erp/offers/offers_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function offers_list()
    {
        try {
            log_message('info', '[Offers::offers_list] Called. isAJAX=' . ($this->request->isAJAX() ? 'true' : 'false'));

            $user_info = $this->get_user_info();
            if (!$user_info) {
                log_message('warning', '[Offers::offers_list] No user_info - returning empty data');
                return $this->response->setJSON(['data' => []]);
            }
            if ($user_info['user_type'] != 'company' && !in_array('offers1', staff_role_resource())) {
                return $this->response->setJSON(['data' => []]);
            }

            log_message('info', '[Offers::offers_list] user_info OK, user_id=' . ($user_info['user_id'] ?? 'N/A'));

        $OffersModel = new OffersModel();
        $UsersModel = new UsersModel();
        $company_id = $this->get_company_id($user_info);

        $status_filter = $this->request->getGet('status');
        $client_filter = $this->request->getGet('client_id');

        $builder = $OffersModel->where('company_id', $company_id);
        if ($status_filter !== null && $status_filter !== '') {
            $builder->where('status', intval($status_filter));
        }
        if ($client_filter !== null && $client_filter !== '') {
            $builder->where('customer_id', intval($client_filter));
        }

        $offers = $builder->orderBy('offer_id', 'DESC')->findAll();
        $data = [];

        $status_labels = [
            0 => '<span class="badge badge-light-secondary">Draft</span>',
            1 => '<span class="badge badge-light-primary">Sudah Dikirim</span>',
            2 => '<span class="badge badge-light-warning">Menunggu Respon</span>',
            3 => '<span class="badge badge-light-info">Follow Up</span>',
            4 => '<span class="badge badge-light-dark">Negosiasi</span>',
            5 => '<span class="badge badge-light-warning">Revisi Penawaran</span>',
            6 => '<span class="badge badge-light-success">Deal</span>',
            7 => '<span class="badge badge-light-danger">Tidak Deal</span>',
            8 => '<span class="badge badge-light-danger">Expired</span>',
        ];

        foreach ($offers as $offer) {
            if (!empty($offer['customer_name_manual'])) {
                $client_name = $offer['customer_name_manual'];
                if (!empty($offer['customer_company'])) {
                    $client_name .= ' (' . $offer['customer_company'] . ')';
                }
            } else {
                $client = $UsersModel->where('user_id', $offer['customer_id'])->first();
                $client_name = $client ? $client['first_name'] . ' ' . $client['last_name'] : 'Pelanggan';
                if ($client && !empty($client['company_name'])) {
                    $client_name .= ' (' . $client['company_name'] . ')';
                }
            }

            $is_company = ($user_info['user_type'] == 'company');
            $has_edit = $is_company || in_array('offers3', staff_role_resource());
            $has_delete = $is_company || in_array('offers4', staff_role_resource());

            $actions = '<div class="btn-group">';
            $actions .= '<a href="' . site_url('erp/offers/view/' . $offer['offer_id']) . '" class="btn btn-sm btn-icon btn-outline-primary" title="Detail"><i class="feather icon-eye"></i></a>';
            if ($has_edit && ($offer['status'] == 0 || $offer['status'] == 5)) {
                $actions .= '<a href="' . site_url('erp/offers/edit/' . $offer['offer_id']) . '" class="btn btn-sm btn-icon btn-outline-secondary" title="Edit"><i class="feather icon-edit"></i></a>';
            }
            if ($is_company || in_array('offers2', staff_role_resource())) {
                $actions .= '<a href="' . site_url('erp/offers/duplicate/' . $offer['offer_id']) . '" class="btn btn-sm btn-icon btn-outline-success" title="Duplikasi"><i class="feather icon-copy"></i></a>';
            }
            $actions .= '<a href="' . site_url('erp/offers/generate_pdf/' . $offer['offer_id']) . '" target="_blank" class="btn btn-sm btn-icon btn-outline-danger" title="Download PDF"><i class="feather icon-file-text"></i></a>';
            if ($has_delete) {
                $actions .= '<button type="button" class="btn btn-sm btn-icon btn-outline-danger delete-btn" data-record-id="' . $offer['offer_id'] . '" title="Hapus"><i class="feather icon-trash-2"></i></button>';
            }
            $actions .= '</div>';

            $formatted_total = "Rp " . number_format($offer['grand_total'], 0, ',', '.');

            $data[] = [
                'offer_number' => $offer['offer_number'],
                'client' => $client_name,
                'date' => date('d M Y', strtotime($offer['invoice_date'])),
                'due_date' => date('d M Y', strtotime($offer['invoice_due_date'])),
                'grand_total' => $formatted_total,
                'status' => $status_labels[$offer['status']] ?? 'Unknown',
                'action' => $actions
            ];
        }

            return $this->response->setJSON(['data' => $data]);
        } catch (\Throwable $e) {
            log_message('critical', '[Offers::offers_list] EXCEPTION: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            log_message('critical', '[Offers::offers_list] Trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON(['error' => $e->getMessage()]);
        }
    }

    public function client_offers_list()
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return $this->response->setJSON(['data' => []]);
        }

        $OffersModel = new OffersModel();
        $UsersModel = new UsersModel();
        $company_id = $this->get_company_id($user_info);
        $client_id = $this->request->getGet('client_id');

        if (empty($client_id)) {
            return $this->response->setJSON(['data' => []]);
        }

        $offers = $OffersModel->where('company_id', $company_id)
                              ->where('customer_id', $client_id)
                              ->orderBy('offer_id', 'DESC')
                              ->findAll();

        $data = [];
        $status_labels = [
            0 => '<span class="badge badge-light-secondary">Draft</span>',
            1 => '<span class="badge badge-light-primary">Sudah Dikirim</span>',
            2 => '<span class="badge badge-light-warning">Menunggu Respon</span>',
            3 => '<span class="badge badge-light-info">Follow Up</span>',
            4 => '<span class="badge badge-light-dark">Negosiasi</span>',
            5 => '<span class="badge badge-light-warning">Revisi Penawaran</span>',
            6 => '<span class="badge badge-light-success">Deal</span>',
            7 => '<span class="badge badge-light-danger">Tidak Deal</span>',
            8 => '<span class="badge badge-light-danger">Expired</span>',
        ];

        foreach ($offers as $offer) {
            $actions = '<div class="btn-group">';
            $actions .= '<a href="' . site_url('erp/offers/view/' . $offer['offer_id']) . '" class="btn btn-sm btn-icon btn-outline-primary" title="Detail" target="_blank"><i class="feather icon-eye"></i></a>';
            $actions .= '<a href="' . site_url('erp/offers/generate_pdf/' . $offer['offer_id']) . '" target="_blank" class="btn btn-sm btn-icon btn-outline-danger" title="Download PDF"><i class="feather icon-file-text"></i></a>';
            $actions .= '</div>';

            $formatted_total = "Rp " . number_format($offer['grand_total'], 0, ',', '.');

            $data[] = [
                'offer_number' => $offer['offer_number'],
                'date' => date('d M Y', strtotime($offer['invoice_date'])),
                'due_date' => date('d M Y', strtotime($offer['invoice_due_date'])),
                'grand_total' => $formatted_total,
                'status' => $status_labels[$offer['status']] ?? 'Unknown',
                'action' => $actions
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    public function create()
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && !in_array('offers2', staff_role_resource())) {
            $this->session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $company_id = $this->get_company_id($user_info);

        $xin_system = $SystemModel->where('setting_id', 1)->first();

        // Get customers list
        $data['clients'] = $UsersModel->where('company_id', $company_id)
                                      ->where('user_type', 'customer')
                                      ->orderBy('first_name', 'ASC')
                                      ->findAll();

        // Check if prefilled parameters exist (from duplication / revision)
        $prefill_id = $this->request->getGet('prefill');
        $prefill_type = $this->request->getGet('type'); // 'duplicate' or 'revise'
        $data['prefill'] = null;
        $data['prefill_items'] = [];

        if ($prefill_id) {
            $OffersModel = new OffersModel();
            $OfferitemsModel = new OfferitemsModel();
            $offer = $OffersModel->find($prefill_id);
            if ($offer && $offer['company_id'] == $company_id) {
                $data['prefill'] = $offer;
                $data['prefill_items'] = $OfferitemsModel->where('offer_id', $prefill_id)->findAll();
                $data['prefill_type'] = $prefill_type;
            }
        }

        // Generate automatic number: QTN-YYYYMMDD-XXXX
        $today = date('Y-m-d');
        $OffersModel = new OffersModel();
        $count = $OffersModel->where('company_id', $company_id)
                             ->where('DATE(created_at)', $today)
                             ->countAllResults();
        $seq = $count + 1;
        $data['next_offer_number'] = 'QTN-' . date('Ymd') . '-' . sprintf('%04d', $seq);

        $data['title'] = "Buat Penawaran Baru | " . $xin_system['application_name'];
        $data['path_url'] = 'create_offer';
        $data['breadcrumbs'] = "Buat Penawaran";

        $data['subview'] = view('erp/offers/create_offer', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_items()
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return "";
        }

        $LaptopModel = new \App\Models\LaptopModel();
        $laptop_products = $LaptopModel->getLaptopWithPrice();

        $html = '<div class="row item-row">';
        $html .= '  <div class="form-group mb-1 col-sm-12 col-md-5">';
        $html .= '    <label for="item_name">Pilih Produk / Jasa</label><br>';
        $html .= '    <select class="form-control item_name" name="item_name[]" data-plugin="select_hrms" data-placeholder="Pilih item...">';
        $html .= '      <option value=""></option>';
        $html .= '      <option value="__custom__">— Custom / Isi Manual —</option>';
        
        $html .= '      <optgroup label="Produk / Laptop">';
        foreach ($laptop_products as $lp) {
            $val = 'laptop_' . $lp['id'];
            $price = $lp['harga'] ?? 0;
            $label = $lp['nama_laptop'] . ' (' . $lp['kode_laptop'] . ')';
            $html .= '    <option value="' . esc($val) . '" item-price="' . esc($price) . '">' . esc($label) . '</option>';
        }
        $html .= '      </optgroup>';
        
        $html .= '    </select>';
        $html .= '    <input type="text" class="form-control custom-item-name mt-1" placeholder="Ketik nama item manual..." style="display:none;">';
        $html .= '  </div>';
        $html .= '  <div class="form-group mb-1 col-sm-12 col-md-2">';
        $html .= '    <label for="qty_hrs">Qty</label><br>';
        $html .= '    <input type="text" class="form-control qty_hrs" name="qty_hrs[]" value="1">';
        $html .= '  </div>';
        $html .= '  <div class="form-group mb-1 col-sm-12 col-md-2">';
        $html .= '    <label for="unit_price">Harga Satuan</label><br>';
        $html .= '    <input class="form-control unit_price" type="text" inputmode="numeric" name="unit_price[]" value="0" />';
        $html .= '  </div>';
        $html .= '  <div class="form-group mb-1 col-sm-12 col-md-2">';
        $html .= '    <label for="subtotal">Subtotal</label><br>';
        $html .= '    <input type="text" class="form-control sub-total-item" readonly="readonly" name="sub_total_item[]" value="0" />';
        $html .= '  </div>';
        $html .= '  <div class="form-group col-sm-12 col-md-1 text-xs-center mt-4">';
        $html .= '    <button type="button" class="btn btn-outline-danger btn-sm remove-invoice-item"><i class="fa fa-trash"></i></button>';
        $html .= '  </div>';
        $html .= '</div>';
        $html .= '<script type="text/javascript">
            $(document).ready(function(){
                $("[data-plugin=\'select_hrms\']").select2({ width:\'100%\' }); 
            });
        </script>';

        return $html;
    }

    public function store()
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return $this->response->setJSON(['error' => 'Not authenticated', 'csrf_hash' => csrf_hash()]);
        }
        if ($user_info['user_type'] != 'company' && !in_array('offers2', staff_role_resource())) {
            return $this->response->setJSON(['error' => lang('Dashboard.xin_error_unauthorized_module'), 'csrf_hash' => csrf_hash()]);
        }

        $company_id = $this->get_company_id($user_info);

        $customer_id = $this->request->getPost('customer_id');
        $customer_name_manual = $this->request->getPost('customer_name_manual');
        $customer_company = $this->request->getPost('customer_company');
        $customer_address = $this->request->getPost('customer_address');
        $invoice_date = $this->request->getPost('invoice_date');
        $invoice_due_date = $this->request->getPost('invoice_due_date');
        $offer_number = $this->request->getPost('offer_number');
        $discount_type = $this->request->getPost('discount_type');
        $discount_figure = $this->request->getPost('discount_figure');
        $tax_type = $this->request->getPost('tax_type'); // e.g. "11" for 11% PPN, or "0"
        $invoice_note = $this->request->getPost('invoice_note');
        
        $item_names = $this->request->getPost('item_name');
        $qty_hrs = $this->request->getPost('qty_hrs');
        $unit_prices = $this->request->getPost('unit_price');

        if (empty($customer_name_manual) && empty($customer_id)) {
            return $this->response->setJSON(['error' => 'Nama Pelanggan wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        if (empty($invoice_date) || empty($invoice_due_date)) {
            return $this->response->setJSON(['error' => 'Tanggal Penawaran & Tanggal Kedaluwarsa harus diisi.', 'csrf_hash' => csrf_hash()]);
        }
        if (empty($item_names)) {
            return $this->response->setJSON(['error' => 'Tambahkan minimal 1 produk/jasa.', 'csrf_hash' => csrf_hash()]);
        }

        // Calculate
        $sub_total_amount = 0;
        $items_data = [];

        foreach ($item_names as $k => $item_name) {
            if (empty($item_name)) continue;
            $qty = $this->clean_amount($qty_hrs[$k] ?? 1);
            if ($qty <= 0) $qty = 1;
            $price = $this->clean_amount($unit_prices[$k] ?? 0);
            $sub = $qty * $price;
            $sub_total_amount += $sub;

            $items_data[] = [
                'item_id' => $item_name,
                'item_qty' => $qty,
                'item_unit_price' => $price,
                'item_sub_total' => $sub,
                'created_at' => date('d-m-Y H:i:s')
            ];
        }

        if (empty($items_data)) {
            return $this->response->setJSON(['error' => 'Tambahkan minimal 1 produk/jasa.', 'csrf_hash' => csrf_hash()]);
        }

        // Discount calculations
        $discount_figure = $this->clean_amount($discount_figure);
        $total_discount = 0;
        if ($discount_type == '1') { // Flat
            $total_discount = $discount_figure;
        } else { // Percentage
            $total_discount = ($sub_total_amount / 100) * $discount_figure;
        }

        // Tax calculations
        $tax_rate = floatval($tax_type);
        $total_tax = (($sub_total_amount - $total_discount) / 100) * $tax_rate;

        // Grand Total
        $grand_total = $sub_total_amount - $total_discount + $total_tax;

        // Save Offer
        $OffersModel = new OffersModel();
        $offer_data = [
            'offer_number' => $offer_number,
            'company_id' => $company_id,
            'customer_id' => $customer_id ? intval($customer_id) : null,
            'customer_name_manual' => $customer_name_manual,
            'customer_company' => $customer_company,
            'customer_address' => $customer_address,
            'invoice_month' => date('Y-m', strtotime($invoice_date)),
            'invoice_date' => date('Y-m-d', strtotime($invoice_date)),
            'invoice_due_date' => date('Y-m-d', strtotime($invoice_due_date)),
            'sub_total_amount' => $sub_total_amount,
            'discount_type' => $discount_type,
            'discount_figure' => $discount_figure,
            'total_tax' => $total_tax,
            'tax_type' => $tax_type,
            'total_discount' => $total_discount,
            'grand_total' => $grand_total,
            'invoice_note' => $invoice_note ?? '',
            'status' => 0, // Draft
            'payment_method' => 0,
            'created_at' => date('d-m-Y H:i:s')
        ];

        $OffersModel->insert($offer_data);
        $offer_id = $OffersModel->getInsertID();

        // Save Items
        $OfferitemsModel = new OfferitemsModel();
        foreach ($items_data as &$item) {
            $item['offer_id'] = $offer_id;
            $OfferitemsModel->insert($item);
        }

        // Save Status Log
        $OfferStatusHistoryModel = new OfferStatusHistoryModel();
        $history_data = [
            'offer_id' => $offer_id,
            'old_status' => null,
            'new_status' => 0, // Draft
            'notes' => 'Draft Penawaran baru dibuat.',
            'changed_by' => $user_info['user_id'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        $OfferStatusHistoryModel->insert($history_data);

        // If this was a revision, mark the original offer status as Revised (5)
        $parent_id = $this->request->getPost('parent_offer_id');
        if ($parent_id) {
            $parent_offer = $OffersModel->find($parent_id);
            if ($parent_offer && $parent_offer['company_id'] == $company_id) {
                $old_status = $parent_offer['status'];
                $OffersModel->update($parent_id, ['status' => 5]); // Revisi Penawaran
                
                $OfferStatusHistoryModel->insert([
                    'offer_id' => $parent_id,
                    'old_status' => $old_status,
                    'new_status' => 5,
                    'notes' => 'Telah direvisi oleh Penawaran #' . $offer_number,
                    'changed_by' => $user_info['user_id'],
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }

        return $this->response->setJSON([
            'error' => '',
            'result' => 'Penawaran berhasil disimpan.',
            'offer_id' => $offer_id,
            'csrf_hash' => csrf_hash()
        ]);
    }

    public function edit($id)
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && !in_array('offers3', staff_role_resource())) {
            $this->session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $OffersModel = new OffersModel();
        $OfferitemsModel = new OfferitemsModel();
        $company_id = $this->get_company_id($user_info);

        $offer = $OffersModel->find($id);
        if (!$offer || $offer['company_id'] != $company_id) {
            return redirect()->to(site_url('erp/offers'));
        }

        // Only allow edit if draft (0) or revised (5)
        if ($offer['status'] != 0 && $offer['status'] != 5) {
            return redirect()->to(site_url('erp/offers/view/' . $id));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['offer'] = $offer;
        $data['items'] = $OfferitemsModel->where('offer_id', $id)->findAll();

        $data['clients'] = $UsersModel->where('company_id', $company_id)
                                      ->where('user_type', 'customer')
                                      ->orderBy('first_name', 'ASC')
                                      ->findAll();

        $data['title'] = "Edit Penawaran #" . $offer['offer_number'] . " | " . $xin_system['application_name'];
        $data['path_url'] = 'offers';
        $data['breadcrumbs'] = "Edit Penawaran";

        $data['subview'] = view('erp/offers/edit_offer', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function update($id)
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return $this->response->setJSON(['error' => 'Not authenticated', 'csrf_hash' => csrf_hash()]);
        }
        if ($user_info['user_type'] != 'company' && !in_array('offers3', staff_role_resource())) {
            return $this->response->setJSON(['error' => lang('Dashboard.xin_error_unauthorized_module'), 'csrf_hash' => csrf_hash()]);
        }

        $company_id = $this->get_company_id($user_info);
        $OffersModel = new OffersModel();
        $offer = $OffersModel->find($id);

        if (!$offer || $offer['company_id'] != $company_id) {
            return $this->response->setJSON(['error' => 'Penawaran tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $customer_id = $this->request->getPost('customer_id');
        $customer_name_manual = $this->request->getPost('customer_name_manual');
        $customer_company = $this->request->getPost('customer_company');
        $customer_address = $this->request->getPost('customer_address');
        $invoice_date = $this->request->getPost('invoice_date');
        $invoice_due_date = $this->request->getPost('invoice_due_date');
        $discount_type = $this->request->getPost('discount_type');
        $discount_figure = $this->request->getPost('discount_figure');
        $tax_type = $this->request->getPost('tax_type');
        $invoice_note = $this->request->getPost('invoice_note');
        
        $item_names = $this->request->getPost('item_name');
        $qty_hrs = $this->request->getPost('qty_hrs');
        $unit_prices = $this->request->getPost('unit_price');

        if (empty($customer_name_manual) && empty($customer_id)) {
            return $this->response->setJSON(['error' => 'Nama Pelanggan wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        if (empty($invoice_date) || empty($invoice_due_date)) {
            return $this->response->setJSON(['error' => 'Tanggal Penawaran & Tanggal Kedaluwarsa harus diisi.', 'csrf_hash' => csrf_hash()]);
        }
        if (empty($item_names)) {
            return $this->response->setJSON(['error' => 'Tambahkan minimal 1 produk/jasa.', 'csrf_hash' => csrf_hash()]);
        }

        // Calculate
        $sub_total_amount = 0;
        $items_data = [];

        foreach ($item_names as $k => $item_name) {
            if (empty($item_name)) continue;
            $qty = $this->clean_amount($qty_hrs[$k] ?? 1);
            if ($qty <= 0) $qty = 1;
            $price = $this->clean_amount($unit_prices[$k] ?? 0);
            $sub = $qty * $price;
            $sub_total_amount += $sub;

            $items_data[] = [
                'offer_id' => $id,
                'item_id' => $item_name,
                'item_qty' => $qty,
                'item_unit_price' => $price,
                'item_sub_total' => $sub,
                'created_at' => date('d-m-Y H:i:s')
            ];
        }

        if (empty($items_data)) {
            return $this->response->setJSON(['error' => 'Tambahkan minimal 1 produk/jasa.', 'csrf_hash' => csrf_hash()]);
        }

        // Discount calculations
        $discount_figure = $this->clean_amount($discount_figure);
        $total_discount = 0;
        if ($discount_type == '1') { // Flat
            $total_discount = $discount_figure;
        } else { // Percentage
            $total_discount = ($sub_total_amount / 100) * $discount_figure;
        }

        // Tax calculations
        $tax_rate = floatval($tax_type);
        $total_tax = (($sub_total_amount - $total_discount) / 100) * $tax_rate;

        // Grand Total
        $grand_total = $sub_total_amount - $total_discount + $total_tax;

        // Update Offer
        $offer_data = [
            'customer_id' => !empty($customer_id) ? intval($customer_id) : null,
            'customer_name_manual' => $customer_name_manual,
            'customer_company' => $customer_company,
            'customer_address' => $customer_address,
            'invoice_month' => date('Y-m', strtotime($invoice_date)),
            'invoice_date' => date('Y-m-d', strtotime($invoice_date)),
            'invoice_due_date' => date('Y-m-d', strtotime($invoice_due_date)),
            'sub_total_amount' => $sub_total_amount,
            'discount_type' => $discount_type,
            'discount_figure' => $discount_figure,
            'total_tax' => $total_tax,
            'tax_type' => $tax_type,
            'total_discount' => $total_discount,
            'grand_total' => $grand_total,
            'invoice_note' => $invoice_note ?? ''
        ];

        $OffersModel->update($id, $offer_data);

        // Delete old items
        $OfferitemsModel = new OfferitemsModel();
        $OfferitemsModel->where('offer_id', $id)->delete();

        // Save new Items
        foreach ($items_data as $item) {
            $OfferitemsModel->insert($item);
        }

        // Save Status Log
        $OfferStatusHistoryModel = new OfferStatusHistoryModel();
        $OfferStatusHistoryModel->insert([
            'offer_id' => $id,
            'old_status' => $offer['status'],
            'new_status' => $offer['status'],
            'notes' => 'Detail penawaran diperbarui.',
            'changed_by' => $user_info['user_id'],
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'error' => '',
            'result' => 'Penawaran berhasil diperbarui.',
            'offer_id' => $id,
            'csrf_hash' => csrf_hash()
        ]);
    }

    public function view($id)
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }

        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $OffersModel = new OffersModel();
        $OfferitemsModel = new OfferitemsModel();
        $OfferStatusHistoryModel = new OfferStatusHistoryModel();
        $company_id = $this->get_company_id($user_info);

        $offer = $OffersModel->find($id);
        if (!$offer || $offer['company_id'] != $company_id) {
            return redirect()->to(site_url('erp/offers'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = "Detail Penawaran #" . $offer['offer_number'] . " | " . $xin_system['application_name'];
        $data['path_url'] = 'offers';
        $data['breadcrumbs'] = "Detail Penawaran";
        $data['offer'] = $offer;

        // Client info
        $data['client'] = $UsersModel->where('user_id', $offer['customer_id'])->first();

        // Marketing info
        $data['marketing'] = $UsersModel->where('user_id', $offer['company_id'])->first();

        // Items info
        $items = $OfferitemsModel->where('offer_id', $id)->findAll();
        
        // Map item names
        $LaptoppriceModel = new LaptoppriceModel();
        $ProductsssModel = new ProductsssModel();
        
        foreach ($items as &$item) {
            $item_id = $item['item_id'];
            $item_name = 'Unknown Item';
            if (strpos($item_id, 'harga_') === 0) {
                $h_id = str_replace('harga_', '', $item_id);
                $rp = $LaptoppriceModel->find($h_id);
                if ($rp) {
                    $item_name = 'Sewa Laptop - Group: ' . $rp['nama_group'] . ' - ' . $rp['nama_harga'] . ' Hari';
                }
            } elseif (strpos($item_id, 'product_') === 0) {
                $p_id = str_replace('product_', '', $item_id);
                $sp = $ProductsssModel->find($p_id);
                if ($sp) {
                    $item_name = $sp['product_name'];
                }
            } else {
                // Backward compatibility
                $rp = $LaptoppriceModel->where('nama_harga', $item_id)->first();
                if ($rp) {
                    $item_name = 'Sewa Laptop - Group: ' . $rp['nama_group'] . ' - ' . $rp['nama_harga'] . ' Hari';
                } else {
                    $sp = $ProductsssModel->find($item_id);
                    if ($sp) {
                        $item_name = $sp['product_name'];
                    }
                }
            }
            $item['item_name'] = $item_name;
        }
        $data['items'] = $items;

        // Status history info
        $history = $OfferStatusHistoryModel->where('offer_id', $id)->orderBy('history_id', 'DESC')->findAll();
        foreach ($history as &$h) {
            $changer = $UsersModel->where('user_id', $h['changed_by'])->first();
            $h['changer_name'] = $changer ? $changer['first_name'] . ' ' . $changer['last_name'] : 'System';
        }
        $data['history'] = $history;

        $data['subview'] = view('erp/offers/view_offer', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function update_status()
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return $this->response->setJSON(['error' => 'Not authenticated', 'csrf_hash' => csrf_hash()]);
        }

        $company_id = $this->get_company_id($user_info);
        $offer_id = $this->request->getPost('offer_id');
        $new_status = intval($this->request->getPost('status'));
        $notes = $this->request->getPost('notes');

        $OffersModel = new OffersModel();
        $offer = $OffersModel->find($offer_id);

        if (!$offer || $offer['company_id'] != $company_id) {
            return $this->response->setJSON(['error' => 'Penawaran tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $old_status = $offer['status'];

        // Update status
        $OffersModel->update($offer_id, ['status' => $new_status]);

        // Save history
        $OfferStatusHistoryModel = new OfferStatusHistoryModel();
        $OfferStatusHistoryModel->insert([
            'offer_id' => $offer_id,
            'old_status' => $old_status,
            'new_status' => $new_status,
            'notes' => $notes ?? 'Status diubah secara manual.',
            'changed_by' => $user_info['user_id'],
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'error' => '',
            'result' => 'Status penawaran berhasil diubah.',
            'csrf_hash' => csrf_hash()
        ]);
    }

    public function duplicate($id)
    {
        return redirect()->to(site_url('erp/offers/create?prefill=' . $id . '&type=duplicate'));
    }

    public function revise($id)
    {
        return redirect()->to(site_url('erp/offers/create?prefill=' . $id . '&type=revise'));
    }

    public function generate_pdf($id)
    {
        $user_info = $this->get_user_info();
        if (!$user_info) {
            return "Please login to view PDF.";
        }

        $company_id = $this->get_company_id($user_info);
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $OffersModel = new OffersModel();
        $OfferitemsModel = new OfferitemsModel();

        $offer = $OffersModel->find($id);
        if (!$offer || $offer['company_id'] != $company_id) {
            return "Access denied.";
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['offer'] = $offer;
        $data['xin_system'] = $xin_system;
        $data['client'] = $UsersModel->where('user_id', $offer['customer_id'])->first();
        $data['company'] = $UsersModel->where('user_id', $offer['company_id'])->first();
        // Penanda tangan penawaran (arahan Owner, 9 Des 2026): Ridwan — Marketing Leader.
        $data['ttd_nama'] = 'Ridwan';
        $data['ttd_jabatan'] = 'Marketing Leader';

        // Items
        $items = $OfferitemsModel->where('offer_id', $id)->findAll();
        $LaptoppriceModel = new LaptoppriceModel();
        $ProductsssModel = new ProductsssModel();
        
        foreach ($items as &$item) {
            $item_id = $item['item_id'];
            $item_name = 'Unknown Item';
            if (strpos($item_id, 'harga_') === 0) {
                $h_id = str_replace('harga_', '', $item_id);
                $rp = $LaptoppriceModel->find($h_id);
                if ($rp) {
                    $item_name = 'Sewa Laptop - Group: ' . $rp['nama_group'] . ' - ' . $rp['nama_harga'] . ' Hari';
                }
            } elseif (strpos($item_id, 'product_') === 0) {
                $p_id = str_replace('product_', '', $item_id);
                $sp = $ProductsssModel->find($p_id);
                if ($sp) {
                    $item_name = $sp['product_name'];
                }
            } else {
                // Backward compatibility
                $rp = $LaptoppriceModel->where('nama_harga', $item_id)->first();
                if ($rp) {
                    $item_name = 'Sewa Laptop - Group: ' . $rp['nama_group'] . ' - ' . $rp['nama_harga'] . ' Hari';
                } else {
                    $sp = $ProductsssModel->find($item_id);
                    if ($sp) {
                        $item_name = $sp['product_name'];
                    }
                }
            }
            $item['item_name'] = $item_name;
        }
        $data['items'] = $items;

        $html = view('erp/offers/offer_pdf', $data);

        // Generate PDF using mPDF
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 12
        ]);
        
        $mpdf->SetTitle('Penawaran ' . $offer['offer_number']);
        $mpdf->WriteHTML($html);
        
        $this->response->setHeader('Content-Type', 'application/pdf');
        return $this->response->setBody($mpdf->Output('Penawaran_' . $offer['offer_number'] . '.pdf', 'I'));
    }

    public function check_reminders()
    {
        date_default_timezone_set('Asia/Jakarta');
        $db = \Config\Database::connect();
        
        // 1. Reminders for Nearing Expiration (H-2 and H-1)
        // Find offers whose invoice_due_date is today or tomorrow/day after, status is NOT Deal (6) and NOT Tidak Deal (7) and NOT Expired (8)
        $today = date('Y-m-d');
        $warning_date_1 = date('Y-m-d', strtotime('+1 day'));
        $warning_date_2 = date('Y-m-d', strtotime('+2 day'));

        $expiring_offers = $db->table('ci_stock_offers')
                              ->whereIn('invoice_due_date', [$today, $warning_date_1, $warning_date_2])
                              ->whereNotIn('status', [6, 7, 8])
                              ->get()
                              ->getResultArray();

        $NotificationsModel = new NotificationsModel();
        $reminder_count = 0;

        foreach ($expiring_offers as $offer) {
            // Check if reminder was already sent today for this offer to avoid duplicate daily alerts
            $notif_subject = 'Penawaran Mendekati Kedaluwarsa: #' . $offer['offer_number'];
            $already = $NotificationsModel->where('notification_code', 'offer_reminder_' . $offer['offer_id'])
                                          ->where('DATE(created_at)', $today)
                                          ->first();
            if (!$already) {
                // Insert Notification to creator (company_id/staff)
                $notif_data = [
                    'company_id'            => $offer['company_id'],
                    'subject'               => $notif_subject,
                    'notification_code'     => 'offer_reminder_' . $offer['offer_id'],
                    'department_id'         => 0,
                    'employee_id'           => $offer['company_id'], // Sent to the company/owner
                    'notification_priority' => 3, // High
                    'description'           => 'Penawaran #' . $offer['offer_number'] . ' akan kedaluwarsa pada ' . date('d M Y', strtotime($offer['invoice_due_date'])) . '. Hubungi pelanggan untuk konfirmasi!',
                    'notification_status'   => 1,
                    'created_by'            => 1, // System
                    'created_at'            => date('Y-m-d H:i:s')
                ];
                $NotificationsModel->insert($notif_data);
                $reminder_count++;
            }
        }

        // 2. Reminders for No Follow-up (Created/Sent > 3 days ago, and status is "Sudah Dikirim" or "Menunggu Respon")
        $three_days_ago = date('Y-m-d H:i:s', strtotime('-3 days'));
        
        $unfollowup_offers = $db->table('ci_stock_offers')
                               ->whereIn('status', [1, 2]) // Sudah Dikirim or Menunggu Respon
                               ->where('created_at <=', date('d-m-Y H:i:s', strtotime('-3 days')))
                               ->get()
                               ->getResultArray();

        foreach ($unfollowup_offers as $offer) {
            $notif_subject = 'Follow Up Penawaran: #' . $offer['offer_number'];
            $already = $NotificationsModel->where('notification_code', 'offer_followup_' . $offer['offer_id'])
                                          ->where('DATE(created_at)', $today)
                                          ->first();
            if (!$already) {
                $notif_data = [
                    'company_id'            => $offer['company_id'],
                    'subject'               => $notif_subject,
                    'notification_code'     => 'offer_followup_' . $offer['offer_id'],
                    'department_id'         => 0,
                    'employee_id'           => $offer['company_id'],
                    'notification_priority' => 2, // Medium
                    'description'           => 'Penawaran #' . $offer['offer_number'] . ' sudah dikirim lebih dari 3 hari lalu tapi belum di-follow up (status: ' . ($offer['status'] == 1 ? 'Sudah Dikirim' : 'Menunggu Respon') . ').',
                    'notification_status'   => 1,
                    'created_by'            => 1,
                    'created_at'            => date('Y-m-d H:i:s')
                ];
                $NotificationsModel->insert($notif_data);
                $reminder_count++;
            }
        }

        // 3. Update status of Expired offers
        $db->table('ci_stock_offers')
           ->where('invoice_due_date <', $today)
           ->whereNotIn('status', [6, 7, 8]) // not deal, not no-deal, not already expired
           ->update(['status' => 8]); // Mark as Expired

        echo "<h3>Offer Reminders Cron</h3>";
        echo "Finished. Reminded $reminder_count offers and updated expired statuses.\n";
    }

    public function delete_offer()
    {
        try {
            $user_info = $this->get_user_info();
            if (!$user_info) {
                return $this->response->setJSON(['error' => 'Not authenticated', 'csrf_hash' => csrf_hash()]);
            }
            if ($user_info['user_type'] != 'company' && !in_array('offers4', staff_role_resource())) {
                return $this->response->setJSON(['error' => lang('Dashboard.xin_error_unauthorized_module'), 'csrf_hash' => csrf_hash()]);
            }

            $id = $this->request->getPost('field_id');
            if (empty($id)) {
                $id = $this->request->getVar('id');
            }

            $OffersModel = new OffersModel();
            $OfferitemsModel = new OfferitemsModel();
            $OfferStatusHistoryModel = new OfferStatusHistoryModel();

            $offer = $OffersModel->find($id);
            if (!$offer) {
                return $this->response->setJSON([
                    'error' => 'Data penawaran tidak ditemukan.',
                    'csrf_hash' => csrf_hash()
                ]);
            }

            $company_id = $this->get_company_id($user_info);
            if ($offer['company_id'] != $company_id) {
                return $this->response->setJSON([
                    'error' => 'Anda tidak memiliki hak untuk menghapus data ini.',
                    'csrf_hash' => csrf_hash()
                ]);
            }

            // Perform deletion
            $OfferitemsModel->where('offer_id', $id)->delete();
            $OfferStatusHistoryModel->where('offer_id', $id)->delete();
            $OffersModel->delete($id);

            // Fetch new counts for real-time stats update
            $count_all = $OffersModel->where('company_id', $company_id)->countAllResults();
            $count_draft = $OffersModel->where('company_id', $company_id)->where('status', 0)->countAllResults();
            $count_sent = $OffersModel->where('company_id', $company_id)->where('status', 1)->countAllResults();
            $count_waiting = $OffersModel->where('company_id', $company_id)->where('status', 2)->countAllResults();
            $count_followup = $OffersModel->where('company_id', $company_id)->where('status', 3)->countAllResults();
            $count_negotiation = $OffersModel->where('company_id', $company_id)->where('status', 4)->countAllResults();
            $count_revision = $OffersModel->where('company_id', $company_id)->where('status', 5)->countAllResults();
            $count_deal = $OffersModel->where('company_id', $company_id)->where('status', 6)->countAllResults();
            $count_nodeal = $OffersModel->where('company_id', $company_id)->where('status', 7)->countAllResults();
            $count_expired = $OffersModel->where('company_id', $company_id)->where('status', 8)->countAllResults();

            return $this->response->setJSON([
                'result' => 'Data penawaran berhasil dihapus.',
                'csrf_hash' => csrf_hash(),
                'counts' => [
                    'all' => $count_all,
                    'draft' => $count_draft,
                    'sent' => $count_sent,
                    'waiting' => $count_waiting,
                    'followup' => $count_followup,
                    'negotiation' => $count_negotiation,
                    'revision' => $count_revision,
                    'deal' => $count_deal,
                    'nodeal' => $count_nodeal,
                    'expired' => $count_expired
                ]
            ]);
        } catch (\Throwable $e) {
            log_message('critical', '[Offers::delete_offer] EXCEPTION: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => $e->getMessage(),
                'csrf_hash' => csrf_hash()
            ]);
        }
    }
}
