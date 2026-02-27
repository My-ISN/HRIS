<?php

namespace App\Controllers\Erp;

use App\Models\NotesModel;
use App\Models\UsersModel;
use App\Models\NoteShareModel;
use App\Models\UsersDetailsModel;
use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class Notes extends BaseController
{
    public function index()
    {
        $userId = session('sup_username')['sup_user_id'] ?? null;

        $notesModel = new NotesModel();
        $userModel = new UsersModel();
        $userDetailsModel = new UsersDetailsModel();

        $user_detail = $userDetailsModel->where('user_id', $userId)->first();

        $department_id = $user_detail['department_id'] ?? 0;

        // Notes punya user sendiri
        $ownNotes = $notesModel->where('created_by', $userId)->findAll();
        foreach ($ownNotes as &$note) {
            $note['shared'] = false;
            $note['shared_by'] = null; // karena owner sendiri, ga ada shared by
        }

        // Notes yang di-share ke user ini
        $sharedNotes = $notesModel
            ->select('ci_notes.*, ci_note_share.shared_by, ci_erp_users.first_name as shared_by_name')
            ->join('ci_note_share', 'ci_note_share.note_id = ci_notes.note_id')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_note_share.shared_by')
            ->where('ci_note_share.user_id', $userId)
            ->findAll();

        foreach ($sharedNotes as &$note) {
            $note['shared'] = true;
            // kasih properti nama yg share
            $note['shared_by'] = $note['shared_by_name'] ?? 'Unknown';
        }

        // Gabung dan hilangkan duplikat
        $notes = array_merge($ownNotes, $sharedNotes);
        $notes = array_unique($notes, SORT_REGULAR);

        // Get ALL users (active ones)
        $users = $userModel
            ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id')
            ->where('ci_erp_users.is_active', 1) // Optional: Only active users
            ->orderBy('ci_erp_users.first_name', 'ASC') // Optional: Sort alphabetically
            ->findAll();

        $data = [
            'notes' => $notes,
            'users' => $users,
            'title' => 'Manajemen Catatan',
            'breadcrumbs' => 'Manajemen Catatan',
            'path_url' => 'notes',
            'subview' => view('erp/note/notes_index', [
                'notes' => $notes,
                'users' => $users
            ])
        ];

        return view('erp/layout/layout_main', $data);
    }

    public function store()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->response->setStatusCode(405)->setBody('Method Not Allowed');
        }

        if ($this->request->isAJAX()) {
            $title = $this->request->getPost('title');
            $text = $this->request->getPost('text');

            if (empty($text)) {
                return $this->response->setBody('Text is required');
            }

            $userId = session('sup_username')['sup_user_id'] ?? null;

            if (!$userId) {
                return $this->response->setBody('User tidak login');
            }

            $noteModel = new \App\Models\NotesModel();
            $insert = $noteModel->insert([
                'title' => $title,
                'text' => $text,
                'created_by' => $userId,
                'updated_by' => '0'
            ]);

            log_message('debug', 'Insert result: ' . var_export($insert, true));

            if ($insert) {
                return $this->response->setBody('1');
            } else {
                return $this->response->setBody('Gagal insert ke database');
            }
        }

        return $this->response->setStatusCode(405)->setBody('Method Not Allowed');
    }

    public function update($id)
    {

        log_message('debug', "Masuk controller update dengan ID: {$id}");

        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $title = $this->request->getPost('title');
        $text = $this->request->getPost('text');

        if (!$text) {
            return $this->response->setBody('Text kosong, bro');
        }

        $model = new NotesModel();

        // Cek apakah note ada
        $note = $model->find($id);
        if (!$note) {
            return $this->response->setBody('Data tidak ditemukan');
        }

        $userId = session('sup_username')['sup_user_id'] ?? null;

        if (!$userId) {
            return $this->response->setBody('User tidak login');
            return $this->response->setBody('Data tidak ditemukan');
        }

        $userId = session('sup_username')['sup_user_id'] ?? null;

        if (!$userId) {
            return $this->response->setBody('User tidak login');
        }

        // Update catatan
        $updated = $model->update($id, [
            'title'      => $title,
            'text'       => $text,
            'updated_by' => $userId
        ]);
        // Update catatan
        $updated = $model->update($id, [
            'title'      => $title,
            'text'       => $text,
            'updated_by' => $userId
        ]);

        if ($updated) {
            return $this->response->setBody('1');
        }

        return $this->response->setBody('Gagal update');
    }

    public function delete($noteId)
    {
        $userId = session('sup_username')['sup_user_id'] ?? null;

        $notesModel = new NotesModel();
        $shareModel = new NoteShareModel(); // model buat tabel share

        $note = $notesModel->find($noteId);
        if (!$note) {
            return $this->response->setStatusCode(404)->setBody('Note not found');
        }

        if ($note['created_by'] == $userId) {
            // Owner: hapus note beneran
            $deleted = $notesModel->delete($noteId);
            if ($deleted) {
                return $this->response->setBody('1'); // sukses
            } else {
                return $this->response->setBody('0');
            }
        } else {
            // Bukan owner: hapus share diri sendiri (unshare)
            $deleted = $shareModel->where('note_id', $noteId)
                ->where('user_id', $userId)
                ->delete();
            if ($deleted) {
                return $this->response->setBody('2'); // sukses unshare
            } else {
                return $this->response->setBody('0');
            }
        }
    }


    public function collaborators($noteId)
    {
        $shareModel = new NoteShareModel();
        $userIds = $shareModel->where('note_id', $noteId)->findColumn('user_id');
        return $this->response->setJSON($userIds);
    }

    public function share()
    {
        $noteId = $this->request->getPost('note_id');
        $userIds = $this->request->getPost('user_ids');

        $shareModel = new NoteShareModel();

        foreach ($userIds as $userId) {
            $alreadyShared = $shareModel->where('note_id', $noteId)
                ->where('user_id', $userId)
                ->first();

            if (!$alreadyShared) {
                $shareModel->insert([
                    'note_id' => $noteId,
                    'user_id' => $userId,
                    'shared_by' => session('sup_username')['sup_user_id']
                ]);
            }
        }

        return $this->response->setBody('1');
    }

    public function unshare()
    {
        $noteId = $this->request->getPost('note_id');
        $userId = $this->request->getPost('user_id');

        if (!$noteId || !$userId) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Data tidak lengkap'
            ])->setStatusCode(400);
        }

        $shareModel = new NoteShareModel();

        $deleted = $shareModel
            ->where('note_id', $noteId)
            ->where('user_id', $userId)
            ->delete();

        if ($deleted) {
            return $this->response->setJSON(['status' => 'success']);
        }

        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Gagal menghapus kolaborator'
        ])->setStatusCode(500);
    }
}
