<?php
/*
 * Bagian "Struktur Agen AI" pada halaman Bagan Organisasi (erp/chart).
 *
 * Dulu berkas ini sengaja dikosongkan agar bagan staf tidak tampil dua kali.
 * Sekarang diisi satu bagian baru yang tidak menggambar bagan apa pun: daftar
 * agen ISKOM AI-OS yang bisa diubah Owner langsung dari sini (nama, jabatan,
 * divisi, atasan). Sumber datanya tabel ci_agent_roster; dashboard AI di VPS
 * membaca tabel yang sama, jadi perubahan nama langsung ikut tanpa deploy.
 *
 * Bagan staf tetap ada di halaman terpisah: erp/organization-chart
 */
$agen  = $agen_ai ?? [];
$pesan = session()->getFlashdata('sukses_agen');
$total = count($agen);
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Struktur Agen AI (ISKOM AI-OS)</h5>
        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('erp/organization-chart/') ?>">
            Bagan staf perusahaan
        </a>
    </div>
    <div class="card-body">
        <?php if ($pesan): ?>
            <div class="alert alert-success"><?= esc($pesan) ?></div>
        <?php endif; ?>

        <p class="text-muted mb-3">
            Ubah <strong>nama</strong>, <strong>nama pendek</strong>, <strong>jabatan</strong>, <strong>divisi</strong>,
            atau <strong>atasan</strong> agen di bawah ini lalu simpan. Kantor AI dan daftar agen di dashboard VPS
            membaca data ini, sehingga nama barunya langsung dipakai — tidak perlu ubah kode atau deploy.
            <br><strong>Nama pendek</strong> adalah tulisan yang tampil pada karakter di kantor AI
            (mis. <code>Wafi</code>, <code>CS</code>); <strong>nama</strong> dipakai pada daftar resmi agen.
            <br><strong>Staf HRIS</strong>: bila kamu memilih seorang staf di situ, nama agen diambil dari
            <a href="<?= site_url('erp/staff-list') ?>">daftar staf</a> — jadi tidak perlu mengetik dua kali.
            Agen AI bersifat <span class="badge badge-info">virtual</span>: hanya nama tampilan, tidak memakai
            akun, absensi, atau penggajian staf.
            <br>Jumlah agen saat ini: <strong><?= (int) $total ?></strong>.
        </p>

        <?php if ($total === 0): ?>
            <div class="alert alert-warning">
                Tabel <code>ci_agent_roster</code> masih kosong. Hubungi Divisi IT untuk mengisinya dari roster agen.
            </div>
        <?php else: ?>
            <form method="post" action="<?= site_url('erp/agent-roster/save') ?>">
                <?= csrf_field() ?>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle">
                        <thead>
                            <tr>
                                <th style="width:9%">ID Agen</th>
                                <th style="width:16%">Nama</th>
                                <th style="width:17%">Staf HRIS (sumber nama)</th>
                                <th style="width:13%">Nama pendek (label di kantor)</th>
                                <th style="width:17%">Jabatan / Role</th>
                                <th style="width:12%">Divisi</th>
                                <th style="width:16%">Atasan</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($agen as $a): ?>
                            <?php $id = (string) $a['agent_id']; ?>
                            <tr>
                                <td><code><?= esc($id) ?></code></td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="name[<?= esc($id, 'attr') ?>]"
                                           value="<?= esc((string) $a['name'], 'attr') ?>" required>
                                    <?php if (($a['keterangan'] ?? '') !== ''): ?>
                                        <small class="badge badge-info mt-1"><?= esc((string) $a['keterangan']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    // Memilih staf di sini = agen ini "memakai" orang tersebut.
                                    // Saat disimpan, nama agen diambil dari data staf itu.
                                    $dipilih = (int) ($a['staff_id'] ?? 0);
                                    ?>
                                    <select class="form-control form-control-sm" name="staff[<?= esc($id, 'attr') ?>]">
                                        <option value="0">— tidak terhubung staf —</option>
                                        <?php foreach (($staf ?? []) as $s): ?>
                                            <?php
                                            $nama_staf = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
                                            ?>
                                            <option value="<?= (int) $s['user_id'] ?>"
                                                <?= $dipilih === (int) $s['user_id'] ? 'selected' : '' ?>>
                                                <?= esc($nama_staf) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="short[<?= esc($id, 'attr') ?>]"
                                           value="<?= esc((string) $a['short_name'], 'attr') ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="role[<?= esc($id, 'attr') ?>]"
                                           value="<?= esc((string) $a['role'], 'attr') ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="division[<?= esc($id, 'attr') ?>]"
                                           value="<?= esc((string) $a['division'], 'attr') ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="atasan[<?= esc($id, 'attr') ?>]"
                                           value="<?= esc((string) $a['atasan'], 'attr') ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
                <span class="text-muted ml-2" style="font-size:12px">
                    Yang berubah hanya tampilan nama/jabatan. Wewenang dan hak akses agen tidak berubah.
                </span>
            </form>
        <?php endif; ?>
    </div>
</div>
