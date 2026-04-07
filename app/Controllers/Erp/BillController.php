<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;

use App\Models\EmailbillsModel;
use Config\Services;

class BillController extends BaseController
{
    protected $billModel;

    public function __construct()
    {
        $this->billModel = new EmailbillsModel();
    }

    // Menampilkan daftar tagihan
    public function index()
    {
        $data['bills'] = $this->billModel->findAll();
        return view('erp/email_bills/bill_list', $data);
    }

    // Menampilkan form tambah tagihan
    public function create()
    {
        return view('erp/email_bills/bill_form');
    }

    // Menyimpan tagihan baru
    public function store()
    {
        return "mantap";exit;
        
        $rules = [
            'bill_name' => 'required|min_length[3]|max_length[255]',
            'due_date' => 'required'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'bill_name' => $this->request->getPost('bill_name'),
            'due_date' => $this->request->getPost('due_date'),
            'status' => 'pending'
        ];

        $this->billModel->insert($data);
        return redirect()->to('/bills')->with('message', 'Tagihan berhasil ditambahkan.');
    }

    // use \Config\Email;

    private function sendEmailNotification($email, $subject, $message)
    {
        $emailService = \Config\Services::email();

        $emailService->setTo($email);
        $emailService->setSubject($subject);
        $emailService->setMessage($message);

        if ($emailService->send()) {
            return true;
        } else {
            return false;
        }
    }

    public function checkDueBills()
    {
        $today = date('Y-m-d');
        $bills = $this->billModel->where('due_date', $today)->where('status', 'pending')->findAll();

        foreach ($bills as $bill) {
            $subject = "Peringatan Jatuh Tempo: " . $bill['bill_name'];
            $message = "Tagihan " . $bill['bill_name'] . " jatuh tempo hari ini.";
            $this->sendEmailNotification('admin@example.com', $subject, $message);
        }
    }
}