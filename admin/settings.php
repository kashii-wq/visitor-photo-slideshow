
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$pdo = getDB();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $interval = (int) $_POST['slideshow_interval'];

    if ($interval >= 2 && $interval <= 30) {
        $stmt = $pdo->prepare(
            "UPDATE settings SET setting_value = ?
             WHERE setting_key = 'slideshow_interval'"
        );
        $stmt->execute([(string)$interval]);
        $message = "Settings saved successfully!";
    } else {
        $message = "Please enter a value between 2 and 30.";
    }
}

$stmt = $pdo->prepare(
    "SELECT setting_value FROM settings
     WHERE setting_key = 'slideshow_interval' LIMIT 1"
);
$stmt->execute();
$current = $stmt->fetchColumn();

if ($current === false) {
    $current = '4';
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Settings</title>
</head>
<body>
    <h1>Visitor Photo Slideshow - Settings</h1>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST">
        <label>Slideshow Interval (seconds):</label>

        <input type="number"
               name="slideshow_interval"
               min="2"
               max="30"
               value="<?php echo htmlspecialchars((string)$current); ?>"
               required>

        <button type="submit">Save Settings</button>
    </form>

    <p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
