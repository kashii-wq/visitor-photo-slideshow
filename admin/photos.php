
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
$pdo = getDB();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {

    $visitorId = (int)($_POST['visitor_id'] ?? 0);
    $file = $_FILES['photo'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = "Photo upload failed.";
    } elseif ($visitorId <= 0) {
        $message = "Please select a visitor.";
    } else {
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $mime = mime_content_type($file['tmp_name']);

        if (!isset($allowed[$mime])) {
            $message = "Only JPG, PNG and WEBP images are allowed.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $message = "Maximum file size is 5 MB.";
        } else {
            $check = $pdo->prepare("SELECT id FROM visitors WHERE id = ?");
            $check->execute([$visitorId]);

            if (!$check->fetch()) {
                $message = "Invalid visitor selected.";
            } else {
                $folder = __DIR__ . '/../uploads/';

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $storedName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $path = $folder . $storedName;

                if (move_uploaded_file($file['tmp_name'], $path)) {
                    $stmt = $pdo->prepare(
                        "INSERT INTO photos
                        (visitor_id, original_name, stored_name, mime_type, file_size, consent_public, status)
                        VALUES (?, ?, ?, ?, ?, 1, 'active')"
                    );

                    $stmt->execute([
                        $visitorId,
                        basename($file['name']),
                        $storedName,
                        $mime,
                        $file['size']
                    ]);

                    $message = "Photo uploaded successfully!";
                } else {
                    $message = "Could not save uploaded photo.";
                }
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = $pdo->prepare("SELECT stored_name FROM photos WHERE id = ?");
    $stmt->execute([$id]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($photo) {
        $pdo->prepare("DELETE FROM photos WHERE id = ?")->execute([$id]);

        $path = __DIR__ . '/../uploads/' . $photo['stored_name'];

        if (is_file($path)) {
            unlink($path);
        }

        header("Location: photos.php");
        exit;
    }
}

$visitors = $pdo->query("SELECT id, name FROM visitors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$photos = $pdo->query(
    "SELECT p.*, v.name AS visitor_name
     FROM photos p
     JOIN visitors v ON p.visitor_id = v.id
     ORDER BY p.uploaded_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Photos</title>
</head>
<body>
<h1>Photo Management</h1>
<a href="dashboard.php">Back to Dashboard</a>

<p><?php echo htmlspecialchars($message); ?></p>

<h2>Upload Photo</h2>

<form method="POST" enctype="multipart/form-data">
    <label>Select Visitor:</label>
    <select name="visitor_id" required>
        <option value="">Choose visitor</option>
        <?php foreach ($visitors as $visitor): ?>
            <option value="<?php echo $visitor['id']; ?>">
                <?php echo htmlspecialchars($visitor['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <br><br>

    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
    <br><br>

    <button type="submit">Upload Photo</button>
</form>

<h2>Uploaded Photos</h2>

<?php foreach ($photos as $photo): ?>
    <div style="margin:20px 0;">
        <img src="../uploads/<?php echo rawurlencode($photo['stored_name']); ?>"
             width="150" alt="Uploaded photo">

        <p>Visitor: <?php echo htmlspecialchars($photo['visitor_name']); ?></p>

        <a href="?delete=<?php echo (int)$photo['id']; ?>"
           onclick="return confirm('Delete this photo?')">Delete</a>
    </div>
<?php endforeach; ?>

</body>
</html>
