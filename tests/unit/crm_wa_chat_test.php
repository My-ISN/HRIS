<?php
/**
 * UJI LOGIKA — CrmWaChat (Chat WA CRM: template pesan + penandaan staf).
 *
 * Dijalankan tanpa PHPUnit (vendor/ tidak ada di mesin ini):
 *     php tests/unit/crm_wa_chat_test.php
 * Keluar 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Yang diuji:
 *   1. normalisePhone()          : 0 -> 62, buang non-angka
 *   2. composeMessage()          : urutan prioritas template (staf -> perusahaan -> bawaan)
 *   3. composeMessage()          : penggantian {nama_client}/{nama_perusahaan}/{kota}/...
 *   4. composeMessage()          : draf AI hanya dipakai kalau diminta (use_draft)
 *   5. recordClick()             : menulis kolom nyata (notes/created_by) + penanda staf
 *   6. rute mobileapi 'crm_lead_wa' terdaftar dan TIDAK di balik filter login
 */

require_once __DIR__ . '/../../app/Libraries/CrmWaChat.php';

use App\Libraries\CrmWaChat;

$lulus = 0;
$gagal = [];

function cek(string $judul, $harapan, $dapat): void
{
    global $lulus, $gagal;
    if ($harapan === $dapat) {
        $lulus++;
        echo "  LULUS  {$judul}\n";
        return;
    }
    $gagal[] = $judul;
    echo "  GAGAL  {$judul}: harap=" . var_export($harapan, true) . " dapat=" . var_export($dapat, true) . "\n";
}

// ---------------------------------------------------------------------------
// Tiruan database (tanpa MySQL): cukup untuk memanggil method statis CrmWaChat.
// Setiap ->get() mengambil satu jawaban dari antrean $rows.
// ---------------------------------------------------------------------------
class DbTiruan
{
    public array $antrean;
    public array $wheres = [];
    public array $inserted = [];
    public array $updated = [];
    public array $queries = [];
    public bool $kolomKurang = false;

    public function __construct(array $antrean)
    {
        $this->antrean = $antrean;
    }

    public function query($sql)
    {
        $this->queries[] = $sql;
        return true;
    }

    public function getFieldNames($table)
    {
        // Meniru tabel yang SUDAH punya semua kolom -> ensureSchema tidak boleh ALTER apa pun.
        if ($this->kolomKurang) {
            return $table === 'ci_crm_chat_templates'
                ? ['template_id', 'company_id', 'template_name', 'template_content', 'is_default']
                : ['lead_id', 'company_id', 'status', 'whatsapp_status'];
        }

        return $table === 'ci_crm_chat_templates'
            ? ['template_id', 'company_id', 'staff_user_id', 'template_name', 'template_content', 'is_default']
            : ['lead_id', 'company_id', 'status', 'whatsapp_status', 'wa_clicked_by', 'wa_clicked_at'];
    }

    public function table($tabel)
    {
        return new BuilderTiruan($this, $tabel);
    }
}

class BuilderTiruan
{
    private DbTiruan $db;
    private string $tabel;
    private array $where = [];

    public function __construct(DbTiruan $db, string $tabel)
    {
        $this->db = $db;
        $this->tabel = $tabel;
    }

    public function select(...$a) { return $this; }
    public function orderBy(...$a) { return $this; }
    public function join(...$a) { return $this; }

    public function where($field, $value = null)
    {
        $this->where[] = [$field, $value];
        return $this;
    }

    public function get()
    {
        $this->db->wheres[] = ['tabel' => $this->tabel, 'where' => $this->where];
        return $this;
    }

    public function getRowArray()
    {
        return array_shift($this->db->antrean);
    }

    public function getResultArray()
    {
        return array_shift($this->db->antrean) ?: [];
    }

    public function insert($data)
    {
        $this->db->inserted[] = ['tabel' => $this->tabel, 'data' => $data];
        return true;
    }

    public function update($data)
    {
        $this->db->updated[] = ['tabel' => $this->tabel, 'data' => $data];
        return true;
    }
}

