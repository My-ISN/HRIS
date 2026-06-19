<?php
/**
 * VIEW: erp/debt/kwitansi_cicilan.php
 * Kwitansi pembayaran cicilan hutang — format A5
 * Variables: $installment, $debt, $rental, $renter, $totalCicilan, $is_pdf
 */

// ── Terbilang ────────────────────────────────────────────────────────────────
if (!function_exists('terbilang_debt')) {
    function terbilang_debt($angka) {
        $angka    = abs((float)$angka);
        $bilangan = ['','satu','dua','tiga','empat','lima','enam','tujuh','delapan','sembilan','sepuluh','sebelas'];
        $temp = '';
        if ($angka < 12) {
            $temp = $bilangan[(int)$angka];
        } elseif ($angka < 20) {
            $temp = terbilang_debt($angka - 10) . ' belas';
        } elseif ($angka < 100) {
            $r = terbilang_debt((int)$angka % 10);
            $temp = terbilang_debt((int)($angka / 10)) . ' puluh' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 200) {
            $r = terbilang_debt($angka - 100);
            $temp = 'seratus' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000) {
            $r = terbilang_debt((int)$angka % 100);
            $temp = terbilang_debt((int)($angka / 100)) . ' ratus' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 2000) {
            $r = terbilang_debt($angka - 1000);
            $temp = 'seribu' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000000) {
            $r = terbilang_debt((int)$angka % 1000);
            $temp = terbilang_debt((int)($angka / 1000)) . ' ribu' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000000000) {
            $r = terbilang_debt((int)$angka % 1000000);
            $temp = terbilang_debt((int)($angka / 1000000)) . ' juta' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000000000000) {
            $r = terbilang_debt(fmod($angka, 1000000000));
            $temp = terbilang_debt((int)($angka / 1000000000)) . ' milyar' . ($r !== '' ? " $r" : '');
        }
        return trim($temp);
    }
}

$_isPdf      = isset($is_pdf) && $is_pdf;
$_namaRenter = '';
if ($rental['jenis_sewa'] === 'perusahaan') {
    $_namaRenter = $rental['nama_perusahaan'] ?? ($renter['full_name'] ?? '-');
} else {
    $_namaRenter = $rental['nama_pribadi'] ?? ($renter['full_name'] ?? '-');
}

$_paidDate  = !empty($installment['paid_date']) ? date('d F Y', strtotime($installment['paid_date'])) : date('d F Y');
$_paidAmt   = (float)($installment['paid_amount'] ?? $installment['amount'] ?? 0);
$_instNo    = $installment['installment_no'] ?? 1;
$_invoiceNo = $rental['invoice_number'] ?? '-';
$_terbilang = ucwords(terbilang_debt($_paidAmt)) . ' Rupiah';

// Logo path
if ($_isPdf) {
    try {
        $SystemModel = new \App\Models\SystemModel();
        $sys_row = $SystemModel->where('setting_id', 1)->first();
        $_logo = ($sys_row && !empty($sys_row['other_logo']))
            ? FCPATH . 'uploads/logo/other/' . $sys_row['other_logo']
            : FCPATH . 'uploads/logo/favicon/isn_logo.png';
        if (!file_exists($_logo)) $_logo = '';
        $_ttd = FCPATH . 'uploads/signatures/ridwan_ttd.png';
        if (!file_exists($_ttd)) $_ttd = '';
    } catch (\Throwable $e) {
        $_logo = $_ttd = '';
    }
} else {
    $_logo = base_url('uploads/logo/favicon/isn_logo.png');
    $_ttd  = base_url('uploads/signatures/ridwan_ttd.png');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Kwitansi Cicilan #<?= $_instNo ?> — <?= esc($_invoiceNo) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Helvetica', 'Arial', sans-serif;
    font-size: 12px;
    color: #1a1a2e;
    background: <?= $_isPdf ? '#fff' : '#e8ecf0' ?>;
    line-height: 1.5;
}

