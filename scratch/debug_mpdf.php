<?php
// C:\laragon\www\KODINGAN\PKL\HRIS\scratch\debug_mpdf.php

require_once 'vendor/autoload.php';

try {
    $mpdf = new \Mpdf\Mpdf();
    echo "SUCCESS: mPDF loaded successfully!\n";
} catch (\Throwable $e) {
    echo "FAILURE: " . $e->getMessage() . "\n";
}
