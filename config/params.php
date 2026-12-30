<?php

/**
 * Parameter aplikasi. Nilai sensitif/spesifik instalasi (mis. kredensial
 * SIMGoS) ditempatkan di config/params_local.php yang tidak di-commit.
 */

$params = [
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'simgosAuthUrl' => 'http://localhost/webservice/authentication/isAuthenticate',
];

$localFile = __DIR__ . '/params_local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $params = array_merge($params, $local);
    }
}

return $params;
