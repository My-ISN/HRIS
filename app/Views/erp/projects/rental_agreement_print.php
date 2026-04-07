<!DOCTYPE html>
<html lang="en">

<head>
    <title>Surat Perjanjian Sewa | Istana Komputer</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/style.css">
    <style>
        body {
            background-color: #fff;
            font-family: 'Inter', sans-serif;
            color: #333;
            line-height: 1.6;
        }

        .print-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 40px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            height: 100px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .header p {
            margin: 5px 0;
            font-size: 14px;
            color: #666;
        }

        .transaction-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
        }

        .info-group {
            flex: 1;
        }

        .info-group h3 {
            font-size: 12px;
            text-transform: uppercase;
            color: #888;
            margin-bottom: 5px;
        }

        .info-group p {
            font-weight: 600;
            margin: 0;
        }

        .content {
            font-size: 14px;
            margin-bottom: 40px;
        }

        .content p {
            margin-bottom: 15px;
        }

        .terms-list {
            padding-left: 20px;
        }

        .terms-list li {
            margin-bottom: 15px;
            text-align: justify;
        }

        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 60px;
        }

        .signature-box {
            text-align: center;
            width: 250px;
            position: relative;
        }

        .signature-space {
            height: 100px;
            position: relative;
        }

        .signature-name {
            font-weight: bold;
            border-bottom: 1px solid #333;
            display: inline-block;
            min-width: 150px;
        }

        .ttd-image {
            display: none;
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 180px;
            z-index: 10;
            pointer-events: none;
        }

        .ttd-shown .ttd-image {
            display: block;
        }

        @media print {
            @page {
                size: A4;
                margin: 20mm;
            }

            body {
                margin: 0;
                padding: 0;
            }

            .print-container {
                box-shadow: none;
                border: none;
                margin: 0;
                padding: 0;
                max-width: 100%;
            }

            .no-print {
                display: none;
            }

            .ttd-image {
                display: none;
            }

            .ttd-shown .ttd-image {
                display: block;
            }
        }
    </style>
</head>

