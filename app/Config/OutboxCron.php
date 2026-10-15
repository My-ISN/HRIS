<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Pemicu penguras antrean WhatsApp (`php spark wa:outbox`) lewat HTTP berjadwal.
 *
 * Kunci pemicu TIDAK ditulis di berkas ini. Nilainya datang dari berkas `.env` di
 * server lewat mekanisme bawaan CodeIgniter (`outboxcron.kunci=...`) — `.env` tidak
 * ikut Git dan tidak ikut deploy, jadi kunci tidak pernah muncul di kode yang
 * tersimpan/ditampilkan.
 *
 * Selama `kunci` masih kosong, pintunya TERTUTUP: rute pemicu menjawab HTTP 503 dan
 * TIDAK menjalankan apa pun. Jadi menambahkan rute ini tidak pernah membuka jalan
 * tanpa kunci.
 */
class OutboxCron extends BaseConfig
{
    /** Kunci pemicu (diisi dari `.env` server). Kosong = pintu tertutup. */
    public $kunci = '';

    /** Bawaan jumlah baris antrean yang dikuras per jalan. */
    public $limit = 10;
}
