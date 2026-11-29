
<?php
require_once __DIR__ . '/../config/database.php';

$pdo = getDB();

$stmt = $pdo->query("SELECT COUNT(*) FROM admins");

if ($stmt->fetchColumn() > 0) {
    exit("Admin account already exists. Please go to login.php");
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username !== '' && strlen($password) >= 8) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO admins (username, password_hash) VALUES (?, ?)"
        );

        $stmt->execute([$username, $hash]);

        exit("Admin account created successfully! Please delete setup_admin.php for security.");
    } else {
        $message = "Enter a username and password of at least 8 characters.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Admin</title>
</head>
<body>
    <h2>Create Admin Account</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <br><br>

        <input type="password" name="password"
               placeholder="Password (minimum 8 characters)"
               minlength="8" required>
        <br><br>

        <button type="submit">Create Admin</button>
    </form>
</body>
</html>
