<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class AnnouncementsController extends BaseMobileController
{
    public function get_announcements()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear any accidental output or warnings
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        $department_id = (int)($this->request->getGet('department_id') ?? 0);
        $designation_id = (int)($this->request->getGet('designation_id') ?? 0);

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // Use FIND_IN_SET since IDs are stored as comma-separated strings
        // Re-added date filter for better performance and relevance
        // Optimized selectivity: avoid large text fields in list view
        $sql = "SELECT a.announcement_id, a.title, a.summary, a.created_at, 
                       (CASE WHEN s.announcement_id IS NULL THEN 0 ELSE 1 END) as is_seen
                FROM ci_announcements a
                LEFT JOIN ci_announcements_seen s ON a.announcement_id = s.announcement_id AND s.user_id = ?
                WHERE a.is_active = 1
                AND (a.department_id = '0' OR a.department_id = '' OR FIND_IN_SET(?, a.department_id))
                AND (a.designation_id = '0' OR a.designation_id = '' OR FIND_IN_SET(?, a.designation_id))
                AND (s.is_deleted IS NULL OR s.is_deleted = 0)
                ORDER BY a.announcement_id DESC 
                LIMIT 50";

        try {
            $announcements = $db->query($sql, [(int)$user_id, (int)$department_id, (int)$designation_id])->getResultArray();
            return $this->respond([
                'status' => true,
                'data' => $announcements,
                'debug' => [
                    'user_id' => $user_id,
                    'dept_id' => $department_id,
                    'desig_id' => $designation_id
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
        }
    }


    public function get_unread_announcements_count()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        $department_id = (int)($this->request->getGet('department_id') ?? 0);
        $designation_id = (int)($this->request->getGet('designation_id') ?? 0);

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $sql = "SELECT COUNT(*) as unread_count, MAX(a.announcement_id) as latest_id
                FROM ci_announcements a
                LEFT JOIN ci_announcements_seen s ON a.announcement_id = s.announcement_id AND s.user_id = ?
                WHERE a.is_active = 1
                AND (a.department_id = '0' OR a.department_id = '' OR FIND_IN_SET(?, a.department_id))
                AND (a.designation_id = '0' OR a.designation_id = '' OR FIND_IN_SET(?, a.designation_id))
                AND (s.is_deleted IS NULL OR s.is_deleted = 0)
                AND s.announcement_id IS NULL";

        try {
            $row = $db->query($sql, [(int)$user_id, (int)$department_id, (int)$designation_id])->getRow();

            $unread_count = (int)($row->unread_count ?? 0);
            $latest_id = (int)($row->latest_id ?? 0);
            $latest_title = '';
            $latest_summary = '';

            if ($latest_id > 0) {
                $latest = $db->table('ci_announcements')
                    ->select('title, summary')
                    ->where('announcement_id', $latest_id)
                    ->get()->getRow();
                if ($latest) {
                    $latest_title = $latest->title;
                    $latest_summary = $latest->summary;
                }
            }

            return $this->respond([
                'status' => true,
                'unread_count' => $unread_count,
                'latest_announcement_id' => $latest_id,
                'latest_title' => $latest_title,
                'latest_summary' => $latest_summary
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'DB Error'], 500);
        }
    }


    public function mark_announcement_seen()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $announcement_id = $this->request->getPost('announcement_id');

        if (!$user_id || !$announcement_id) {
            return $this->respond(['status' => false, 'message' => 'User ID and Announcement ID are required'], 400);
        }

        $db = \Config\Database::connect();

        // Check if already seen
        $check = $db->table('ci_announcements_seen')
            ->where('user_id', $user_id)
            ->where('announcement_id', $announcement_id)
            ->get()->getRow();

        if (!$check) {
            $db->table('ci_announcements_seen')->insert([
                'user_id' => $user_id,
                'announcement_id' => $announcement_id,
                'viewed_at' => date('Y-m-d H:i:s')
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'Announcement marked as seen'], 200);
    }


    public function mark_all_announcements_seen()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $department_id = (int)$this->request->getPost('department_id');
        $designation_id = (int)$this->request->getPost('designation_id');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $sql = "SELECT a.announcement_id 
                FROM ci_announcements a
                LEFT JOIN ci_announcements_seen s ON a.announcement_id = s.announcement_id AND s.user_id = ?
                WHERE a.is_active = 1
                AND (a.department_id = '0' OR a.department_id = '' OR FIND_IN_SET(?, a.department_id))
                AND (a.designation_id = '0' OR a.designation_id = '' OR FIND_IN_SET(?, a.designation_id))
                AND s.announcement_id IS NULL";

        $unread = $db->query($sql, [(int)$user_id, (int)$department_id, (int)$designation_id])->getResultArray();

        foreach ($unread as $row) {
            $db->table('ci_announcements_seen')->insert([
                'user_id' => $user_id,
                'announcement_id' => $row['announcement_id'],
                'viewed_at' => date('Y-m-d H:i:s')
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'All announcements marked as seen'], 200);
    }


    public function clear_seen_announcements()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        try {
            $db->query("ALTER TABLE ci_announcements_seen ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
        } catch (\Exception $e) {
        }

        $db->table('ci_announcements_seen')
            ->where('user_id', $user_id)
            ->update(['is_deleted' => 1]);

        return $this->respond(['status' => true, 'message' => 'Seen announcements cleared from view'], 200);
    }


    public function get_announcement_details()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $announcement_id = $this->request->getGet('announcement_id');

        if (!$announcement_id) {
            return $this->respond(['status' => false, 'message' => 'Announcement ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $announcement = $db->table('ci_announcements')
            ->where('announcement_id', $announcement_id)
            ->get()->getRowArray();

        if ($announcement) {
            return $this->respond([
                'status' => true,
                'data' => $announcement
            ], 200);
        }

        return $this->respond(['status' => false, 'message' => 'Announcement not found'], 404);
    }
}