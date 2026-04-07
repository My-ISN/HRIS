<?php

use App\Models\SystemModel;

$SystemModel = new SystemModel();
$xin_system = $SystemModel->where('setting_id', 1)->first();
?>

<?= view('default/htmlheader', ['user_info' => $user_info]); ?>

<body class="bg-light">
    <!-- Simple Navbar -->
    <nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
        <div class="container d-flex justify-content-center">
            <a class="navbar-brand m-0" href="#">
                <img src="<?= base_url(); ?>/uploads/logo/<?= $xin_system['logo']; ?>" alt="Logo" height="40">
                <span class="ml-2 font-weight-bold">Foxgeen HRIS</span>
            </a>
        </div>
    </nav>

    <main class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Breadcrumb simplified -->
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-white shadow-sm mb-4">
                        <li class="breadcrumb-item"><a href="<?= site_url() ?>">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Kebijakan Privasi</li>
                    </ol>
                </nav>

                <!-- Page Content -->
                <div id="privacy-content">
                    <?= isset($subview) ? $subview : ''; ?>
                </div>

                <div class="text-center mt-4">
                    <a href="<?= site_url() ?>" class="btn btn-outline-primary btn-sm">
                        <i data-feather="log-in" class="mr-1"></i> Kembali ke Login
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer text-center py-4 text-muted border-top bg-white mt-auto">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> Foxgeen. Semua hak dilindungi undang-undang.</p>
        </div>
    </footer>

    <!-- Scripts are minimal but include the core -->
    <script src="<?= base_url(); ?>/assets/js/vendor-all.min.js"></script>
    <script src="<?= base_url(); ?>/assets/js/plugins/bootstrap.min.js"></script>
    <script src="<?= base_url(); ?>/assets/js/plugins/feather.min.js"></script>
    <script>
        feather.replace();
    </script>
</body>

</html>