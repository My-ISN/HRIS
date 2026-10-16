<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\OrdersModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;

class Orders extends BaseController
{
    private function _session()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        return $usession;
    }

    private function _baseData($usession)
    {
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();
        $company_id  = $user_info['user_type'] == 'staff'
            ? $user_info['company_id']
            : $usession['sup_user_id'];
        return [$user_info, $xin_system, $company_id];
    }

    public function paid_orders()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $InvoicesModel = new \App\Models\InvoicesModel();
        $q = $InvoicesModel->where('rental_id >', 0)->where('status', 1);
        if ($user_info['user_type'] == 'staff') {
            $q->where('company_id', $user_info['company_id']);
        } elseif ($user_info['user_type'] == 'customer') {
            $q->where('client_id', $usession['sup_user_id']);
        } elseif ($user_info['user_type'] == 'company') {
            $q->where('company_id', $usession['sup_user_id']);
        }
        $invoices = $q->orderBy('invoice_id', 'DESC')->findAll();

        $data = [
            'title'      => 'Invoice Paid',
            'path_url'   => 'paid_orders',
            'user_info'  => $user_info,
            'xin_system' => $xin_system,
            'subview'    => view('erp/rent_plan/invoice_paid', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
                'invoices'   => $invoices,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function unpaid_orders()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $InvoicesModel = new \App\Models\InvoicesModel();
        $q = $InvoicesModel->where('rental_id >', 0)->where('status', 0);
        if ($user_info['user_type'] == 'staff') {
            $q->where('company_id', $user_info['company_id']);
        } elseif ($user_info['user_type'] == 'customer') {
            $q->where('client_id', $usession['sup_user_id']);
        } elseif ($user_info['user_type'] == 'company') {
            $q->where('company_id', $usession['sup_user_id']);
        }
        $invoices = $q->orderBy('invoice_id', 'DESC')->findAll();

        $data = [
            'title'      => 'Invoice Unpaid',
            'path_url'   => 'unpaid_orders',
            'user_info'  => $user_info,
            'xin_system' => $xin_system,
            'subview'    => view('erp/rent_plan/invoice_unpaid', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
                'invoices'   => $invoices,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    // [BARU] Invoice gabungan (Paid + Unpaid dalam 1 halaman, 2 tab)
    public function invoice_orders()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $BillingModel = new \App\Models\RentalBillingModel();
        $BillingModel->ensureTable();

        // 1. Rental yang memiliki jadwal tagihan bulanan (ci_rental_billings) TIDAK BOLEH
        //    diambil dari ci_invoices sebagai 1 invoice kontrak borongan.
        $multiRentalRows = $BillingModel->select('rental_id')->distinct()->findAll();
        $multiRentalIds  = !empty($multiRentalRows)
            ? array_values(array_unique(array_filter(array_map('intval', array_column($multiRentalRows, 'rental_id')))))
            : [];

        $InvoicesModelPaid = new \App\Models\InvoicesModel();
        $qPaid = $InvoicesModelPaid->where('rental_id >', 0)->where('status', 1);
        if (!empty($multiRentalIds)) {
            $qPaid->whereNotIn('rental_id', $multiRentalIds);
        }
        if ($user_info['user_type'] == 'staff') {
            $qPaid->where('company_id', $user_info['company_id']);
        } elseif ($user_info['user_type'] == 'customer') {
            $qPaid->where('client_id', $usession['sup_user_id']);
        } elseif ($user_info['user_type'] == 'company') {
            $qPaid->where('company_id', $usession['sup_user_id']);
        }
        $invoices_paid = $qPaid->orderBy('invoice_id', 'DESC')->findAll();

        $InvoicesModelUnpaid = new \App\Models\InvoicesModel();
        $qUnpaid = $InvoicesModelUnpaid->where('rental_id >', 0)->where('status', 0);
        if (!empty($multiRentalIds)) {
            $qUnpaid->whereNotIn('rental_id', $multiRentalIds);
        }
        if ($user_info['user_type'] == 'staff') {
            $qUnpaid->where('company_id', $user_info['company_id']);
        } elseif ($user_info['user_type'] == 'customer') {
            $qUnpaid->where('client_id', $usession['sup_user_id']);
        } elseif ($user_info['user_type'] == 'company') {
            $qUnpaid->where('company_id', $usession['sup_user_id']);
        }
        $invoices_unpaid = $qUnpaid->orderBy('invoice_id', 'DESC')->findAll();

        // 2. Ambil tagihan bulanan dari ci_rental_billings yang berstatus 'issued' dan 'paid'
        $userType = $user_info['user_type'] ?? '';
        if ($userType === 'customer') {
            $scope   = 'client';
            $scopeId = (int) $usession['sup_user_id'];
        } elseif ($userType === 'staff') {
            $scope   = 'company';
            $scopeId = (int) $user_info['company_id'];
        } else {
            $scope   = 'company';
            $scopeId = (int) $usession['sup_user_id'];
        }

        $billingRows = $BillingModel->getInvoiceRows($scope, $scopeId);
        $uniqueBillings = [];
        $seenBillingIds = [];
        foreach ($billingRows as $br) {
            $bId = (int)($br['billing_id'] ?? 0);
            if ($bId > 0 && !isset($seenBillingIds[$bId])) {
                $seenBillingIds[$bId] = true;
                $uniqueBillings[] = $br;
            }
        }

        // 3. Kumpulkan metadata rental (jenis sewa, nama penyewa) untuk semua baris
        $RentalModel = new \App\Models\RentalModel();
        $rental_ids = array_values(array_unique(array_filter(array_merge(
            array_column($invoices_paid, 'rental_id'),
            array_column($invoices_unpaid, 'rental_id'),
            array_column($uniqueBillings, 'rental_id')
        ))));
        $rentals_map = [];
        if (!empty($rental_ids)) {
            $rental_rows = $RentalModel
                ->select('rental_id, jenis_sewa, nama_pribadi, nama_perusahaan')
                ->whereIn('rental_id', $rental_ids)
                ->findAll();
            foreach ($rental_rows as $rr) {
                $rentals_map[$rr['rental_id']] = $rr;
            }
        }

        foreach ($invoices_paid as &$inv) {
            $rId = (int)($inv['rental_id'] ?? 0);
            $rr = $rentals_map[$rId] ?? null;
            $jenis = $rr['jenis_sewa'] ?? null;
            $inv['jenis_sewa']   = $jenis;
            $inv['renter_name']  = $rr
                ? ($jenis === 'perusahaan' ? ($rr['nama_perusahaan'] ?? '') : ($rr['nama_pribadi'] ?? ''))
                : '';
            $inv['billing_id']   = 0;
            $inv['period_no']    = 0;
            $inv['period_total'] = 0;
        }
        unset($inv);

        foreach ($invoices_unpaid as &$inv) {
            $rId = (int)($inv['rental_id'] ?? 0);
            $rr = $rentals_map[$rId] ?? null;
            $jenis = $rr['jenis_sewa'] ?? null;
            $inv['jenis_sewa']   = $jenis;
            $inv['renter_name']  = $rr
                ? ($jenis === 'perusahaan' ? ($rr['nama_perusahaan'] ?? '') : ($rr['nama_pribadi'] ?? ''))
                : '';
            $inv['billing_id']   = 0;
            $inv['period_no']    = 0;
            $inv['period_total'] = 0;
        }
        unset($inv);

        // 4. Masukkan tagihan bulanan ke tab Paid & Unpaid masing-masing
        foreach ($uniqueBillings as $b) {
            $rId = (int)$b['rental_id'];
            $rr  = $rentals_map[$rId] ?? null;
            $jenis = $rr['jenis_sewa'] ?? null;
            $renter_name = $rr
                ? ($jenis === 'perusahaan' ? ($rr['nama_perusahaan'] ?? '') : ($rr['nama_pribadi'] ?? ''))
                : '';

            $invRow = [
                'invoice_id'       => 0,
                'invoice_number'   => !empty($b['rental_invoice_number']) ? $b['rental_invoice_number'] : ('R' . $b['rental_id']),
                'company_id'       => (int)($b['company_id'] ?? 0),
                'client_id'        => (int)($b['client_id'] ?: ($b['renter_id'] ?? 0)),
                'rental_id'        => $rId,
                'invoice_date'     => $b['issue_date'],
                'invoice_due_date' => $b['due_date'],
                'grand_total'      => (float)$b['amount'],
                'status'           => ($b['status'] === 'paid' ? 1 : 0),
                'billing_id'       => (int)$b['billing_id'],
                'period_no'        => (int)$b['period_no'],
                'period_total'     => (int)$b['period_total'],
                'jenis_sewa'       => $jenis,
                'renter_name'      => $renter_name,
                'created_at'       => $b['issued_at'] ?? $b['issue_date'],
            ];

            if ($b['status'] === 'paid') {
                $invoices_paid[] = $invRow;
            } elseif ($b['status'] === 'issued') {
                $invoices_unpaid[] = $invRow;
            }
        }

        // 5. Urutkan invoice terbaru di posisi teratas
        $sortInvoices = function (array &$invoices) {
            usort($invoices, function ($a, $b) {
                $tsA = strtotime($a['invoice_date'] ?? '') ?: (strtotime($a['created_at'] ?? '') ?: 0);
                $tsB = strtotime($b['invoice_date'] ?? '') ?: (strtotime($b['created_at'] ?? '') ?: 0);
                if ($tsA !== $tsB) {
                    return $tsB <=> $tsA;
                }
                $idA = (int)($a['invoice_id'] ?? 0) ?: (int)($a['billing_id'] ?? 0);
                $idB = (int)($b['invoice_id'] ?? 0) ?: (int)($b['billing_id'] ?? 0);
                return $idB <=> $idA;
            });
        };
        $sortInvoices($invoices_paid);
        $sortInvoices($invoices_unpaid);

        $data = [
            'title'      => 'Invoice',
            'path_url'   => 'invoice_orders',
            'user_info'  => $user_info,
            'xin_system' => $xin_system,
            'subview'    => view('erp/rent_plan/invoice_combined', [
                'user_info'       => $user_info,
                'xin_system'      => $xin_system,
                'invoices_paid'   => $invoices_paid,
                'invoices_unpaid' => $invoices_unpaid,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function stock_orders()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Sales Orders',
            'path_url' => 'stock_orders',
            'subview'  => view('erp/inventory/salesorder/stock_orders', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function create_order()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Create Order',
            'path_url' => 'create_order',
            'subview'  => view('erp/inventory/salesorder/create_order', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function order_details($id = null)
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Order Details',
            'path_url' => 'stock_orders',
            'subview'  => view('erp/inventory/salesorder/order_details', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
                'id'         => $id,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function edit_order($id = null)
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Edit Order',
            'path_url' => 'stock_orders',
            'subview'  => view('erp/inventory/salesorder/edit_order', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
                'id'         => $id,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function view_order_invoice($id = null)
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Order Invoice',
            'path_url' => 'stock_orders',
            'subview'  => view('erp/inventory/salesorder/view_order_invoice', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
                'id'         => $id,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function packed_orders()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Packed Orders',
            'path_url' => 'packed_orders',
            'subview'  => view('erp/inventory/salesorder/order_status_packed', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function delivered_orders()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Delivered Orders',
            'path_url' => 'delivered_orders',
            'subview'  => view('erp/inventory/salesorder/order_status_delivered', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function cancelled_orders()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Cancelled Orders',
            'path_url' => 'cancelled_orders',
            'subview'  => view('erp/inventory/salesorder/order_status_cancelled', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function price_offers()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Price Offers',
            'path_url' => 'price_offers',
            'subview'  => view('erp/inventory/salesorder/price_offers', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function create_offer()
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $data = [
            'title'    => 'Create Offer',
            'path_url' => 'price_offers',
            'subview'  => view('erp/inventory/salesorder/create_offer', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function delete_order()
    {
        if ($this->request->getPost('type') == 'delete_record') {
            $Return   = ['result' => '', 'error' => '', 'csrf_hash' => ''];
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $Return['csrf_hash'] = csrf_hash();

            $id          = udecode($this->request->getPost('_token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
            $OrdersModel = new OrdersModel();
            $UsersModel  = new UsersModel();
            $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id  = $user_info['user_type'] == 'staff'
                ? $user_info['company_id']
                : $usession['sup_user_id'];

            $order = $OrdersModel->where('order_id', $id)->where('company_id', $company_id)->first();
            if (!$order) {
                $Return['error'] = 'Order tidak ditemukan.';
                return $this->response->setJSON($Return);
            }

            $result = $OrdersModel->where('order_id', $id)->where('company_id', $company_id)->delete($id);
            if ($result) {
                $Return['result'] = 'Order berhasil dihapus.';
            } else {
                $Return['error'] = 'Gagal menghapus order.';
            }
            return $this->response->setJSON($Return);
        }
        return $this->response->setJSON(['error' => 'Invalid request']);
    }
    public function delete_invoice()
    {
        if ($this->request->getPost('type') == 'delete_record') {
            $Return   = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $id       = udecode($this->request->getPost('_token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

            $InvoicesModel = new \App\Models\InvoicesModel();
            $UsersModel    = new \App\Models\UsersModel();
            $user_info     = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id    = $user_info['user_type'] == 'staff' ? $user_info['company_id'] : $usession['sup_user_id'];

            $invoice = $InvoicesModel->where('invoice_id', $id)->where('company_id', $company_id)->first();
            if (!$invoice) {
                $Return['error'] = 'Invoice tidak ditemukan.';
                return $this->response->setJSON($Return);
            }

            $result = $InvoicesModel->delete($id);
            $Return['csrf_hash'] = csrf_hash();
            $Return['result']    = $result ? 'Invoice berhasil dihapus.' : '';
            $Return['error']     = $result ? '' : 'Gagal menghapus invoice.';
            return $this->response->setJSON($Return);
        }
        return $this->response->setJSON(['error' => 'Invalid request']);
    }

    public function app_order_detail($id)
    {
        $usession = $this->_session();
        [$user_info, $xin_system, $company_id] = $this->_baseData($usession);

        $db = \Config\Database::connect();
        $order = $db->table('ci_app_orders')->where('id', $id)->get()->getRowArray();
        
        if (!$order) {
            return redirect()->to(site_url('erp/orders-history'))->with('error', 'Order tidak ditemukan');
        }

        // Pastikan hanya owner atau super_admin yang bisa lihat (opsional, tergantung logic Anda)
        // if ($user_info['user_type'] == 'customer' && $order['user_id'] != $usession['sup_user_id']) { return redirect()->to(site_url('erp/orders-history')); }

        $items = $db->table('ci_app_order_items')->where('order_id', $id)->get()->getResultArray();
        $customer = $db->table('ci_erp_users')->where('user_id', $order['user_id'])->get()->getRowArray();

        $data = [
            'title'    => 'Order Detail',
            'path_url' => 'orders_history',
            'subview'  => view('erp/rent_plan/app_order_detail', [
                'user_info'  => $user_info,
                'xin_system' => $xin_system,
                'order'      => $order,
                'items'      => $items,
                'customer'   => $customer
            ]),
        ];
        return view('erp/layout/layout_main', $data);
    }
}
