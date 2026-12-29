
<?php

require_once "config/database.php";

$db = (new Database())->connect();

$username = "admin";
$password = "AvtoAdmin2026!";

$stmt = $db->prepare(
    "SELECT id FROM admins WHERE username = :username"
);
$stmt->execute([':username' => $username]);

if ($stmt->fetch()) {
    exit("Admin allaqachon mavjud!");
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $db->prepare(
    "INSERT INTO admins (username, password)
     VALUES (:username, :password)"
);

$stmt->execute([
    ':username' => $username,
    ':password' => $hash
]);

echo "Admin muvaffaqiyatli yaratildi!";
