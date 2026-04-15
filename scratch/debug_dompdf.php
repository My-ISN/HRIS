<?php
// C:\laragon\www\KODINGAN\PKL\HRIS\scratch_test.php

require_once 'vendor/autoload.php';

try {
    $dompdf = new Dompdf\Dompdf();
    echo "SUCCESS: Dompdf loaded successfully!\n";
} catch (\Throwable $e) {
    echo "FAILURE: " . $e->getMessage() . "\n";
}
