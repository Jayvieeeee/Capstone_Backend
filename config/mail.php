<?php

require_once __DIR__ . '/bootstrap.php';

return [
    'host' => appEnv('MAIL_HOST', 'smtp.gmail.com'),
    'port' => (int) appEnv('MAIL_PORT', '587'),
    'encryption' => appEnv('MAIL_ENCRYPTION', 'tls'),
    'username' => appEnv('MAIL_USERNAME', ''),
    'password' => appEnv('MAIL_PASSWORD', ''),
    'from_email' => appEnv('MAIL_FROM_EMAIL', ''),
    'from_name' => appEnv('MAIL_FROM_NAME', 'Stevia Plant Monitor'),
    'timeout' => (int) appEnv('MAIL_TIMEOUT', '10'),
];