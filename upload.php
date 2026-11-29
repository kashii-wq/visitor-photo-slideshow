<?php

session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['visitor_id'])) {
    header('Location: index.php');
    exit;
}

$pdo = getDB();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please select a photo to upload.';
    } else {

        $file = $_FILES['photo'];
        $maxSize = 5 * 1024 * 1024;

        if ($file['size'] > $maxSize) {
            $error = 'Photo must be smaller than 5 MB.';
        } else {

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
                $error = 'Only JPG, PNG and WEBP photos are allowed.';
            } else {

                $uploadDir = __DIR__ . '/uploads/';

                if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                    $error = 'Uploads folder is missing or not writable.';
                } else {

                    $originalName = basename($file['name']);
                    $storedName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                    $destination = $uploadDir . $storedName;

                    if (move_uploaded_file($file['tmp_name'], $destination)) {

                        try {
                            $stmt = $pdo->prepare(
                                "INSERT INTO photos
                                (visitor_id, original_name, stored_name,
                                mime_type, file_size, consent_public)
                                VALUES (?, ?, ?, ?, ?, ?)"
                            );

                            $stmt->execute([
                                $_SESSION['visitor_id'],
                                $originalName,
                                $storedName,
                                $mime,
                                $file['size'],
                                isset($_POST['consent_public']) ? 1 : 0
                            ]);

                            $message = 'Photo uploaded successfully!';

                        } catch (PDOException $e) {
                            if (file_exists($destination)) {
                                unlink($destination);
                            }
                            $error = 'Could not save photo information in database.';
                        }

                    } else {
                        $error = 'Photo upload failed. Please try again.';
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Photos</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eef1ff;
            margin: 0;
            padding: 40px 15px;
        }

        .container {
            max-width: 500px;
            margin: auto;
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            text-align: center;
        }

        h1 {
            color: #4034cc;
        }

        input[type=file] {
            width: 100%;
            margin: 25px 0;
        }

        button {
            background: #4034cc;
            color: white;
            padding: 15px;
            width: 100%;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #3025a5;
        }

        .success {
            color: green;
            margin: 15px;
        }

        .error {
            color: red;
            margin: 15px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Upload Your Photos</h1>

    <p>Share your memorable moments with us!</p>

    <?php if ($message): ?>
        <p class="success">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="file"
               name="photo"
               accept="image/jpeg,image/png,image/webp"
               required>

        <p>
            <label>
                <input type="checkbox" name="consent_public" value="1">
                I agree to allow this photo to appear in the public slideshow.
            </label>
        </p>

        <button type="submit">Upload Photo</button>

    </form>

</div>

</body>
</html>
