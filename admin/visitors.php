
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
$pdo = getDB();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];

    // Check whether this visitor has uploaded photos.
    $check = $pdo->prepare("SELECT COUNT(*) FROM photos WHERE visitor_id = ?");
    $check->execute([$id]);

    if ($check->fetchColumn() > 0) {
        $message = "Cannot delete this visitor because photos are linked to their account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM visitors WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Visitor deleted successfully.";
    }
}

$visitors = $pdo->query(
    "SELECT id, name, email, visit_count, created_at, last_visit_at
     FROM visitors
     ORDER BY created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Visitors</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            padding: 30px;
        }
        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #263b5e;
            color: white;
        }
        button {
            background: #d93636;
            color: white;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<h1>Visitor Management</h1>

<a href="dashboard.php">Back to Dashboard</a>

<p><?php echo htmlspecialchars($message); ?></p>

<table>
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Visit Count</th>
        <th>Registered</th>
        <th>Action</th>
    </tr>

    <?php foreach ($visitors as $visitor): ?>
    <tr>
        <td><?php echo (int)$visitor['id']; ?></td>
        <td><?php echo htmlspecialchars($visitor['name']); ?></td>
        <td><?php echo htmlspecialchars($visitor['email']); ?></td>
        <td><?php echo (int)$visitor['visit_count']; ?></td>
        <td><?php echo htmlspecialchars($visitor['created_at']); ?></td>
        <td>
            <form method="POST" onsubmit="return confirm('Delete this visitor?');">
                <input type="hidden" name="delete_id"
                       value="<?php echo (int)$visitor['id']; ?>">
                <button type="submit">Delete</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>

</table>

</body>
</html>
