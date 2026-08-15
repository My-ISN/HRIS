<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class CreativeIdeasController extends BaseMobileController
{
    public function get_creative_leaderboard()
    {
        $db = \Config\Database::connect();
        $user_id = $this->request->getGet('user_id');

        // 1. Top 5 Global (based on count of approved ideas)
        // Group by user, count their approved ideas
        $top5 = $db->table('ci_complaints c')
            ->select('c.complaint_from as user_id, COUNT(c.complaint_id) as total_approved, u.first_name, u.last_name, u.profile_photo')
            ->join('ci_erp_users u', 'c.complaint_from = u.user_id')
            ->where('c.status', 1) // Approved
            ->groupBy('c.complaint_from')
            ->orderBy('total_approved', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        // 2. User's Rank
        // Get user's own approved count
        $user_approved_count = $db->table('ci_complaints')
            ->where('complaint_from', $user_id)
            ->where('status', 1)
            ->countAllResults();

        // Count how many users have MORE approved ideas than this user
        $rank_query = $db->table('ci_complaints')
            ->select('complaint_from, COUNT(complaint_id) as total')
            ->where('status', 1)
            ->groupBy('complaint_from')
            ->having('total >', $user_approved_count)
            ->countAllResults();

        $user_rank = $rank_query + 1;

        return $this->respond([
            'status' => true,
            'top5' => $top5,
            'user_rank' => [
                'rank' => $user_rank,
                'total_approved' => $user_approved_count
            ]
        ], 200);
    }


    public function get_creative_ideas()
    {
        $db = \Config\Database::connect();
        $user_id = $this->request->getGet('user_id');

        // Check permission: Creative Idea Module
        if (!$this->check_mobile_resource($user_id, 'creative_idea')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat ide kreatif.'], 403);
        }

        $type = $this->request->getGet('type'); // 'all' or 'mine'
        $limit = (int)($this->request->getGet('limit') ?? 10);
        $page = (int)($this->request->getGet('page') ?? 1);
        $offset = ($page - 1) * $limit;

        $builder = $db->table('ci_complaints c')
            ->select('c.*, u.first_name, u.last_name, u.profile_photo')
            ->join('ci_erp_users u', 'c.complaint_from = u.user_id');

        if ($type == 'mine') {
            $builder->where('c.complaint_from', $user_id);
        } else {
            // Tampilkan semua status agar ide yang baru diajukan (pending) juga terlihat
        }

        // Hitung total untuk paginasi
        $totalBuilder = clone $builder;
        $total_count = $totalBuilder->countAllResults();

        $ideas = $builder->orderBy('c.complaint_id', 'DESC')
            ->limit($limit, $offset)
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => $ideas,
            'total_count' => $total_count,
            'total_pages' => ceil($total_count / $limit),
            'current_page' => $page,
            'limit' => $limit
        ], 200);
    }


    public function submit_creative_idea()
    {
        $user_id = $this->request->getPost('user_id');

        // Check permission: Add Idea (idea2)
        if (!$this->check_mobile_resource($user_id, 'idea2')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menambah ide kreatif.'], 403);
        }

        $title = $this->request->getPost('title');
        $description = $this->request->getPost('description');

        if (!$user_id || !$title) {
            return $this->respond(['status' => false, 'message' => 'Judul ide wajib diisi.'], 400);
        }

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();

        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
        }

        $data = [
            'company_id' => $user['company_id'],
            'complaint_from' => $user_id,
            'title' => $title,
            'description' => $description,
            'status' => 0, // Pending
            'created_at' => date('d-m-Y h:i:s')
        ];

        if ($db->table('ci_complaints')->insert($data)) {
            return $this->respond(['status' => true, 'message' => 'Ide kreatif berhasil diajukan!'], 200);
        } else {
            return $this->respond(['status' => false, 'message' => 'Gagal menyimpan ide kreatif'], 500);
        }
    }


    public function update_creative_idea()
    {
        $user_id = $this->request->getPost('user_id');
        $idea_id = $this->request->getPost('idea_id');

        // Check permission: Edit Idea (idea3)
        if (!$this->check_mobile_resource($user_id, 'idea3')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengedit ide kreatif.'], 403);
        }

        $title = $this->request->getPost('title');
        $description = $this->request->getPost('description');
        $status = $this->request->getPost('status');

        if (!$idea_id) {
            return $this->respond(['status' => false, 'message' => 'Idea ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $data = [];
        if ($title !== null) $data['title'] = $title;
        if ($description !== null) $data['description'] = $description;
        if ($status !== null) $data['status'] = (int)$status;

        if (empty($data)) {
            return $this->respond(['status' => false, 'message' => 'No data to update'], 400);
        }

        if ($db->table('ci_complaints')->where('complaint_id', $idea_id)->update($data)) {
            return $this->respond(['status' => true, 'message' => 'Ide kreatif berhasil diperbarui!'], 200);
        } else {
            return $this->respond(['status' => false, 'message' => 'Gagal memperbarui ide kreatif'], 500);
        }
    }


    public function delete_creative_idea()
    {
        $user_id = $this->request->getPost('user_id');
        $idea_id = $this->request->getPost('idea_id');

        // Check permission: Delete Idea (idea4)
        if (!$this->check_mobile_resource($user_id, 'idea4')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus ide kreatif.'], 403);
        }

        if (!$idea_id) {
            return $this->respond(['status' => false, 'message' => 'Idea ID is required'], 400);
        }

        $db = \Config\Database::connect();
        if ($db->table('ci_complaints')->where('complaint_id', $idea_id)->delete()) {
            return $this->respond(['status' => true, 'message' => 'Ide kreatif berhasil dihapus!'], 200);
        } else {
            return $this->respond(['status' => false, 'message' => 'Gagal menghapus ide kreatif'], 500);
        }
    }
}