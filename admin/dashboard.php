
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
$pdo = getDB();

$visitorCount = $pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
$photoCount = $pdo->query("SELECT COUNT(*) FROM photos")->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            padding: 30px;
        }
        .container {
            max-width: 850px;
            margin: auto;
        }
        .card {
            display: inline-block;
            background: white;
            padding: 25px;
            margin: 10px;
            width: 200px;
            border-radius: 10px;
        }
        a {
            display: inline-block;
            margin: 12px;
            color: #0756b3;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Admin Dashboard</h1>

    <h3>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h3>

    <div class="card">
        <h2><?php echo $visitorCount; ?></h2>
        <p>Total Visitors</p>
    </div>

    <div class="card">
        <h2><?php echo $photoCount; ?></h2>
        <p>Total Photos</p>
    </div>

    <h2>Manage Website</h2>

    <a href="visitors.php">Manage Visitors</a>
    <a href="photos.php">Manage Photos</a>
    <a href="settings.php">Settings</a>
    <a href="logout.php">Logout</a>
</div>

</body>
</html>
