<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;

class RentalList extends BaseController
{
    private function get_rental_query_data()
    {
        $db = \Config\Database::connect();
        
        $sql = "SELECT 
            r.rental_id,
            r.invoice_number,
            COALESCE(NULLIF(r.nama_perusahaan, ''), NULLIF(r.nama_pribadi, ''), CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) AS nama_penyewa,
            r.nama_perusahaan,
            r.nama_pribadi,
            r.jenis_sewa,
            r.whatsapp,
            r.kabupaten,
            r.total_laptop,
            COALESCE(NULLIF(r.barcode, ''), lu.barcode, '-') AS barcode,
            r.invoice_date,
            r.invoice_due_date,
            r.status,
            r.status_pembayaran,
            DATEDIFF(r.invoice_due_date, CURDATE()) AS sisa_hari,
            CASE
                WHEN r.domisili IS NOT NULL AND r.domisili NOT LIKE '%.pdf' AND r.domisili NOT LIKE '%.jpg' AND r.domisili NOT LIKE '%.png' AND TRIM(r.domisili) != '' THEN TRIM(r.domisili)
                WHEN r.desa_current IS NOT NULL OR r.kecamatan_current IS NOT NULL OR r.kabupaten_current IS NOT NULL THEN TRIM(CONCAT_WS(', ', NULLIF(r.desa_current, ''), NULLIF(r.kecamatan_current, ''), NULLIF(r.kabupaten_current, '')))
                WHEN r.desa IS NOT NULL OR r.kecamatan IS NOT NULL OR r.kabupaten IS NOT NULL THEN TRIM(CONCAT_WS(', ', NULLIF(r.desa, ''), NULLIF(r.kecamatan, ''), NULLIF(r.kabupaten, '')))
                WHEN r.lokasi IS NOT NULL AND TRIM(r.lokasi) != '' THEN TRIM(r.lokasi)
                ELSE '-'
            END AS alamat,
            COALESCE(NULLIF(r.kabupaten_current, ''), NULLIF(r.kabupaten, ''), '-') AS kota,
            COALESCE(ml.nama_laptop, ml2.nama_laptop, i.product_name, 'Unit Laptop') AS nama_laptop,
            COALESCE(ml.kode_laptop, ml2.kode_laptop, '-') AS kode_unit,
            CONCAT_WS(' / ', NULLIF(COALESCE(ml.procesor, ml2.procesor), ''), NULLIF(COALESCE(ml.ram, ml2.ram), ''), NULLIF(COALESCE(ml.hardisk, ml2.hardisk), '')) AS spek_laptop
        FROM ci_rentals r
        LEFT JOIN ci_erp_users u ON r.renter_id = u.user_id
        LEFT JOIN ci_rental_items i ON r.rental_id = i.rental_id
        LEFT JOIN ci_laptop_units lu ON lu.barcode COLLATE utf8mb4_general_ci = r.barcode COLLATE utf8mb4_general_ci
        LEFT JOIN mas_laptop ml ON ml.id = lu.laptop_id
        LEFT JOIN mas_laptop ml2 ON CAST(ml2.id AS CHAR) = CAST(r.laptop_id AS CHAR)
        WHERE r.status IN ('new', 'confirmed', 'masalah')
          AND (r.jenis_sewa IS NULL OR r.jenis_sewa != 'beli')
          AND r.invoice_due_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
        GROUP BY r.rental_id
        ORDER BY 
            CASE 
                WHEN DATEDIFF(r.invoice_due_date, CURDATE()) < 0 THEN 0
                WHEN DATEDIFF(r.invoice_due_date, CURDATE()) = 0 THEN 1
                WHEN DATEDIFF(r.invoice_due_date, CURDATE()) <= 3 THEN 2
                WHEN DATEDIFF(r.invoice_due_date, CURDATE()) <= 7 THEN 3
                ELSE 4
            END ASC,
            r.invoice_due_date ASC,
            r.rental_id DESC";

        $query = $db->query($sql);
        return $query ? $query->getResultArray() : [];
    }

    public function index()
    {
        $rentals = $this->get_rental_query_data();
        
        $stats = [
            'total' => count($rentals),
            'overdue' => 0,     // < 0 hari
            'today' => 0,       // 0 hari
            'urgent' => 0,      // 1-3 hari
            'warning' => 0,     // 4-7 hari
            'safe' => 0,        // > 7 hari
        ];

        foreach ($rentals as $item) {
            $sisa = (int)$item['sisa_hari'];
            if ($sisa < 0) {
                $stats['overdue']++;
            } elseif ($sisa === 0) {
                $stats['today']++;
            } elseif ($sisa <= 3) {
                $stats['urgent']++;
            } elseif ($sisa <= 7) {
                $stats['warning']++;
            } else {
                $stats['safe']++;
            }
        }

        // 1 page / slide = persis 6 data sesuai permintaan user
        $slides = array_chunk($rentals, 6);

        // Icon resmi ISKOM (3 heksagon) tanpa teks
        $logo_url = base_url('assets/images/iskom_icon.png');

        $data = [
            'title' => 'Monitoring Penyewa Unit - Istana Komputer',
            'rentals' => $rentals,
            'slides' => $slides,
            'stats' => $stats,
            'total_slides' => count($slides),
            'last_updated' => date('d M Y H:i:s'),
            'logo_url' => $logo_url,
        ];

        return view('erp/rent_plan/tv_rental_list', $data);
    }

    public function get_data()
    {
        $rentals = $this->get_rental_query_data();

        $stats = [
            'total' => count($rentals),
            'overdue' => 0,
            'today' => 0,
            'urgent' => 0,
            'warning' => 0,
            'safe' => 0,
        ];

        foreach ($rentals as $item) {
            $sisa = (int)$item['sisa_hari'];
            if ($sisa < 0) {
                $stats['overdue']++;
            } elseif ($sisa === 0) {
                $stats['today']++;
            } elseif ($sisa <= 3) {
                $stats['urgent']++;
            } elseif ($sisa <= 7) {
                $stats['warning']++;
            } else {
                $stats['safe']++;
            }
        }

        $slides = array_chunk($rentals, 6);

        return $this->response->setJSON([
            'status' => 'success',
            'stats' => $stats,
            'slides' => $slides,
            'total_items' => count($rentals),
            'total_slides' => count($slides),
            'last_updated' => date('d M Y H:i:s'),
        ]);
    }
}
