<?php

namespace App\Libraries;

use Config\Database;

/**
 * Satu sumber untuk fitur "Chat WA" pada modul CRM Leads.
 *
 * Menyusun pesan dari template chat (urutan prioritas sama seperti versi web) dan
 * menandai staf yang menekan tombol Chat WA. Dipakai bersama oleh:
 *   - App\Controllers\Erp\CrmLeads::send_wa()      (versi web)
 *   - App\Controllers\Mobile\CrmController::crm_lead_wa() (aplikasi Android)
 * supaya isi pesan dan penandaan staf tidak pernah berbeda antara web dan HP.
 */
class CrmWaChat
{
    /** Dipakai bila tidak ada template sama sekali di database. */
    public const FALLBACK_TEMPLATE = "Halo Kak {nama_client} dari {nama_perusahaan},\n\nPerkenalkan saya dari Tim Istana Komputer. Kami ingin menanyakan perihal kebutuhan IT, rental laptop, atau program pengadaan yang bisa kami bantu kerja samakan. Terima kasih.";

    public const NOTES_FOLLOWUP = 'Mengirim pesan WhatsApp (Klik Tombol WhatsApp)';

    /**
     * Pastikan tabel template & kolom penanda staf ada. Aman dipanggil berulang kali.
     */
    public static function ensureSchema($db = null): void
    {
        $db = $db ?: Database::connect();

        $db->query("CREATE TABLE IF NOT EXISTS `ci_crm_chat_templates` (
          `template_id` int(11) NOT NULL AUTO_INCREMENT,
          `company_id` int(11) NOT NULL DEFAULT 0,
          `staff_user_id` int(11) DEFAULT NULL,
          `template_name` varchar(255) NOT NULL,
          `template_content` text NOT NULL,
          `is_default` tinyint(1) NOT NULL DEFAULT 0,
          `created_at` datetime DEFAULT NULL,
          `updated_at` datetime DEFAULT NULL,
          PRIMARY KEY (`template_id`),
          KEY `company_id` (`company_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        if (!in_array('staff_user_id', $db->getFieldNames('ci_crm_chat_templates'))) {
            $db->query("ALTER TABLE `ci_crm_chat_templates` ADD COLUMN `staff_user_id` int(11) DEFAULT NULL AFTER `company_id`");
        }

        $leadFields = $db->getFieldNames('ci_crm_leads');
        if (!in_array('wa_clicked_by', $leadFields)) {
            $db->query("ALTER TABLE `ci_crm_leads` ADD COLUMN `wa_clicked_by` int(11) DEFAULT NULL AFTER `whatsapp_status`");
        }
        if (!in_array('wa_clicked_at', $leadFields)) {
            $db->query("ALTER TABLE `ci_crm_leads` ADD COLUMN `wa_clicked_at` datetime DEFAULT NULL AFTER `wa_clicked_by`");
        }
    }

    /**
     * Isi template sesuai urutan prioritas web:
     * template default milik staf ini -> template apa pun milik staf ini ->
     * template default perusahaan -> template apa pun perusahaan -> template bawaan kode.
     *
     * @return array{template_id: ?int, template_name: ?string, content: string}
     */
    public static function pickTemplate($db, int $companyId, ?int $staffUserId): array
    {
        $tmpl = null;

        if ($staffUserId) {
            $tmpl = $db->table('ci_crm_chat_templates')
                ->where('company_id', $companyId)
                ->where('staff_user_id', $staffUserId)
                ->where('is_default', 1)
                ->get()->getRowArray();

            if (!$tmpl) {
                $tmpl = $db->table('ci_crm_chat_templates')
                    ->where('company_id', $companyId)
                    ->where('staff_user_id', $staffUserId)
                    ->orderBy('template_id', 'DESC')
                    ->get()->getRowArray();
            }
        }

        if (!$tmpl) {
            $tmpl = $db->table('ci_crm_chat_templates')
                ->where('company_id', $companyId)
                ->where('staff_user_id', null)
                ->where('is_default', 1)
                ->get()->getRowArray();
        }

        if (!$tmpl) {
            $tmpl = $db->table('ci_crm_chat_templates')
                ->where('company_id', $companyId)
                ->where('staff_user_id', null)
                ->get()->getRowArray();
        }

        if ($tmpl && !empty($tmpl['template_content'])) {
            return [
                'template_id'   => isset($tmpl['template_id']) ? (int) $tmpl['template_id'] : null,
                'template_name' => $tmpl['template_name'] ?? null,
                'content'       => (string) $tmpl['template_content'],
            ];
        }

        return ['template_id' => null, 'template_name' => null, 'content' => self::FALLBACK_TEMPLATE];
    }

    /**
     * Susun pesan siap kirim untuk satu lead.
     *
     * @return array{message: string, source: string, template_id: ?int, template_name: ?string}
     */
    public static function composeMessage($db, int $companyId, ?int $staffUserId, array $lead, bool $useDraft = false): array
    {
        if ($useDraft && !empty($lead['ai_draft_message'])) {
            return [
                'message'       => (string) $lead['ai_draft_message'],
                'source'        => 'draft_ai',
                'template_id'   => null,
                'template_name' => null,
            ];
        }

        self::ensureSchema($db);
        $tmpl = self::pickTemplate($db, $companyId, $staffUserId);

        $compName = !empty($lead['company_name']) ? $lead['company_name'] : (($lead['client_name'] ?? '') . ' Company');

        $message = str_replace(
            ['{nama_client}', '{nama_perusahaan}', '{kategori}', '{kota}', '{alamat}', '{email}'],
            [
                $lead['client_name'] ?? '',
                $compName,
                $lead['category_name'] ?? '',
                $lead['city'] ?? '',
                $lead['address'] ?? '',
                $lead['email'] ?? '',
            ],
            $tmpl['content']
        );

        return [
            'message'       => $message,
            'source'        => $tmpl['template_id'] ? 'template' : 'template_bawaan',
            'template_id'   => $tmpl['template_id'],
            'template_name' => $tmpl['template_name'],
        ];
    }

    /** Normalisasi nomor WA: buang non-angka, awalan 0 -> 62. */
    public static function normalisePhone(?string $raw): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $raw);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }

        return $phone;
    }

    /**
     * Catat bahwa staf $userId menekan Chat WA untuk lead ini:
     * satu baris riwayat follow-up + status lead jadi "Sudah WhatsApp".
     */
    public static function recordClick($db, array $lead, int $userId): void
    {
        self::ensureSchema($db);

        $now = date('Y-m-d H:i:s');

        $db->table('ci_crm_leads_followup')->insert([
            'lead_id'        => $lead['lead_id'],
            'company_id'     => $lead['company_id'] ?? 0,
            'notes'          => self::NOTES_FOLLOWUP,
            'status_updated' => 'Sudah WhatsApp',
            'next_followup'  => $lead['next_followup'] ?? null,
            'created_at'     => $now,
            'created_by'     => $userId,
        ]);

        $db->table('ci_crm_leads')->where('lead_id', $lead['lead_id'])->update([
            'status'          => 'Sudah WhatsApp',
            'last_followup'   => $now,
            'whatsapp_status' => 'Sent',
            'wa_clicked_by'   => $userId,
            'wa_clicked_at'   => $now,
        ]);
    }

    /** Nama tampil staf dari baris ci_erp_users. */
    public static function staffName(?array $user, $userId = null): string
    {
        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($name !== '') {
            return $name;
        }
        if (!empty($user['username'])) {
            return (string) $user['username'];
        }

        return $userId ? ('Staf #' . $userId) : 'Staf';
    }
}