$lead = [
    'lead_id'       => 9001,
    'company_id'    => 2,
    'client_name'   => 'Budi',
    'company_name'  => 'PT Contoh',
    'contact_number' => '0812-3456-789',
    'city'          => 'Bogor',
    'address'       => 'Jl. Mawar 1',
    'email'         => 'budi@contoh.id',
    'ai_draft_message' => 'Draf AI khusus Budi',
    'next_followup' => null,
];

echo "== 1. normalisePhone() ==\n";
cek("'0812-3456-789' -> 628123456789", '628123456789', CrmWaChat::normalisePhone('0812-3456-789'));
cek("'+62812 3456 789' -> 628123456789", '628123456789', CrmWaChat::normalisePhone('+62812 3456 789'));
cek("'(0812) 3456' -> 62812 3456 tanpa spasi", '628123456', CrmWaChat::normalisePhone('(0812) 3456'));
cek("kosong -> ''", '', CrmWaChat::normalisePhone(null));

echo "\n== 2. Prioritas template ==\n";
// (a) template default milik staf ini menang
$db = new DbTiruan([['template_id' => 5, 'template_name' => 'Milik Staf', 'template_content' => 'Hai {nama_client}']]);
$hasil = CrmWaChat::composeMessage($db, 2, 132, $lead, false);
cek('template default staf dipakai', 5, $hasil['template_id']);
cek('sumber = template', 'template', $hasil['source']);
cek('pencarian pertama pakai staff_user_id = 132', ['staff_user_id', 132], $db->wheres[0]['where'][1]);
cek('  ...dan is_default = 1', ['is_default', 1], $db->wheres[0]['where'][2]);

// (b) tidak ada template staf -> jatuh ke template perusahaan
$db = new DbTiruan([
    null,
    null,
    ['template_id' => 9, 'template_name' => 'Perusahaan', 'template_content' => 'Halo {nama_client} di {kota}'],
]);
$hasil = CrmWaChat::composeMessage($db, 2, 132, $lead, false);
cek('template perusahaan dipakai', 9, $hasil['template_id']);
cek('query ke-3 mencari staff_user_id IS NULL', ['staff_user_id', null], $db->wheres[2]['where'][1]);

// (c) semua kosong -> template bawaan kode
$db = new DbTiruan([null, null, null, null]);
$hasil = CrmWaChat::composeMessage($db, 2, 132, $lead, false);
cek('template bawaan dipakai', null, $hasil['template_id']);
cek('sumber = template_bawaan', 'template_bawaan', $hasil['source']);
cek('isi pesan = bawaan CrmWaChat', true, strpos($hasil['message'], 'Halo Kak Budi dari PT Contoh,') === 0);

echo "\n== 3. Penggantian placeholder ==\n";
$db = new DbTiruan([['template_id' => 3, 'template_content' => '{nama_client}|{nama_perusahaan}|{kategori}|{kota}|{alamat}|{email}']]);
$hasil = CrmWaChat::composeMessage($db, 2, 132, $lead, false);
cek('semua placeholder terisi', 'Budi|PT Contoh||Bogor|Jl. Mawar 1|budi@contoh.id', $hasil['message']);

// perusahaan kosong -> "<nama client> Company"
$leadTanpaPT = array_merge($lead, ['company_name' => '']);
$db = new DbTiruan([['template_id' => 3, 'template_content' => '{nama_perusahaan}']]);
cek('tanpa nama perusahaan -> "Budi Company"', 'Budi Company', CrmWaChat::composeMessage($db, 2, 132, $leadTanpaPT, false)['message']);

echo "\n== 4. Draf AI hanya kalau diminta ==\n";
$db = new DbTiruan([]);
$hasil = CrmWaChat::composeMessage($db, 2, 132, $lead, true);
cek('use_draft=true -> draf AI', 'Draf AI khusus Budi', $hasil['message']);
cek('sumber = draft_ai', 'draft_ai', $hasil['source']);
cek('tidak menyentuh tabel template', 0, count($db->wheres));

$db = new DbTiruan([['template_id' => 5, 'template_content' => 'Hai {nama_client}']]);
$hasil = CrmWaChat::composeMessage($db, 2, 132, $lead, false);
cek('use_draft=false -> draf AI DIABAIKAN', 'Hai Budi', $hasil['message']);

