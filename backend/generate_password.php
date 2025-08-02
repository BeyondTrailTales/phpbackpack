<?php
// Generate password hash for demo123
$password = 'demo123';
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

header('Content-Type: text/plain');
echo "Password: $password\n";
echo "Hash: $hash\n";
echo "\nSQL to update demo user:\n";
echo "UPDATE users SET password_hash = '$hash' WHERE email = 'demo@beyondtrailtales.com';\n";