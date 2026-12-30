<?php

namespace App\Libraries;

/**
 * Shared business logic for courier live GPS tracking, trip sessions, and route history.
 */
class KurirTrackingService
{
    private $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Haversine distance in meters between two lat/lng points.
     */
    public static function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Start (or reuse active) trip session for a courier & optional rental_id.
     */
    public function startTrip(
        int $kurirId,
        int $rentalId = 0,
        string $tipeAktivitas = 'pengantaran',
        ?float $lat = null,
        ?float $lng = null,
        ?float $accuracy = null,
        ?string $notes = null
    ): array {
        $tipe = in_array($tipeAktivitas, ['pengantaran', 'penjemputan'], true) ? $tipeAktivitas : 'pengantaran';

        // Reuse active trip if same courier and same rental (> 0)
        if ($rentalId > 0) {
            $existing = $this->db->table('ci_kurir_trip_sessions')
                ->where('kurir_id', $kurirId)
                ->where('rental_id', $rentalId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            if ($existing) {
                if ($lat !== null && $lng !== null) {
                    $this->recordPing((int)$existing['id'], $kurirId, $lat, $lng, $accuracy);
                }
                return $existing;
            }
        }

        // Complete any older active trips by this courier so only 1 trip is active at a time
        $this->db->table('ci_kurir_trip_sessions')
            ->where('kurir_id', $kurirId)
            ->where('status', 'active')
            ->update([
                'status'   => 'completed',
                'ended_at' => date('Y-m-d H:i:s'),
            ]);

        $destAddress = null;
        if ($rentalId > 0) {
            $rental = $this->db->table('ci_rentals')
                ->select('domisili, desa_current, kecamatan_current, kabupaten_current, provinsi_current')
                ->where('rental_id', $rentalId)
                ->get()->getRowArray();
            if ($rental) {
                $parts = array_filter([
                    $rental['domisili'] ?? '',
                    $rental['desa_current'] ?? '',
                    $rental['kecamatan_current'] ?? '',
                    $rental['kabupaten_current'] ?? '',
                    $rental['provinsi_current'] ?? '',
                ]);
                $destAddress = !empty($parts) ? implode(', ', $parts) : null;
            }
        }

        $now = date('Y-m-d H:i:s');
        $token = bin2hex(random_bytes(16));

        $insertData = [
            'rental_id'      => $rentalId,
            'kurir_id'       => $kurirId,
            'tipe_aktivitas' => $tipe,
            'public_token'   => $token,
            'status'         => 'active',
            'started_at'     => $now,
            'last_lat'       => $lat,
            'last_lng'       => $lng,
            'last_accuracy'  => $accuracy,
            'last_ping_at'   => ($lat !== null && $lng !== null) ? $now : null,
            'dest_address'   => $destAddress,
            'notes'          => $notes,
        ];

        $this->db->table('ci_kurir_trip_sessions')->insert($insertData);
        $tripId = (int)$this->db->insertID();

        if ($lat !== null && $lng !== null) {
            $this->db->table('ci_kurir_location_logs')->insert([
                'trip_id'     => $tripId,
                'kurir_id'    => $kurirId,
                'lat'         => $lat,
                'lng'         => $lng,
                'accuracy'    => $accuracy,
                'recorded_at' => $now,
            ]);
        }

        return $this->db->table('ci_kurir_trip_sessions')->where('id', $tripId)->get()->getRowArray();
    }

    /**
     * Record a GPS ping for an active trip (or auto-create a general trip if none active).
     */
    public function recordPing(
        int $tripId,
        int $kurirId,
        float $lat,
        float $lng,
        ?float $accuracy = null,
        ?float $speed = null,
        ?int $batteryLevel = null
    ): array {
        $trip = null;
        if ($tripId > 0) {
            $trip = $this->db->table('ci_kurir_trip_sessions')
                ->where('id', $tripId)
                ->where('kurir_id', $kurirId)
                ->get()->getRowArray();
        }
        if (!$trip || $trip['status'] !== 'active') {
            $trip = $this->db->table('ci_kurir_trip_sessions')
                ->where('kurir_id', $kurirId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
        }
        if (!$trip) {
            $trip = $this->startTrip($kurirId, 0, 'pengantaran', $lat, $lng, $accuracy, 'Auto tracking');
            return $trip;
        }

        $now = date('Y-m-d H:i:s');
        $activeTripId = (int)$trip['id'];

        // Deduplicate stationary pings within 8s and < 10m to keep route logs clean
        $shouldInsertLog = true;
        if ($trip['last_lat'] !== null && $trip['last_lng'] !== null && !empty($trip['last_ping_at'])) {
            $elapsed = time() - strtotime($trip['last_ping_at']);
            $dist = self::distanceMeters((float)$trip['last_lat'], (float)$trip['last_lng'], $lat, $lng);
            if ($elapsed < 8 && $dist < 10.0) {
                $shouldInsertLog = false;
            }
        }

        $this->db->table('ci_kurir_trip_sessions')->where('id', $activeTripId)->update([
            'last_lat'      => $lat,
            'last_lng'      => $lng,
            'last_accuracy' => $accuracy,
            'last_ping_at'  => $now,
        ]);

        if ($shouldInsertLog) {
            $this->db->table('ci_kurir_location_logs')->insert([
                'trip_id'       => $activeTripId,
                'kurir_id'      => $kurirId,
                'lat'           => $lat,
                'lng'           => $lng,
                'accuracy'      => $accuracy,
                'speed'         => $speed,
                'battery_level' => $batteryLevel,
                'recorded_at'   => $now,
            ]);
        }

        $trip['last_lat'] = $lat;
        $trip['last_lng'] = $lng;
        $trip['last_ping_at'] = $now;
        return $trip;
    }

    /**
     * End active trip(s) for a courier.
     */
    public function endTrip(int $kurirId, int $tripId = 0, ?float $lat = null, ?float $lng = null): bool
    {
        $now = date('Y-m-d H:i:s');
        $qb = $this->db->table('ci_kurir_trip_sessions')
            ->where('kurir_id', $kurirId)
            ->where('status', 'active');
        if ($tripId > 0) {
            $qb->where('id', $tripId);
        }
        $activeTrips = $qb->get()->getResultArray();
        if (empty($activeTrips)) {
            return false;
        }

        foreach ($activeTrips as $t) {
            if ($lat !== null && $lng !== null) {
                $this->db->table('ci_kurir_location_logs')->insert([
                    'trip_id'     => (int)$t['id'],
                    'kurir_id'    => $kurirId,
                    'lat'         => $lat,
                    'lng'         => $lng,
                    'recorded_at' => $now,
                ]);
            }
            $update = [
                'status'   => 'completed',
                'ended_at' => $now,
            ];
            if ($lat !== null && $lng !== null) {
                $update['last_lat'] = $lat;
                $update['last_lng'] = $lng;
                $update['last_ping_at'] = $now;
            }
            $this->db->table('ci_kurir_trip_sessions')->where('id', (int)$t['id'])->update($update);
        }
        return true;
    }

    /**
     * List pending/active rentals suitable for courier dispatch.
     */
    public function getDispatchableRentals(int $kurirId = 0): array
    {
        $today = date('Y-m-d');
        $qb = $this->db->table('ci_rentals r')
            ->select('r.rental_id, r.invoice_number, r.nama_pribadi, r.nama_perusahaan, r.status, r.tanggal_kirim, r.tanggal_jemput, r.kurir_id, r.kurir_jemput_id, r.domisili, r.kecamatan_current, r.kabupaten_current')
            ->whereNotIn('r.status', ['completed', 'cancelled'])
            ->groupStart()
                ->where('r.tanggal_kirim >=', date('Y-m-d', strtotime('-3 days')))
                ->orWhere('r.tanggal_jemput >=', date('Y-m-d', strtotime('-3 days')))
                ->orWhere('r.status', 'pengembalian')
            ->groupEnd();

        if ($kurirId > 0) {
            $qb->groupStart()
                ->where('r.kurir_id', $kurirId)
                ->orWhere('r.kurir_jemput_id', $kurirId)
                ->orWhere('r.kurir_id IS NULL')
                ->orWhere('r.kurir_id', 0)
            ->groupEnd();
        }

        return $qb->orderBy('r.rental_id', 'DESC')->limit(50)->get()->getResultArray();
    }
}