/* ── Toolbar (web only) ── */
.toolbar {
    max-width: 600px;
    margin: 0 auto;
    padding: 12px 0;
    display: flex;
    gap: 8px;
    <?= $_isPdf ? 'display:none;' : '' ?>
}
.toolbar button {
    padding: 7px 18px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
    border: 1px solid #aaa;
    background: #fff;
}
.toolbar .primary { background: #1e3a5f; color: #fff; border-color: #1e3a5f; }
.toolbar .success { background: #28a745; color: #fff; border-color: #28a745; }

/* ── Kwitansi Card ── */
.kwit {
    max-width: 600px;
    margin: <?= $_isPdf ? '0' : '0 auto 40px' ?>;
    background: #fff;
    <?= !$_isPdf ? 'box-shadow: 0 4px 24px rgba(0,0,0,.12); border-radius: 10px; overflow: hidden;' : '' ?>
}

/* ── Header ── */
.kwit-header {
    background: linear-gradient(135deg, #1e3a5f 0%, #2d5a8e 100%);
    color: #fff;
    padding: 20px 24px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.kwit-header-left { display: flex; align-items: center; gap: 12px; }
.kwit-logo img { height: 36px; }
.kwit-company { font-size: 11px; opacity: .85; margin-top: 3px; }
.kwit-title-block { text-align: right; }
.kwit-title-block h1 {
    font-size: 20px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
}
.kwit-title-block span {
    font-size: 11px;
    opacity: .8;
    display: block;
    margin-top: 2px;
}

/* ── No. Kwitansi ── */
.kwit-no-bar {
    background: #f0f4f8;
    border-top: 3px solid #2d5a8e;
    padding: 10px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.kwit-no-bar .label { font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: .05em; }
.kwit-no-bar .value { font-size: 13px; font-weight: 700; color: #1e3a5f; }

/* ── Body ── */
.kwit-body { padding: 20px 24px; }

.kwit-row {
    display: flex;
    gap: 8px;
    padding: 7px 0;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 12px;
}
.kwit-row:last-child { border-bottom: none; }
.kwit-row .lbl {
    min-width: 140px;
    color: #64748b;
    font-size: 11px;
}
.kwit-row .val { font-weight: 600; color: #1a202c; flex: 1; }

/* ── Nominal Box ── */
.kwit-amount-box {
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
    border: 2px solid #22c55e;
    border-radius: 8px;
    padding: 14px 20px;
    margin: 16px 0;
    text-align: center;
}
.kwit-amount-box .amt-label { font-size: 10px; color: #166534; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
.kwit-amount-box .amt-value { font-size: 24px; font-weight: 700; color: #15803d; letter-spacing: .5px; }
.kwit-amount-box .amt-terbilang { font-size: 10px; color: #166534; font-style: italic; margin-top: 6px; padding-top: 6px; border-top: 1px solid #bbf7d0; }

/* ── Footer / TTD ── */
.kwit-footer {
    border-top: 2px solid #e2e8f0;
    padding: 16px 24px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
}
.kwit-footer-left { font-size: 10px; color: #94a3b8; max-width: 200px; line-height: 1.6; }
.kwit-ttd { text-align: center; }
.kwit-ttd img { height: 50px; display: block; margin: 0 auto 4px; }
.kwit-ttd .ttd-line { width: 140px; border-bottom: 1px solid #1e3a5f; margin: 0 auto 4px; }
.kwit-ttd .ttd-name { font-size: 10px; color: #475569; }

/* ── Status badge ── */
.badge-status {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 10px;
    font-weight: 700;
}
.badge-lunas { background: #d1fae5; color: #065f46; }
.badge-sebagian { background: #dbeafe; color: #1e40af; }
</style>
</head>
<body>

<?php if (!$_isPdf): ?>
<div class="toolbar">
    <button class="primary" onclick="window.print()"><i>🖨</i> Cetak</button>
    <button class="success" onclick="window.location.href='<?= site_url('erp/rentals/debt/download-kwitansi/' . $installment['installment_id']) ?>'">
        ⬇ Download PDF
    </button>
    <button onclick="window.history.back()">← Kembali</button>
</div>
<?php endif; ?>

<div class="kwit">

    <!-- Header -->
    <div class="kwit-header">
        <div class="kwit-header-left">
            <div class="kwit-logo">
                <?php if ($_logo): ?>
                <img src="<?= $_logo ?>" alt="Logo ISN">
                <?php endif; ?>
            </div>
            <div>
                <div style="font-size:13px; font-weight:700;">PT. ISKOM SARANA NUSANTARA</div>
                <div class="kwit-company">Jl. Bukti No 29 B, Rt 11 Rw 01, Jakarta Timur<br>WA: 081210846420</div>
            </div>
        </div>
        <div class="kwit-title-block">
            <h1>Kwitansi</h1>
            <span>Pembayaran Cicilan Hutang</span>
        </div>
    </div>

    <!-- No. Bar -->
    <div class="kwit-no-bar">
        <div>
            <div class="label">No. Kwitansi</div>
            <div class="value">KW-<?= esc($_invoiceNo) ?>-<?= str_pad($_instNo, 2, '0', STR_PAD_LEFT) ?></div>
        </div>
        <div style="text-align:right">
            <div class="label">Tanggal Bayar</div>
            <div class="value"><?= $_paidDate ?></div>
        </div>
    </div>

    <!-- Body -->
    <div class="kwit-body">

        <!-- Nominal Box -->
        <div class="kwit-amount-box">
            <div class="amt-label">Jumlah Pembayaran</div>
            <div class="amt-value">Rp <?= number_format($_paidAmt, 0, ',', '.') ?></div>
            <div class="amt-terbilang"><?= esc($_terbilang) ?></div>
        </div>

        <!-- Detail rows -->
        <div class="kwit-row">
            <span class="lbl">Diterima dari</span>
            <span class="val"><?= esc($_namaRenter) ?></span>
        </div>
        <?php if (!empty($rental['whatsapp'])): ?>
        <div class="kwit-row">
            <span class="lbl">WhatsApp</span>
            <span class="val"><?= esc($rental['whatsapp']) ?></span>
        </div>
        <?php endif; ?>
        <div class="kwit-row">
            <span class="lbl">No. Invoice Rental</span>
            <span class="val"><?= esc($_invoiceNo) ?></span>
        </div>
        <div class="kwit-row">
            <span class="lbl">Cicilan ke-</span>
            <span class="val"><?= $_instNo ?> dari <?= $totalCicilan ?> cicilan</span>
        </div>
        <div class="kwit-row">
            <span class="lbl">Nominal Cicilan</span>
            <span class="val">Rp <?= number_format((float)($installment['amount'] ?? 0), 0, ',', '.') ?></span>
        </div>
        <div class="kwit-row">
            <span class="lbl">Status</span>
            <span class="val">
                <?php $st = $installment['status'] ?? 'lunas'; ?>
                <span class="badge-status badge-<?= $st === 'lunas' ? 'lunas' : 'sebagian' ?>">
                    <?= $st === 'lunas' ? 'LUNAS' : 'SEBAGIAN' ?>
                </span>
            </span>
        </div>
        <?php if (!empty($installment['catatan'])): ?>
        <div class="kwit-row">
            <span class="lbl">Catatan</span>
            <span class="val" style="font-style:italic;color:#64748b"><?= esc($installment['catatan']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($installment['payment_proof'])): ?>
        <div class="kwit-row">
            <span class="lbl">Bukti Bayar</span>
            <span class="val">
                <?php if (!$_isPdf): ?>
                <a href="<?= base_url('uploads/debt_proofs/' . $installment['payment_proof']) ?>" target="_blank" style="color:#007bff;font-size:11px">
                    🖼 Lihat Bukti
                </a>
                <?php else: ?>
                Tersedia
                <?php endif; ?>
            </span>
        </div>
        <?php endif; ?>

    </div><!-- /.kwit-body -->

    <!-- Footer / TTD -->
    <div class="kwit-footer">
        <div class="kwit-footer-left">
            Dokumen ini merupakan bukti pembayaran yang sah. Simpan sebagai arsip. Diterbitkan oleh PT. Iskom Sarana Nusantara.
        </div>
        <div class="kwit-ttd">
            <?php if ($_ttd): ?>
            <img src="<?= $_ttd ?>" alt="Tanda Tangan">
            <?php else: ?>
            <div style="height:50px"></div>
            <?php endif; ?>
            <div class="ttd-line"></div>
            <div class="ttd-name">Admin ISN</div>
        </div>
    </div>

</div><!-- /.kwit -->

<?php if (!$_isPdf): ?>
<style>
@media print {
    .toolbar { display: none !important; }
    body { background: #fff; }
}
</style>
<?php endif; ?>

</body>
</html>
