<?php

namespace App\Controllers\Mobile;

use CodeIgniter\API\ResponseTrait;

/**
 * NotesController - Mobile API Module
 * Handles CRUD for personal notes (ci_notes), readable by owner & shared users.
 */
class NotesController extends BaseMobileController
{
    use ResponseTrait;

    // ── GET /mobileapi/get_notes ──────────────────────────────────────────────
    public function get_notes()
    {
        $user_id = $this->request->getVar('user_id');
        $search  = $this->request->getVar('search') ?? '';

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_notes_view') && !$this->check_mobile_resource($user_id, 'mobile_notes_enable') && !$this->check_mobile_resource($user_id, 'notes')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk membuka Notes'], 403);
        }

        try {
            $db = \Config\Database::connect();

            // Notes milik sendiri
            $builder = $db->table('ci_notes n')
                ->select('n.note_id, n.title, n.text, n.color, n.is_pinned, n.created_at, n.updated_at,
                          u.first_name as author_name, 0 as is_shared, NULL as shared_by_name')
                ->join('ci_erp_users u', 'u.user_id = n.created_by', 'left')
                ->where('n.created_by', $user_id);

            if ($search) {
                $builder->groupStart()
                    ->like('n.title', $search)
                    ->orLike('n.text', $search)
                    ->groupEnd();
            }

            $ownNotes = $builder->orderBy('n.is_pinned', 'DESC')
                ->orderBy('n.updated_at', 'DESC')
                ->get()->getResultArray();

            // Notes yang di-share ke user ini
            $sharedBuilder = $db->table('ci_notes n')
                ->select('n.note_id, n.title, n.text, n.color, n.is_pinned, n.created_at, n.updated_at,
                          u.first_name as author_name, 1 as is_shared, su.first_name as shared_by_name')
                ->join('ci_note_share ns', 'ns.note_id = n.note_id')
                ->join('ci_erp_users u', 'u.user_id = n.created_by', 'left')
                ->join('ci_erp_users su', 'su.user_id = ns.shared_by', 'left')
                ->where('ns.user_id', $user_id);

            if ($search) {
                $sharedBuilder->groupStart()
                    ->like('n.title', $search)
                    ->orLike('n.text', $search)
                    ->groupEnd();
            }

            $sharedNotes = $sharedBuilder->orderBy('n.is_pinned', 'DESC')
                ->orderBy('n.updated_at', 'DESC')
                ->get()->getResultArray();

            // Gabung dan hindari duplikat
            $allNotes = array_merge($ownNotes, $sharedNotes);

            // Format: cast types
            foreach ($allNotes as &$note) {
                $note['note_id']   = (int) $note['note_id'];
                $note['is_pinned'] = (bool) $note['is_pinned'];
                $note['is_shared'] = (bool) $note['is_shared'];
            }

            $pinnedNotes = array_values(array_filter($allNotes, fn($n) => $n['is_pinned']));
            $otherNotes  = array_values(array_filter($allNotes, fn($n) => !$n['is_pinned']));

            return $this->respond([
                'status' => true,
                'data'   => [
                    'pinned' => $pinnedNotes,
                    'others' => $otherNotes,
                    'total'  => count($allNotes),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ── POST /mobileapi/save_note ─────────────────────────────────────────────
    public function save_note()
    {
        $user_id  = $this->request->getPost('user_id');
        $note_id  = $this->request->getPost('note_id');  // null = create new
        $title    = $this->request->getPost('title') ?? '';
        $text     = $this->request->getPost('text') ?? '';
        $color    = $this->request->getPost('color') ?? '#ffffff';

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_notes_add') && !$this->check_mobile_resource($user_id, 'mobile_notes_enable') && !$this->check_mobile_resource($user_id, 'notes')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menambah atau mengubah catatan'], 403);
        }
        if (empty($text)) {
            return $this->respond(['status' => false, 'message' => 'Isi catatan tidak boleh kosong'], 400);
        }

        // Validasi format warna hex
        if (!preg_match('/^#[0-9a-fA-F]{3,6}$/', $color)) {
            $color = '#ffffff';
        }

        try {
            $db = \Config\Database::connect();

            if ($note_id) {
                // Update — pastikan note milik user ini
                $existing = $db->table('ci_notes')->where('note_id', $note_id)->get()->getRowArray();
                if (!$existing) {
                    return $this->respond(['status' => false, 'message' => 'Catatan tidak ditemukan'], 404);
                }
                if ($existing['created_by'] != $user_id) {
                    return $this->respond(['status' => false, 'message' => 'Tidak berhak mengubah catatan ini'], 403);
                }

                $db->table('ci_notes')->where('note_id', $note_id)->update([
                    'title'      => $title,
                    'text'       => $text,
                    'color'      => $color,
                    'updated_by' => (int) $user_id,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                return $this->respond(['status' => true, 'message' => 'Catatan berhasil diperbarui', 'note_id' => (int) $note_id]);
            } else {
                // Insert baru
                $db->table('ci_notes')->insert([
                    'title'      => $title,
                    'text'       => $text,
                    'color'      => $color,
                    'is_pinned'  => 0,
                    'created_by' => (int) $user_id,
                    'updated_by' => (int) $user_id,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                $newId = $db->insertID();
                return $this->respond(['status' => true, 'message' => 'Catatan berhasil disimpan', 'note_id' => (int) $newId]);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ── POST /mobileapi/delete_note ───────────────────────────────────────────
    public function delete_note()
    {
        $user_id = $this->request->getPost('user_id');
        $note_id = $this->request->getPost('note_id');

        if (!$user_id || !$note_id) {
            return $this->respond(['status' => false, 'message' => 'user_id dan note_id wajib diisi'], 400);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_notes_delete') && !$this->check_mobile_resource($user_id, 'mobile_notes_enable') && !$this->check_mobile_resource($user_id, 'notes')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus catatan'], 403);
        }

        try {
            $db = \Config\Database::connect();
            $note = $db->table('ci_notes')->where('note_id', $note_id)->get()->getRowArray();

            if (!$note) {
                return $this->respond(['status' => false, 'message' => 'Catatan tidak ditemukan'], 404);
            }

            if ($note['created_by'] == $user_id) {
                // Owner: hapus note + semua share-nya
                $db->table('ci_note_share')->where('note_id', $note_id)->delete();
                $db->table('ci_notes')->where('note_id', $note_id)->delete();
                return $this->respond(['status' => true, 'message' => 'Catatan berhasil dihapus']);
            } else {
                // Bukan owner: hapus share diri sendiri (unshare)
                $share = $db->table('ci_note_share')
                    ->where('note_id', $note_id)
                    ->where('user_id', $user_id)
                    ->get()->getRowArray();

                if (!$share) {
                    return $this->respond(['status' => false, 'message' => 'Catatan tidak ditemukan di daftar Anda'], 404);
                }

                $db->table('ci_note_share')
                    ->where('note_id', $note_id)
                    ->where('user_id', $user_id)
                    ->delete();

                return $this->respond(['status' => true, 'message' => 'Catatan dihapus dari daftar Anda']);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ── POST /mobileapi/toggle_note_pin ──────────────────────────────────────
    public function toggle_note_pin()
    {
        $user_id = $this->request->getPost('user_id');
        $note_id = $this->request->getPost('note_id');

        if (!$user_id || !$note_id) {
            return $this->respond(['status' => false, 'message' => 'user_id dan note_id wajib diisi'], 400);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_notes_view') && !$this->check_mobile_resource($user_id, 'mobile_notes_enable') && !$this->check_mobile_resource($user_id, 'notes')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses'], 403);
        }

        try {
            $db   = \Config\Database::connect();
            $note = $db->table('ci_notes')->where('note_id', $note_id)->get()->getRowArray();

            if (!$note) {
                return $this->respond(['status' => false, 'message' => 'Catatan tidak ditemukan'], 404);
            }
            if ($note['created_by'] != $user_id) {
                return $this->respond(['status' => false, 'message' => 'Hanya pemilik catatan yang bisa pin/unpin'], 403);
            }

            $newPin = $note['is_pinned'] ? 0 : 1;
            $db->table('ci_notes')->where('note_id', $note_id)->update(['is_pinned' => $newPin]);

            return $this->respond([
                'status'    => true,
                'is_pinned' => (bool) $newPin,
                'message'   => $newPin ? 'Catatan disematkan' : 'Catatan tidak disematkan',
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