echo "\n== 5. recordClick() ==\n";
$db = new DbTiruan([]);
CrmWaChat::recordClick($db, $lead, 132);
$fup = $db->inserted[0]['data'] ?? [];
cek('riwayat ditulis ke ci_crm_leads_followup', 'ci_crm_leads_followup', $db->inserted[0]['tabel'] ?? '');
cek('kolom notes (bukan followup_notes)', CrmWaChat::NOTES_FOLLOWUP, $fup['notes'] ?? null);
cek('created_by = staf yang klik', 132, $fup['created_by'] ?? null);
cek('status_updated = Sudah WhatsApp', 'Sudah WhatsApp', $fup['status_updated'] ?? null);
cek('lead_id = lead yang diklik', 9001, $fup['lead_id'] ?? null);
$upd = $db->updated[0]['data'] ?? [];
cek('lead ditandai wa_clicked_by', 132, $upd['wa_clicked_by'] ?? null);
cek('lead whatsapp_status = Sent', 'Sent', $upd['whatsapp_status'] ?? null);
cek('status lead = Sudah WhatsApp', 'Sudah WhatsApp', $upd['status'] ?? null);

echo "\n== 6. Nama staf ==\n";
cek('first+last', 'BAGAS CATUR WIBISONO', CrmWaChat::staffName(['first_name' => 'BAGAS CATUR', 'last_name' => 'WIBISONO'], 132));
cek('hanya first_name', 'SINTA', CrmWaChat::staffName(['first_name' => 'SINTA'], 235));
cek('tanpa nama -> pakai username', 'bagas', CrmWaChat::staffName(['username' => 'bagas'], 132));
cek('tanpa apa-apa -> Staf #132', 'Staf #132', CrmWaChat::staffName([], 132));

echo "\n== 7. Rute & controller mobileapi ==\n";
$routes = file_get_contents(__DIR__ . '/../../app/Config/Routes.php');
cek(
    "rute 'crm_lead_wa' terdaftar untuk GET+POST",
    true,
    (bool) preg_match("/match\(\['get', 'post'\]\s*,\s*'crm_lead_wa'\s*,\s*'MobileApi::crm_lead_wa'\)/", $routes)
);
$mobile = file_get_contents(__DIR__ . '/../../app/Controllers/Mobile/CrmController.php');
cek("method crm_lead_wa() ada di CrmController", true, (bool) preg_match('/public function crm_lead_wa\(\)/', $mobile));
$api = file_get_contents(__DIR__ . '/../../app/Controllers/MobileApi.php');
cek("peta MobileApi memuat crm_lead_wa", true, (bool) preg_match("/'crm_lead_wa'\s*=>/", $api));
cek(
    "riwayat follow-up mobile pakai created_by (kolom nyata)",
    true,
    strpos($mobile, "u.user_id = f.created_by") !== false && strpos($mobile, "f.staff_user_id") === false
);
cek(
    "web (Erp\\CrmLeads) memakai pustaka yang sama",
    true,
    strpos(file_get_contents(__DIR__ . '/../../app/Controllers/Erp/CrmLeads.php'), 'CrmWaChat::composeMessage') !== false
);

echo "\n== 8. ensureSchema() hanya menambah bila kolom belum ada ==\n";
$db = new DbTiruan([]);
CrmWaChat::ensureSchema($db);
$adaAlter = false;
foreach ($db->queries as $q) {
    if (stripos($q, 'ALTER TABLE') !== false) {
        $adaAlter = true;
    }
}
cek('kolom sudah ada -> tanpa ALTER TABLE', false, $adaAlter);

$dbKurang = new DbTiruan([]);
$dbKurang->kolomKurang = true;
CrmWaChat::ensureSchema($dbKurang);
$alter = array_values(array_filter($dbKurang->queries, fn($q) => stripos($q, 'ALTER TABLE') !== false));
cek('kolom belum ada -> 3 ALTER TABLE dijalankan', 3, count($alter));

echo "\n----------------------------------------\n";
echo "LULUS: {$lulus}   GAGAL: " . count($gagal) . "\n";
if ($gagal) {
    echo "Daftar gagal:\n - " . implode("\n - ", $gagal) . "\n";
    exit(1);
}
exit(0);
