<?php

/**
 * Parameter aplikasi. Nilai sensitif/spesifik instalasi (mis. kredensial
 * SIMGoS) ditempatkan di config/params_local.php yang tidak di-commit.
 */

$params = [
    'panggilPoliAllowWrites' => false,
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'icon-framework' => \kartik\icons\Icon::FAS,
    'bsVersion' => '5.x',
];

$localFile = __DIR__ . '/params_local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $params = array_merge($params, $local);
    }
}

return $params;
