
<?php
session_start();

require_once __DIR__ . '/config/database.php';

$pdo = getDB();

$stmt = $pdo->query(
    "SELECT stored_name, original_name
     FROM photos
     WHERE consent_public = 1
     AND status = 'active'
     ORDER BY uploaded_at DESC"
);

$photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Photo Slideshow</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #17172e;
            color: white;
            text-align: center;
            padding: 30px;
        }

        h1 {
            color: #a99cff;
        }

        .slideshow {
            max-width: 800px;
            margin: 30px auto;
        }

        .slideshow img {
            width: 100%;
            max-height: 500px;
            object-fit: contain;
            border-radius: 15px;
            background: #252545;
        }

        button {
            background: #6554dc;
            color: white;
            border: none;
            padding: 12px 25px;
            margin: 15px 8px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #4939b5;
        }

        .empty {
            margin-top: 50px;
            color: #ddd;
        }
    </style>
</head>

<body>

<h1>Visitor Photo Slideshow</h1>
<p>Memories Shared by Our Visitors</p>

<?php if (count($photos) > 0): ?>

<div class="slideshow">

    <img id="slide"
         src="uploads/<?= htmlspecialchars($photos[0]['stored_name'], ENT_QUOTES, 'UTF-8') ?>"
         alt="Visitor photo">

    <div>
        <button onclick="previousSlide()">Previous</button>
        <button onclick="nextSlide()">Next</button>
    </div>

    <p id="counter"></p>

</div>

<script>
const photos = <?= json_encode(
    array_map(
        fn($photo) => 'uploads/' . $photo['stored_name'],
        $photos
    ),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;

let current = 0;

function showSlide() {
    document.getElementById('slide').src = photos[current];

    document.getElementById('counter').textContent =
        'Photo ' + (current + 1) + ' of ' + photos.length;
}

function nextSlide() {
    current = (current + 1) % photos.length;
    showSlide();
}

function previousSlide() {
    current = (current - 1 + photos.length) % photos.length;
    showSlide();
}

showSlide();

setInterval(nextSlide, 4000);
</script>

<?php else: ?>

<p class="empty">
    No approved public photos are available yet.
</p>

<?php endif; ?>

</body>
</html>
