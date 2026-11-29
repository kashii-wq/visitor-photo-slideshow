<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';

$pdo = getDB();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

    if ($name === '' || !$email) {
        $error = 'Please enter a valid name and email.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO visitors (name, email)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE
             name = VALUES(name),
             visit_count = visit_count + 1,
             last_visit_at = CURRENT_TIMESTAMP"
        );
        $stmt->execute([$name, $email]);

        $stmt = $pdo->prepare("SELECT id FROM visitors WHERE email = ?");
        $stmt->execute([$email]);

        $_SESSION['visitor_id'] = $stmt->fetchColumn();
        header('Location: upload.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Visitor Photo Slideshow</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #eef2ff;
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
.container {
    background: white;
    padding: 35px;
    border-radius: 15px;
    width: 340px;
    box-shadow: 0 5px 25px #0002;
    text-align: center;
}
input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    box-sizing: border-box;
}
button {
    width: 100%;
    padding: 13px;
    background: #4338ca;
    color: white;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
}
a { color: #4338ca; }
.error { color: red; }
</style>
</head>
<body>
<div class="container">
    <h1>Welcome!</h1>
    <h2>Visitor Photo Slideshow</h2>
    <p>Register your visit and share your photos.</p>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="name" placeholder="Your Name"
               maxlength="100" required>
        <input type="email" name="email" placeholder="Your Email"
               maxlength="190" required>
        <button type="submit">Continue</button>
    </form>

    <p><a href="slideshow.php">View Public Slideshow</a></p>
</div>
</body>
</html>
