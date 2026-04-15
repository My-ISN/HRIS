<?php
// c:\laragon\www\KODINGAN\PKL\HRIS\scratch\test_mpdf_v6.php

require_once 'vendor/autoload.php';

try {
    if (class_exists('mPDF')) {
        $mpdf = new \mPDF();
        echo "SUCCESS: mPDF v6 loaded successfully!\n";
    } elseif (class_exists('Mpdf\Mpdf')) {
        $mpdf = new \Mpdf\Mpdf();
        echo "SUCCESS: Mpdf (v7+) loaded successfully!\n";
    } else {
        echo "FAILURE: Neither mPDF nor Mpdf\Mpdf found.\n";
    }
} catch (\Throwable $e) {
    echo "FAILURE: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . "\n";
}
