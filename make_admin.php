<?php
// Terminal only: php make_admin.php email password
if (PHP_SAPI !== 'cli' || $argc < 3) exit("Usage: php make_admin.php email password\n");
require __DIR__ . '/includes/db_connect.php';
$hash = password_hash($argv[2], PASSWORD_DEFAULT);
$q = $conn->prepare("INSERT INTO admins (name, email, password) VALUES ('Admin', ?, ?)");
$q->bind_param("ss", $argv[1], $hash);
echo $q->execute() ? "Admin created\n" : "Failed\n";
