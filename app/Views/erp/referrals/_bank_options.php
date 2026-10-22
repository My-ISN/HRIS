<?php
/**
 * Partial: opsi dropdown bank / e-wallet mitra Flip.
 * Variabel: $selected (string) nama bank tersimpan.
 *
 * Nilai opsi berupa nama bank yang mudah dibaca; pemetaan ke kode Flip
 * dilakukan oleh App\Libraries\FlipService::getBankCode().
 */
$bankGroups = [
    'Bank Nasional & Syariah' => [
        'BCA', 'Bank Mandiri', 'BRI', 'BNI', 'BSI (Bank Syariah Indonesia)',
        'CIMB Niaga', 'Permata Bank', 'Bank Danamon', 'Bank BTPN / Jenius',
        'Bank Jago', 'Bank Jago Syariah', 'SeaBank Indonesia', 'Blu by BCA Digital',
        'Bank Neo Commerce', 'Bank Saqu', 'Bank Muamalat', 'BTN', 'OCBC NISP',
        'Panin Bank', 'Bank Sinarmas', 'Maybank Indonesia', 'Bank BJB',
        'Allo Bank', 'Superbank',
    ],
    'Dompet Digital / E-Wallet' => [
        'GoPay', 'OVO', 'DANA', 'ShopeePay', 'LinkAja',
    ],
];

$bankNorm = static function ($value) {
    return strtolower(preg_replace('/[^A-Za-z0-9]/', '', (string) $value));
};

$selectedValue = trim((string) ($selected ?? ''));
$selectedNorm  = $bankNorm($selectedValue);
$matchedBank   = null;

// Pass 1: cocok persis (case & tanda baca diabaikan)
if ($selectedNorm !== '') {
    foreach ($bankGroups as $banks) {
        foreach ($banks as $bankName) {
            if ($bankNorm($bankName) === $selectedNorm) {
                $matchedBank = $bankName;
                break 2;
            }
        }
    }
}

// Pass 2: salah satu merupakan awalan dari yang lain (mis. "BSI", "Jago Syariah")
if ($matchedBank === null && $selectedNorm !== '') {
    foreach ($bankGroups as $banks) {
        foreach ($banks as $bankName) {
            $candidate = $bankNorm($bankName);
            if (strpos($candidate, $selectedNorm) === 0 || strpos($selectedNorm, $candidate) === 0) {
                $matchedBank = $bankName;
                break 2;
            }
        }
    }
}

// Pass 3: terkandung (mis. "Neo Commerce", "BCA Digital")
if ($matchedBank === null && $selectedNorm !== '') {
    foreach ($bankGroups as $banks) {
        foreach ($banks as $bankName) {
            if (strpos($bankNorm($bankName), $selectedNorm) !== false) {
                $matchedBank = $bankName;
                break 2;
            }
        }
    }
}
?>
<option value="" disabled <?= $selectedValue === '' ? 'selected' : '' ?>>-- Pilih Bank / E-Wallet --</option>
<?php foreach ($bankGroups as $groupLabel => $banks): ?>
    <optgroup label="<?= esc($groupLabel) ?>">
        <?php foreach ($banks as $bankName): ?>
            <option value="<?= esc($bankName) ?>" <?= $matchedBank === $bankName ? 'selected' : '' ?>><?= esc($bankName) ?></option>
        <?php endforeach; ?>
    </optgroup>
<?php endforeach; ?>
<?php if ($selectedValue !== '' && $matchedBank === null): ?>
    <option value="<?= esc($selectedValue) ?>" selected><?= esc($selectedValue) ?> (Kustom)</option>
<?php endif; ?>
