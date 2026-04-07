<?php

if (!function_exists('log_user_action')) {
    /**
     * Catat aktivitas user ke dalam database
     *
     * @param string $action      Aksi singkat (Contoh: 'Add Employee', 'Delete Task')
     * @param string $table_name  Tabel yang terpengaruh (Contoh: 'ci_erp_users')
     * @param int    $record_id   ID dari data yang terpengaruh
     * @param string $description Penjelasan detail (Contoh: 'Super Admin mengubah password staff')
     */
    function log_user_action($action, $table_name = null, $record_id = null, $description = null)
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        // Get the User ID from the session
        $user_id = isset($usession['sup_user_id']) ? $usession['sup_user_id'] : 0;

        if ($user_id == 0) {
            return false;
        }

        $UserlogsModel = new \App\Models\UserlogsModel();

        // --- SET EXACT TIMEZONE TO ASIA/JAKARTA (WIB) ---
        $now = new \DateTime('now', new \DateTimeZone('Asia/Jakarta'));

        $data = [
            'user_id'     => $user_id,
            'action'      => $action,
            'table_name'  => $table_name,
            'record_id'   => $record_id,
            'description' => $description,
            'created_at'  => $now->format('Y-m-d H:i:s') // Applies the Jakarta time
        ];

        return $UserlogsModel->insert($data);
    }
}