<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class TicketsController extends BaseMobileController
{
    public function get_tickets()
    {
        $user_id = $this->request->getPost('user_id');
        $limit   = $this->request->getPost('limit');
        $offset  = $this->request->getPost('offset');

        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to view tickets.'], 403);
        }

        $db = \Config\Database::connect();

        // Count Total for Pagination
        $total_count = $db->table('ci_support_tickets')
            ->where('employee_id', $user_id)
            ->countAllResults();

        $builder = $db->table('ci_support_tickets t')
            ->select('t.*, d.department_name, u.first_name, u.last_name')
            ->join('ci_departments d', 't.department_id = d.department_id', 'left')
            ->join('ci_erp_users u', 't.employee_id = u.user_id', 'left')
            ->where('t.employee_id', $user_id)
            ->orderBy('t.ticket_id', 'DESC');

        if ($limit) {
            $builder->limit($limit, $offset ?: 0);
        }

        $tickets = $builder->get()->getResultArray();
        return $this->respond([
            'status' => true,
            'data' => $tickets,
            'total_count' => $total_count
        ]);
    }


    public function get_helpdesk_stats()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Access to stats denied.'], 403);
        }

        $db = \Config\Database::connect();

        // Stats by Priority
        $priority_stats = $db->table('ci_support_tickets')
            ->select('ticket_priority, COUNT(*) as count')
            ->where('employee_id', $user_id)
            ->groupBy('ticket_priority')
            ->get()->getResultArray();

        // Stats by Status
        $status_stats = $db->table('ci_support_tickets')
            ->select('ticket_status, COUNT(*) as count')
            ->where('employee_id', $user_id)
            ->groupBy('ticket_status')
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => [
                'priority' => $priority_stats,
                'status' => $status_stats
            ]
        ]);
    }


    public function create_ticket()
    {
        $user_id = $this->request->getPost('user_id');
        $subject = $this->request->getPost('subject');
        $priority = $this->request->getPost('priority'); // 1=Low, 2=Med, 3=High, 4=Critical
        $description = $this->request->getPost('description');
        $department_id = $this->request->getPost('department_id') ?: 1;

        if (!$user_id || !$subject || !$priority || !$description) {
            return $this->respond(['status' => false, 'message' => 'Semua field wajib diisi'], 400);
        }

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to create tickets.'], 403);
        }

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);

        // Helper function for random code usually exists in CI app or I can just generate one
        $ticket_code = strtoupper(substr(md5(time() . $user_id), 0, 8));

        $data = [
            'company_id'      => $user['company_id'] ?: 2,
            'ticket_code'     => $ticket_code,
            'subject'         => $subject,
            'employee_id'     => $user_id,
            'ticket_priority' => $priority,
            'department_id'   => $department_id,
            'description'     => $description,
            'ticket_status'   => 1, // 1=Open, 2=Closed
            'ticket_remarks'  => '',
            'created_by'      => $user_id,
            'created_at'      => date('d-m-Y H:i:s')
        ];

        if ($db->table('ci_support_tickets')->insert($data)) {
            $ticket_id = $db->insertID();

            // Tambahkan balasan pertama sebagai isi tiket
            $db->table('ci_support_ticket_reply')->insert([
                'company_id' => $data['company_id'],
                'ticket_id'  => $ticket_id,
                'sent_by'    => $user_id,
                'reply_text' => $description,
                'created_at' => date('d-m-Y H:i:s')
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Tiket berhasil dibuat',
                'ticket_id' => $ticket_id,
                'ticket_code' => $ticket_code
            ]);
        }

        return $this->respond(['status' => false, 'message' => 'Gagal membuat tiket'], 500);
    }


    public function get_ticket_details()
    {
        $ticket_id = $this->request->getGet('ticket_id');
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');

        if (!$ticket_id) return $this->respond(['status' => false, 'message' => 'Ticket ID is required'], 400);
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Access to ticket details denied.'], 403);
        }

        $db = \Config\Database::connect();

        $ticket = $db->table('ci_support_tickets t')
            ->select('t.*, d.department_name, u.first_name, u.last_name, u.profile_photo')
            ->join('ci_departments d', 't.department_id = d.department_id', 'left')
            ->join('ci_erp_users u', 't.employee_id = u.user_id', 'left')
            ->where('t.ticket_id', $ticket_id)
            ->get()->getRowArray();

        if (!$ticket) return $this->respond(['status' => false, 'message' => 'Tiket tidak ditemukan'], 404);

        $replies = $db->table('ci_support_ticket_reply r')
            ->select('r.*, u.first_name, u.last_name, u.profile_photo, u.user_type')
            ->join('ci_erp_users u', 'r.sent_by = u.user_id', 'left')
            ->where('r.ticket_id', $ticket_id)
            ->orderBy('r.ticket_reply_id', 'ASC')
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => [
                'ticket' => $ticket,
                'replies' => $replies
            ]
        ]);
    }


    public function add_ticket_reply()
    {
        $ticket_id = $this->request->getPost('ticket_id');
        $user_id = $this->request->getPost('user_id');
        $message = $this->request->getPost('message');

        if (!$ticket_id || !$user_id || !$message) {
            return $this->respond(['status' => false, 'message' => 'Pesan tidak boleh kosong'], 400);
        }

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_answer')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to reply to tickets.'], 403);
        }

        $db = \Config\Database::connect();
        $ticket = $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->get()->getRowArray();
        if (!$ticket) return $this->respond(['status' => false, 'message' => 'Tiket tidak ditemukan'], 404);

        $data = [
            'company_id' => $ticket['company_id'],
            'ticket_id'  => $ticket_id,
            'sent_by'    => $user_id,
            'reply_text' => $message,
            'created_at' => date('d-m-Y H:i:s')
        ];

        if ($db->table('ci_support_ticket_reply')->insert($data)) {
            // Update status ke Open jika sebelumnya Closed (opsional, tergantung alur bisnis)
            if ($ticket['ticket_status'] == 2) {
                $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->update(['ticket_status' => 1]);
            }

            return $this->respond(['status' => true, 'message' => 'Balasan berhasil dikirim']);
        }

        return $this->respond(['status' => false, 'message' => 'Gagal mengirim balasan'], 500);
    }


    public function delete_ticket()
    {
        $ticket_id = $this->request->getPost('ticket_id');
        $user_id = $this->request->getPost('user_id');

        if (!$ticket_id || !$user_id) return $this->respond(['status' => false, 'message' => 'Ticket ID and User ID are required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_delete')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to delete tickets.'], 403);
        }

        $db = \Config\Database::connect();

        // Optional: verify ownership
        if ($user_id) {
            $ticket = $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->get()->getRowArray();
            if (!$ticket || $ticket['employee_id'] != $user_id) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized or ticket not found'], 401);
            }
        }

        $db->transStart();
        $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->delete();
        $db->table('ci_support_ticket_reply')->where('ticket_id', $ticket_id)->delete();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respond(['status' => false, 'message' => 'Failed to delete ticket'], 500);
        }

        return $this->respond(['status' => true, 'message' => 'Ticket deleted successfully']);
    }
}