
<?php

if (PHP_SAPI === 'cli-server') {
    // Local computer using SSH tunnel
    $host = '127.0.0.1;port=3307';
} else {
    // College server
    $host = 'localhost';
}

$db = 'np03cs4a250093';
$user = 'np03cs4a250093';
$pass = 'MkWTVka9EBJs5b';

$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
