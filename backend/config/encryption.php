<?php

$secrets = require __DIR__ . '/secrets.php';
$secret_key = $secrets['signing_key'];

if (strlen($secrets['encryption_key']) !== 64 || strlen($secret_key) !== 64) {
    http_response_code(500);
    exit('Set encryption_key and signing_key in secrets.local.php');
}
define('ENCRYPTION_KEY', hex2bin($secrets['encryption_key']));

function generateIV() {
    return openssl_random_pseudo_bytes(16); 
}

function encryptData($data) {
    $iv = generateIV();

    $encryptedData = openssl_encrypt($data, "AES-256-CBC", ENCRYPTION_KEY, 0, $iv);

    return base64_encode($iv . $encryptedData);
}

function decryptData($encryptedData) {

    $data = base64_decode($encryptedData);

    $iv = substr($data, 0, 16);
    $encryptedData = substr($data, 16); 

    return openssl_decrypt($encryptedData, "AES-256-CBC", ENCRYPTION_KEY, 0, $iv);
}

?>