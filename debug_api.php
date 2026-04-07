<?php
require 'vendor/autoload.php'; // Adjust path if needed, or just use a simple curl

$url = 'https://istanakomputer.com/HRIS/mobileapi/get_rent_form_data';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

header('Content-Type: application/json');
echo $response;
