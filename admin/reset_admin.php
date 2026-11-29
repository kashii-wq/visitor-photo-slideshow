
<?php
require_once __DIR__ . '/../config/database.php';

$pdo = getDB();

$username = 'admin';
$password = 'Admin@12345';

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "UPDATE admins SET password_hash = ? WHERE username = ?"
);

$stmt->execute([$hash, $username]);

if ($stmt->rowCount() > 0) {
    echo "Admin password set successfully!";
} else {
    echo "No admin account found with username admin. Please tell me.";
}
?>
