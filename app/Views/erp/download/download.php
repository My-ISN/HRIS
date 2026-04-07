<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-0 text-primary font-weight-bold">
                    <i data-feather="download" class="mr-2"></i>Download My ISN Mobile
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="mx-auto bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; box-shadow: 0 10px 20px rgba(126, 87, 194, 0.2);">
                        <i data-feather="smartphone" style="width: 40px; height: 40px;"></i>
                    </div>
                    <h4>My ISN Mobile App</h4>
                    <p class="text-muted">Kelola tugas, absensi, dan data HRIS Anda dalam genggaman.</p>
                </div>

                <div class="bg-light rounded p-4 mb-4">
                    <?php if ($latest): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">Versi Terbaru:</span>
                            <span class="badge badge-primary px-3 py-2"><?= $latest['version'] ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted">Ukuran File:</span>
                            <span class="font-weight-bold"><?= $latest['app_size'] ?? '-' ?></span>
                        </div>
                        <hr>
                        <div class="notes-section mt-3">
                            <h6 class="font-weight-bold mb-2">Apa yang baru:</h6>
                            <p class="text-secondary small mb-0">
                                <?= nl2br($latest['notes']) ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i data-feather="alert-circle" class="text-warning mb-2" style="width: 32px; height: 32px;"></i>
                            <p class="mb-0">Belum ada versi APK yang dirilis di sistem.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($latest): ?>
                    <div class="text-center">
                        <a href="<?= $latest['link'] ?>" class="btn btn-primary btn-lg btn-block py-3 shadow-sm font-weight-bold">
                            <i data-feather="download-cloud" class="mr-2"></i> DOWNLOAD APK SEKARANG
                        </a>
                        <p class="small text-muted mt-3 mb-0">
                            <i data-feather="shield" class="mr-1" style="width: 14px; height: 14px;"></i>
                            Aman untuk diunduh dan dipasang di perangkat Android Anda.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white text-center py-3 text-muted border-top">
                &copy; <?= date('Y') ?> Foxgeen HRIS. Semua hak dilindungi undang-undang.
            </div>
        </div>
    </div>
</div>

<style>
    .card {
        border-radius: 15px;
        overflow: hidden;
    }

    .btn-primary {
        background-color: #7E57C2;
        border-color: #7E57C2;
    }

    .btn-primary:hover {
        background-color: #6A49AD;
        border-color: #6A49AD;
    }

    .text-primary {
        color: #7E57C2 !important;
    }

    .badge-primary {
        background-color: rgba(126, 87, 194, 0.1);
        color: #7E57C2;
        border: 1px solid rgba(126, 87, 194, 0.2);
    }
</style>