<?php
// Copy to secrets.local.php and fill in. Make each key with: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
return [
    'db_host'        => 'localhost',
    'db_name'        => 'project',
    'db_user'        => 'root',
    'db_password'    => '',
    'smtp_user'      => 'you@example.com',
    'smtp_password'  => '',
    'admin_email'    => 'you@example.com',
    'encryption_key' => '', // 64 hex characters
    'signing_key'    => '', // 64 hex characters
];
