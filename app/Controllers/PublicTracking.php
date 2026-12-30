<?php

namespace App\Controllers;

/**
 * Public courier tracking page for renters (no login required, token-scoped).
 */
class PublicTracking extends BaseController
{
    public function index($token = '')
    {
        $token = preg_replace('/[^a-f0-9]/i', '', (string)$token);
        if (empty($token)) {
            return view('public/kurir_tracking', ['trip' => null]);
        }

        $trip = $this->findTripByToken($token);
        return view('public/kurir_tracking', ['trip' => $trip, 'token' => $token]);
    }

    public function status($token = '')
    {
        $token = preg_replace('/[^a-f0-9]/i', '', (string)$token);
        if (empty($token)) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Token tidak valid']);
        }

        $trip = $this->findTripByToken($token);
        if (!$trip) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Data tracking tidak ditemukan']);
        }

        $isActive = ($trip['status'] === 'active');

        return $this->response->setJSON([
            'status'         => true,
            'trip_status'    => $trip['status'],
            'tipe_aktivitas' => $trip['tipe_aktivitas'],
            'kurir_name'     => $trip['kurir_first_name'],
            'invoice_number' => $trip['invoice_number'],
            'client_name'    => $trip['client_name'],
            'started_at'     => $trip['started_at'],
            'ended_at'       => $trip['ended_at'],
            // Hide live coordinates once trip is completed/cancelled for courier privacy
            'last_lat'       => $isActive && $trip['last_lat'] !== null ? (float)$trip['last_lat'] : null,
            'last_lng'       => $isActive && $trip['last_lng'] !== null ? (float)$trip['last_lng'] : null,
            'last_ping_at'   => $isActive ? $trip['last_ping_at'] : null,
        ]);
    }

    private function findTripByToken(string $token): ?array
    {
        $db = \Config\Database::connect();
        $row = $db->table('ci_kurir_trip_sessions ts')
            ->select("ts.*, u.first_name AS kurir_first_name, r.invoice_number, r.nama_pribadi, r.nama_perusahaan")
            ->join('ci_erp_users u', 'u.user_id = ts.kurir_id', 'left')
            ->join('ci_rentals r', 'r.rental_id = ts.rental_id', 'left')
            ->where('ts.public_token', $token)
            ->get()->getRowArray();

        if (!$row) {
            return null;
        }

        $row['kurir_first_name'] = trim($row['kurir_first_name'] ?? '') ?: 'Kurir ISKOM';
        $row['invoice_number']   = $row['invoice_number'] ?: ($row['rental_id'] > 0 ? '#' . $row['rental_id'] : 'Pengantaran');
        $row['client_name']      = trim($row['nama_pribadi'] ?: ($row['nama_perusahaan'] ?: 'Penyewa'));
        return $row;
    }
}