<body>
    <div class="print-container">
        <div class="header">
        </div>

        <div class="transaction-info">
            <div class="info-group">
                <h3>Nomor Invoice</h3>
                <p>#<?= $rental['invoice_number'] ?></p>
            </div>
            <div class="info-group">
                <h3>Nama Penyewa</h3>
                <p><?= $rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: 'Pelanggan') ?></p>
            </div>
            <div class="info-group">
                <h3>Tanggal Sewa</h3>
                <p><?= date('d M Y', strtotime($rental['invoice_date'])) ?> s/d <?= date('d M Y', strtotime($rental['invoice_due_date'])) ?></p>
            </div>
        </div>

        <div class="content">
            <p>Penyewa dengan ini sepakat untuk menyewa laptop dari <strong>Istana Komputer / PT. ISKOM SARANA NUSANTARA</strong> dengan rincian sebagai berikut:</p>

            <p>
                <strong>Barang:</strong> <?= $qty ?> Unit <?= $laptopNames[$rental['laptop_id']] ?? 'Laptop' ?><br>
                <strong>Durasi:</strong> <?= $totalHari ?> Hari<br>
                <strong>Total Biaya:</strong> Rp <?= number_format($totalPrice, 0, ',', '.') ?><br>
                <strong>Jaminan:</strong> <?= !empty($jaminanNames) ? implode(', ', $jaminanNames) : '-' ?>
            </p>

            <p>Dengan Syarat dan Ketentuan sebagai berikut:</p>
            <ol class="terms-list">
                <li>Pihak ISTANA KOMPUTER (selanjutnya disebut pihak PENYEDIA JASA) akan menyediakan Komputer / NoteBook / Peralatan lainnya sesuai dengan penawaran harga yang diminta oleh PELANGGAN (selanjutnya disebut pihak PENYEWA).</li>
                <li>Pihak PENYEWA bertanggung jawab atas segala kehilangan dan kerusakan fisik sebagian atau seluruh Komputer / Notebook / Peralatan lainnya yang disewa. Dan bila terjadi kerusakan atau kehilangan, pihak PENYEWA bersedia mengganti ataupun membayar ganti rugi perangkat tersebut sesuai harga pasar yang berlaku saat itu.</li>
                <li>Pihak PENYEDIA JASA tidak menyewakan Operating System / Software, yang disewakan hanya hardwarenya saja.</li>
                <li>Pihak PENYEDIA JASA tidak meng-instal Software, dan akan memberikan bantuan Technical Support hanya pada peralatan yang disewakan saja, tidak termasuk software di dalamnya.</li>
                <li>Apabila pihak PENYEWA ingin memperpanjang kontrak sewa perangkat Komputer / NoteBook / Peralatan lainnya diharapkan menghubungi pihak PENYEDIA JASA melalui telepon / email, tiga hari sebelum masa kontrak berakhir.</li>
                <li>Pihak PENYEDIA JASA tidak bertanggung jawab terhadap data yang tertinggal di dalam Komputer / NoteBook / Peralatan lainnya, ataupun kerusakan data yang disebabkan oleh kerusakan hardware, virus, gangguan listrik, dan lain-lain.</li>
                <li>Deposit yang dibayarkan pihak PENYEWA akan dikembalikan ketika proses sewa selesai.</li>
                <li>Pihak PENYEDIA JASA akan memperbaiki / mengganti Komputer / NoteBook / Peralatan lainnya yang disewa apabila mengalami kerusakan, paling lambat 1 x 24 jam (hari kerja) setelah pihak PENYEWA melaporkan kerusakan.</li>
                <li>Semua peralatan Komputer / NoteBook / Peralatan lainnya disegel dengan stiker dan tidak diperkenankan untuk dibuka.</li>
                <li>Tidak ada pemotongan harga sewa / pengembalian uang apabila PENYEWA mempersingkat masa sewa atau mengurangi jumlah unit yang disewa.</li>
                <li>Komputer / NoteBook / Peralatan lainnya yang disewakan tidak boleh dibeli oleh pihak PENYEWA.</li>
                <li>Dengan melakukan transaksi dengan PENYEDIA JASA, berarti pihak PENYEWA menyetujui isi SURAT PERJANJIAN SEWA ini dan bersedia mengikuti ketentuan ini.</li>
                <li>Apabila pihak PENYEWA lalai dalam menepati jadwal pembayaran maka barang yang disewa akan ditarik kembali oleh pihak PENYEDIA JASA dan pihak PENYEWA wajib membayar biaya sewa barang terhitung sejak 1 hari setelah barang diterima sampai saat penarikan barang.</li>
                <li>Jika PENYEWA tidak ada kabar atau tidak bisa dihubungi, PENYEDIA JASA diperbolehkan menghubungi pihak keluarga/RT/RW setempat/kantor atau tetangga. Jika penyewa tidak bertanggung jawab, PENYEDIA JASA diperbolehkan melaporkan kepada pihak yang berwajib.</li>
                <li>Jika tidak ada konfirmasi perpanjangan / penyewa tidak bisa dihubungi, biaya sewa dihitung Rp 50.000 / hari.</li>
                <li>Apabila terdapat kerusakan atau kehilangan dokumen jaminan, tanggung jawab sepenuhnya menjadi milik PENYEDIA JASA.</li>
            </ol>
        </div>

        <div class="signature-section">
            <div class="signature-box">
                <p>Penyewa</p>
                <div class="signature-space"></div>
                <p class="signature-name"><?= $rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: '..........................') ?></p>
            </div>
            <div id="ridwan-sig-box" class="signature-box">
                <p>Pihak Istana Komputer</p>
                <div class="signature-space">
                    <img src="<?= base_url('uploads/signatures/ridwan_ttd.png') ?>" class="ttd-image" alt="Signature">
                </div>
                <p class="signature-name">RIDWAN</p>
            </div>
        </div>

        <div class="no-print" style="margin-top: 50px; text-align: center;">
            <button type="button" onclick="toggleTTD()" class="btn btn-info text-uppercase mr-2">
                Show TTD
            </button>
            <button onclick="window.print()" class="btn btn-primary text-uppercase mr-2">Print Agreement</button>
            <button onclick="window.close()" class="btn btn-secondary text-uppercase">Close</button>
        </div>
    </div>

    <script>
        function toggleTTD() {
            const box = document.getElementById('ridwan-sig-box');
            box.classList.toggle('ttd-shown');
            const btn = event.target;
            if (box.classList.contains('ttd-shown')) {
                btn.innerText = 'Hide TTD';
            } else {
                btn.innerText = 'Show TTD';
            }
        }
    </script>
</body>

</html>