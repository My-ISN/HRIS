<?php

namespace App\Models;

use CodeIgniter\Model;

class AIKnowledgeModel extends Model
{
    protected $table      = 'ai_knowledge';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'kategori', 'judul', 'isi', 'aktif', 'created_by',
    ];

    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    protected $validationRules = [
        'kategori' => 'required|max_length[50]',
        'judul'    => 'required|max_length[200]',
        'isi'      => 'required',
    ];

    // -- Ambil semua knowledge aktif diformat untuk AI prompt --------------
    public function getForPrompt(int $company_id = 0): string
    {
        $query = $this->where('aktif', 1);
        if ($company_id) {
            $query->where('company_id', $company_id);
        }
        $rows = $query
                     ->orderBy('kategori')
                     ->orderBy('judul')
                     ->findAll();

        if (empty($rows)) {
            return '(belum ada knowledge — tambahkan di tab "Ngajarin AI")';
        }

        $text = '';
        foreach ($rows as $r) {
            $text .= "[{$r['kategori']}] {$r['judul']}:\n{$r['isi']}\n\n";
        }
        return trim($text);
    }

    // -- Daftar kategori unik ----------------------------------------------
    public function getKategoriList(): array
    {
        return $this->select('kategori')
                    ->distinct()
                    ->where('aktif', 1)
                    ->orderBy('kategori')
                    ->findAll();
    }

    // -- Upsert (insert or update berdasarkan kategori+judul) -------------
    public function upsert(string $kategori, string $judul, string $isi, int $userId = 0): bool
    {
        $existing = $this->where('kategori', $kategori)
                         ->where('judul', $judul)
                         ->first();

        if ($existing) {
            return $this->update($existing['id'], [
                'isi'    => $isi,
                'aktif'  => 1,
            ]);
        }

        return (bool) $this->insert([
            'kategori'   => $kategori,
            'judul'      => $judul,
            'isi'        => $isi,
            'aktif'      => 1,
            'created_by' => $userId,
        ]);
    }

    // -- Statistik ---------------------------------------------------------
    public function getStats(int $company_id = 0): array
    {
        $db = \Config\Database::connect();
        $where = $company_id ? "WHERE aktif=1 AND company_id=$company_id" : "WHERE aktif=1";
        return [
            'total'    => $company_id ? $this->where('company_id', $company_id)->countAllResults() : $this->countAll(),
            'aktif'    => $this->where('aktif', 1)->where('company_id', $company_id)->countAllResults(),
            'kategori' => $db->query("SELECT COUNT(DISTINCT kategori) c FROM ai_knowledge $where")->getRow()->c,
        ];
    }
}