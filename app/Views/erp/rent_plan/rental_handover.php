<div class="row">
    <div class="col-sm-12">
        <div class="card mb-2">
            <div class="card-body">
                <div class="text-center mb-4">
                    <h5 class="mb-1" style="font-weight:bold;">BERITA ACARA SERAH TERIMA BARANG</h5>
                </div>
                <p>
                    Kami yang bertanda tangan dibawah ini, Pada hari ini tanggal : <b><?= date('d - m - Y') ?></b><br>
                    <b>Nama</b> : RIDWAN<br>
                    <b>Alamat</b> : KP. LENGKONG GUDANG, RT 05/01, SERPONG,TANGSEL.<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;Selanjutnya disebut <b>PIHAK PERTAMA</b>
                </p>
                <p>
                    <b>Nama</b> : <?= esc($user_info['first_name'] . ' ' . $user_info['last_name']) ?><br>
                    <b>Alamat</b> : <?= esc($user_info['address1'] ?? '-') ?><br>
                    &nbsp;&nbsp;&nbsp;&nbsp;Selanjutnya disebut <b>PIHAK KEDUA</b>
                </p>
                <p>
                    PIHAK PERTAMA menyerahkan barang kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang dari PIHAK PERTAMA berupa daftar terlampir :
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered" style="width:100%;">
                        <thead style="background:#f44336;color:#fff;">
                        <tr>
                            <th style="text-align:center;">DESCRIPTION</th>
                            <th style="text-align:center;width:80px;">QTY</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($barang_list) && is_array($barang_list)): ?>
                            <?php foreach ($barang_list as $barang): ?>
                            <tr>
                                <td><?= esc($barang['nama']) ?></td>
                                <td style="text-align:center;"><?= esc($barang['qty']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                            <td><?= esc($laptopNames[$rental['kode_laptop']] ?? $rental['kode_laptop'] ?? '-') ?></td>
                            <td style="text-align:center;"><?= esc($rental['total_laptop'] ?? '-') ?></td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="mt-3">
                Demikianlah berita acara serah terima barang ini di buat oleh kedua belah pihak, adapun barang-barang tersebut dalam keadaan baik dan cukup, sejak penandatanganan berita acara ini, maka barang tersebut, menjadi tanggung jawab PIHAK KEDUA, memelihara / merawat dengan baik serta dipergunakan dengan semestinya.<br>
                <b>Untuk meningkatkan keamanan dalam bertransaksi, kedua belah pihak disarankan untuk selalu melakukan dokumentasi serah terima, memastikan data barang sesuai, dan tidak melakukan pembayaran di luar rekening resmi perusahaan.</b>
                </p>
                <div class="row mt-5">
                <div class="col text-center">
                    <b>PIHAK PERTAMA</b>
                </div>
                <div class="col text-center">
                    <b>PIHAK KEDUA</b>
                </div>
                </div>
                <div class="row mt-5">
                <div class="col text-center">
                    <br><br>
                    RIDWAN
                </div>
                <div class="col text-center">
                    <br><br>
                    <?= esc($user_info['first_name'] . ' ' . $user_info['last_name']) ?>
                </div>
                </div>
            </div>
            <div class="row text-center d-print-none">
                <div class="col-sm-12 invoice-btn-group text-center">
                    <button type="button" class="btn btn-print-invoice waves-effect waves-light btn-success m-b-10">
                    <?= lang('Main.xin_print'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>