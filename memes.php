
<?php
session_start();

$email = $password = "";

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "social_media";

$connection = new mysqli($servername,$username,$password , $dbname);



if ($connection->connect_error) {
    error_log("Database connection: " . $connection->connect_error);
    die("Unable to connect to the database.");
}

$connection->set_charset("utf8mb4");

/* =====================================================
   AUTHENTICATION
===================================================== */

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$currentUserId = (int)$_SESSION['id'];

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function imagePath($file) {
    return !empty($file)
        ? 'image/' . rawurlencode(basename($file))
        : '';
}

function jsonResponse($success, $message = '', $extra = []) {
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));

    exit;
}

/* =====================================================
   GET CURRENT USER AND ADMIN PERMISSION
===================================================== */

$stmt = $connection->prepare(
    "SELECT id, first_name, last_name, picturepr,
            verified, memes_admin, role
     FROM user_details
     WHERE id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $currentUserId);
$stmt->execute();

$currentUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$currentUser) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$isMemesAdmin = ((int)$currentUser['memes_admin'] === 1);

/* CSRF TOKEN */

if (empty($_SESSION['memes_csrf'])) {
    $_SESSION['memes_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['memes_csrf'];

/* =====================================================
   AJAX REQUESTS
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['memes_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        jsonResponse(false, "Invalid security token. Refresh the page.");
    }

    /* =============================================
       CREATE MEME - ADMIN ONLY
    ============================================= */

    if (isset($_POST['create_post_ajax'])) {

        if (!$isMemesAdmin) {
            http_response_code(403);
            jsonResponse(false, "You are not allowed to publish memes.");
        }

        $text = trim($_POST['text'] ?? '');
        $picture = '';

        if (!empty($_FILES['file']['name'])) {

            if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                jsonResponse(false, "Image upload failed.");
            }

            if ($_FILES['file']['size'] > 8 * 1024 * 1024) {
                jsonResponse(false, "Image must be below 8MB.");
            }

            $tmp = $_FILES['file']['tmp_name'];

            $mime = mime_content_type($tmp);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime]) || !getimagesize($tmp)) {
                jsonResponse(false, "Only JPG, PNG, GIF and WEBP images are allowed.");
            }

            $directory = __DIR__ . '/image/';

            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $picture = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

            if (!move_uploaded_file($tmp, $directory . $picture)) {
                jsonResponse(false, "Could not save your image.");
            }
        }

        if ($text === '' && $picture === '') {
            jsonResponse(false, "Write something or upload an image.");
        }

        $insert = $connection->prepare(
            "INSERT INTO memes (text, picture, uploader_id)
             VALUES (?, ?, ?)"
        );

        if (!$insert) {
            jsonResponse(false, "Could not prepare your post.");
        }

        $insert->bind_param("ssi", $text, $picture, $currentUserId);

        if (!$insert->execute()) {
            if ($picture && is_file(__DIR__ . '/image/' . $picture)) {
                unlink(__DIR__ . '/image/' . $picture);
            }

            $insert->close();
            jsonResponse(false, "Your meme could not be published.");
        }

        $postId = (int)$insert->insert_id;
        $insert->close();

        jsonResponse(true, "Meme published successfully.", [
            'post_id' => $postId
        ]);
    }

    /* =============================================
       LIKE / UNLIKE
    ============================================= */

    if (isset($_POST['toggle_like_ajax'])) {

        $postId = (int)($_POST['post_id'] ?? 0);

        $checkPost = $connection->prepare(
            "SELECT uploader_id FROM memes WHERE id = ?"
        );

        $checkPost->bind_param("i", $postId);
        $checkPost->execute();

        $postOwner = $checkPost->get_result()->fetch_assoc();
        $checkPost->close();

        if (!$postOwner) {
            jsonResponse(false, "Meme not found.");
        }

        $check = $connection->prepare(
            "SELECT 1 FROM likes
             WHERE user_id = ? AND post_id = ? LIMIT 1"
        );

        $check->bind_param("ii", $currentUserId, $postId);
        $check->execute();

        $liked = $check->get_result()->num_rows > 0;
        $check->close();

        if ($liked) {

            $change = $connection->prepare(
                "DELETE FROM likes
                 WHERE user_id = ? AND post_id = ?"
            );

            $change->bind_param("ii", $currentUserId, $postId);
            $change->execute();
            $change->close();

            $liked = false;

        } else {

            $change = $connection->prepare(
                "INSERT IGNORE INTO likes (user_id, post_id)
                 VALUES (?, ?)"
            );

            $change->bind_param("ii", $currentUserId, $postId);
            $change->execute();

            $inserted = $change->affected_rows > 0;
            $change->close();

            $liked = true;

            if ($inserted && (int)$postOwner['uploader_id'] !== $currentUserId) {

                $ownerId = (int)$postOwner['uploader_id'];

                $notice = $connection->prepare(
                    "INSERT INTO notification
                     (post_id, user_id, my_id, `date`)
                     VALUES (?, ?, ?, NOW())"
                );

                if ($notice) {
                    $notice->bind_param(
                        "iii",
                        $postId,
                        $currentUserId,
                        $ownerId
                    );

                    $notice->execute();
                    $notice->close();
                }
            }
        }

        $count = $connection->prepare(
            "SELECT COUNT(*) AS total FROM likes WHERE post_id = ?"
        );

        $count->bind_param("i", $postId);
        $count->execute();

        $total = (int)$count->get_result()->fetch_assoc()['total'];
        $count->close();

        jsonResponse(true, "", [
            'liked' => $liked,
            'count' => $total
        ]);
    }

    /* =============================================
       ADD COMMENT
    ============================================= */

    if (isset($_POST['add_comment_ajax'])) {

        $postId = (int)($_POST['post_id'] ?? 0);
        $comment = trim($_POST['comment_text'] ?? '');

        if ($postId <= 0 || $comment === '' || mb_strlen($comment) > 2000) {
            jsonResponse(false, "Enter a valid comment.");
        }

        $checkPost = $connection->prepare(
            "SELECT uploader_id FROM memes WHERE id = ? LIMIT 1"
        );

        $checkPost->bind_param("i", $postId);
        $checkPost->execute();

        $postOwner = $checkPost->get_result()->fetch_assoc();
        $checkPost->close();

        if (!$postOwner) {
            jsonResponse(false, "Meme no longer exists.");
        }

        $insert = $connection->prepare(
            "INSERT INTO `comment`
             (post_id, user_id, coment, `date`)
             VALUES (?, ?, ?, NOW())"
        );

        if (!$insert) {
            jsonResponse(false, "Check your comment table structure.");
        }

        $insert->bind_param("iis", $postId, $currentUserId, $comment);

        if (!$insert->execute()) {
            $insert->close();
            jsonResponse(false, "Comment could not be saved.");
        }

        $insert->close();

        $ownerId = (int)$postOwner['uploader_id'];

        if ($ownerId !== $currentUserId) {

            $notice = $connection->prepare(
                "INSERT INTO notification
                 (post_id, user_id, my_id, `date`)
                 VALUES (?, ?, ?, NOW())"
            );

            if ($notice) {
                $notice->bind_param(
                    "iii",
                    $postId,
                    $currentUserId,
                    $ownerId
                );

                $notice->execute();
                $notice->close();
            }
        }

        $count = $connection->prepare(
            "SELECT COUNT(*) AS total
             FROM `comment` WHERE post_id = ?"
        );

        $count->bind_param("i", $postId);
        $count->execute();

        $total = (int)$count->get_result()->fetch_assoc()['total'];
        $count->close();

        jsonResponse(true, "Comment added.", [
            'count' => $total,
            'name' => trim(
                $currentUser['first_name'] . ' ' .
                $currentUser['last_name']
            ),
            'text' => $comment
        ]);
    }

    /* =============================================
       DELETE OWN MEME
    ============================================= */

    if (isset($_POST['delete_post_ajax'])) {

        $postId = (int)($_POST['post_id'] ?? 0);

        $find = $connection->prepare(
            "SELECT picture FROM memes
             WHERE id = ? AND uploader_id = ?
             LIMIT 1"
        );

        $find->bind_param("ii", $postId, $currentUserId);
        $find->execute();

        $owned = $find->get_result()->fetch_assoc();
        $find->close();

        if (!$owned) {
            jsonResponse(false, "You cannot delete this meme.");
        }

        $connection->begin_transaction();

        try {

            foreach ([
                "DELETE FROM likes WHERE post_id = ?",
                "DELETE FROM `comment` WHERE post_id = ?"
            ] as $sql) {

                $delete = $connection->prepare($sql);
                $delete->bind_param("i", $postId);
                $delete->execute();
                $delete->close();
            }

            $deletePost = $connection->prepare(
                "DELETE FROM memes
                 WHERE id = ? AND uploader_id = ?"
            );

            $deletePost->bind_param("ii", $postId, $currentUserId);
            $deletePost->execute();
            $deletePost->close();

            $connection->commit();

            if (!empty($owned['picture'])) {
                $file = __DIR__ . '/image/' . basename($owned['picture']);

                if (is_file($file)) {
                    unlink($file);
                }
            }

            jsonResponse(true, "Meme deleted.");

        } catch (Throwable $e) {

            $connection->rollback();
            error_log("Meme deletion: " . $e->getMessage());

            jsonResponse(false, "Could not delete this meme.");
        }
    }
}

/* =====================================================
   FETCH MEMES FROM THE MEMES TABLE
===================================================== */

$postsStmt = $connection->prepare(
    "SELECT
        p.id,
        p.text,
        p.picture,
        p.date,
        p.uploader_id,

        u.first_name,
        u.last_name,
        u.picturepr,
        u.verified,
        u.memes_admin,

        (SELECT COUNT(*)
         FROM likes l
         WHERE l.post_id = p.id) AS like_count,

        (SELECT COUNT(*)
         FROM likes l
         WHERE l.post_id = p.id
         AND l.user_id = ?) AS is_liked,

        (SELECT COUNT(*)
         FROM `comment` c
         WHERE c.post_id = p.id) AS comment_count

     FROM memes p

     INNER JOIN user_details u
        ON u.id = p.uploader_id

     ORDER BY RAND()"
);

$postsStmt->bind_param("i", $currentUserId);
$postsStmt->execute();

$posts = $postsStmt->get_result();

$fullName = trim(
    $currentUser['first_name'] . ' ' .
    $currentUser['last_name']
);

$avatar = imagePath($currentUser['picturepr']);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Memes Spark | Vlast</title>

<link rel="stylesheet"
 href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap"
 rel="stylesheet">
<script>theme.js</script>
<script>
window.MEMES_CSRF = <?php echo json_encode($csrf); ?>;
</script>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --black: #111;
    --muted: #888;
    --background: #f3f5f7;
    --surface: #fff;
    --border: #ededed;
    --soft: #f2f3f5;
}

body {
    font-family: 'Poppins', sans-serif;
    background: var(--background);
    color: var(--black);
    padding-top: 75px;
    padding-bottom: 80px;
}

button, input, textarea {
    font: inherit;
}

button {
    cursor: pointer;
}

a {
    color: inherit;
    text-decoration: none;
}

/* =================================
   BIRD INTRO
================================= */

.intro {
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: #fff;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    transition: opacity .8s ease, visibility .8s ease;
}

.intro.finished {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}

.intro-content {
    text-align: center;
    position: relative;
    z-index: 3;
}

.intro-content small {
    letter-spacing: 6px;
    font-size: 9px;
    color: #888;
}

.intro-content h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(48px, 9vw, 100px);
    letter-spacing: -5px;
    margin: 8px 0;
}

.intro-content p {
    font-size: 11px;
    letter-spacing: 4px;
    color: #777;
}

.intro-line {
    height: 2px;
    width: 0;
    background: #111;
    margin: 23px auto;
    animation: introLine 1.2s ease forwards;
}

@keyframes introLine {
    to { width: 90px; }
}

.bird {
    position: absolute;
    width: 54px;
    height: 35px;
    fill: none;
    stroke: #111;
    stroke-width: 3;
    stroke-linecap: round;
    animation: birdFlight 5s linear forwards;
}

.bird.one {
    top: 24%;
    left: -100px;
    animation-delay: .1s;
}

.bird.two {
    top: 36%;
    left: -150px;
    animation-delay: .6s;
    transform: scale(.7);
}

.bird.three {
    top: 16%;
    left: -120px;
    animation-delay: 1s;
    transform: scale(1.2);
}

.bird.four {
    top: 65%;
    left: -100px;
    animation-delay: .4s;
    transform: scale(.8);
}

.bird.five {
    top: 52%;
    left: -150px;
    animation-delay: 1.3s;
    transform: scale(.6);
}

@keyframes birdFlight {
    0% {
        left: -100px;
        opacity: 0;
    }
    10% { opacity: 1; }
    50% { transform: translateY(-40px) rotate(5deg); }
    100% {
        left: 110%;
        opacity: 0;
    }
}

/* =================================
   HEADER
================================= */

header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: #fff;
    border-bottom: 1px solid var(--border);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 5%;
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    font-weight: 800;
}

.logo span {
    font-family: 'Poppins', sans-serif;
    font-size: 9px;
    letter-spacing: 3px;
    display: block;
    color: #999;
}

.header-search {
    width: min(320px, 45vw);
}

.header-search input {
    width: 100%;
    border: 1px solid var(--border);
    border-radius: 30px;
    padding: 11px 16px;
    outline: none;
    background: #f6f6f6;
    font-size: 11px;
}

/* =================================
   PAGE LAYOUT
================================= */

.page {
    width: min(1400px, 96%);
    margin: 20px auto;
    display: grid;
    grid-template-columns: 225px minmax(0, 680px) 260px;
    gap: 23px;
    align-items: start;
}

.sidebar {
    position: sticky;
    top: 90px;
}

.sidebar-card {
    background: #fff;
    padding: 20px;
    border-radius: 15px;
    margin-bottom: 15px;
    box-shadow: 0 3px 15px rgba(0,0,0,.025);
}

.profile-card {
    text-align: center;
}

.profile-card img {
    width: 68px;
    height: 68px;
    object-fit: cover;
    border-radius: 50%;
    margin-bottom: 10px;
}

.profile-card h3 {
    font-size: 13px;
}

.profile-card p {
    font-size: 9px;
    color: #999;
    margin-top: 4px;
}

.side-menu {
    display: grid;
    gap: 6px;
}

.side-menu a {
    display: flex;
    gap: 12px;
    align-items: center;
    padding: 12px;
    border-radius: 9px;
    font-size: 11px;
    color: #777;
}

.side-menu a.active,
.side-menu a:hover {
    background: #f1f1f1;
    color: #111;
}

.side-menu i {
    width: 18px;
}

/* =================================
   FEED INTRO
================================= */

.feed-heading {
    margin-bottom: 18px;
}

.feed-heading small {
    color: #999;
    font-size: 9px;
    letter-spacing: 3px;
}

.feed-heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 35px;
    letter-spacing: -1px;
}

.feed-heading p {
    color: #888;
    font-size: 11px;
    margin-top: 5px;
}

/* =================================
   ADMIN COMPOSER
================================= */

.create-post {
    background: #fff;
    border: 1px solid var(--border);
    padding: 20px;
    border-radius: 16px;
    margin-bottom: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,.025);
}

.create-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.create-heading strong {
    font-size: 13px;
}

.create-heading small {
    font-size: 9px;
    color: #999;
}

.create-post textarea {
    width: 100%;
    min-height: 105px;
    resize: vertical;
    border: 0;
    outline: none;
    background: #f6f6f6;
    border-radius: 12px;
    padding: 15px;
    font-size: 12px;
}

.upload-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 14px;
}

.upload-label {
    cursor: pointer;
    font-size: 11px;
    color: #666;
}

.upload-label i {
    margin-right: 6px;
}

.publish-button {
    border: 0;
    background: #111;
    color: white;
    padding: 11px 24px;
    border-radius: 8px;
    font-size: 10px;
    font-weight: 600;
}

.publish-button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.selected-image {
    font-size: 10px;
    color: #777;
    margin-top: 9px;
    overflow-wrap: anywhere;
}

.create-error {
    color: #d33;
    font-size: 10px;
    margin-top: 10px;
}

/* =================================
   MEME POSTS
================================= */

.post {
    background: #fff;
    padding: 20px;
    border-radius: 15px;
    margin-bottom: 18px;
    box-shadow: 0 3px 15px rgba(0,0,0,.03);
    scroll-margin-top: 90px;
}

.post-header {
    display: flex;
    align-items: center;
    gap: 11px;
    margin-bottom: 15px;
}

.post-header img,
.post-avatar {
    width: 43px;
    height: 43px;
    object-fit: cover;
    border-radius: 50%;
    background: #eee;
}

.post-user {
    flex: 1;
    min-width: 0;
}

.post-user strong {
    display: block;
    font-size: 11px;
}

.post-user small {
    display: block;
    font-size: 9px;
    color: #999;
    margin-top: 4px;
}

.admin-badge {
    font-size: 8px;
    background: #111;
    color: white;
    padding: 3px 6px;
    border-radius: 4px;
    margin-left: 5px;
}

.verified {
    color: #1689e8;
}

.post-text {
    font-size: 12px;
    line-height: 1.8;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    margin-bottom: 13px;
}

.post-image {
    width: 100%;
    max-height: 650px;
    object-fit: contain;
    background: #f5f5f5;
    border-radius: 11px;
    display: block;
    margin-bottom: 14px;
}

.post-actions {
    display: flex;
    align-items: center;
    gap: 24px;
    border-top: 1px solid #eee;
    padding-top: 14px;
}

.post-actions button {
    border: 0;
    background: transparent;
    color: #888;
    font-size: 11px;
    display: flex;
    align-items: center;
    gap: 7px;
}

.post-actions button:hover {
    color: #111;
}

.like-button.liked {
    color: #e63946;
}

.delete-button {
    margin-left: auto;
}

.comment-section {
    display: none;
    border-top: 1px solid #eee;
    margin-top: 15px;
    padding-top: 15px;
}

.comment-section.show {
    display: block;
}

.comment-list {
    display: grid;
    gap: 10px;
    margin-bottom: 12px;
}

.comment-item {
    background: #f5f5f5;
    padding: 10px;
    border-radius: 9px;
    font-size: 10px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.comment-item strong {
    display: block;
    margin-bottom: 3px;
}

.comment-form {
    display: flex;
    gap: 8px;
}

.comment-form input {
    flex: 1;
    min-width: 0;
    border: 1px solid #eee;
    border-radius: 25px;
    padding: 10px 13px;
    font-size: 10px;
    outline: none;
}

.comment-form button {
    border: 0;
    background: #111;
    color: white;
    padding: 9px 15px;
    border-radius: 25px;
    font-size: 10px;
}

.comment-error {
    color: #d33;
    font-size: 10px;
    margin-top: 8px;
}

.empty-feed {
    background: #fff;
    padding: 50px 20px;
    border-radius: 15px;
    text-align: center;
}

.empty-feed i {
    font-size: 30px;
    color: #bbb;
    margin-bottom: 12px;
}

.empty-feed p {
    font-size: 12px;
    color: #888;
}

/* =================================
   RIGHT SIDEBAR
================================= */

.right-card h3 {
    font-size: 12px;
    margin-bottom: 10px;
}

.right-card p {
    font-size: 10px;
    color: #888;
    line-height: 1.8;
}

/* =================================
   BOTTOM NAV
================================= */

.bottom-nav {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 65px;
    background: #fff;
    border-top: 1px solid #eee;
    z-index: 1000;
    align-items: center;
    justify-content: space-around;
}

.bottom-nav a {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    font-size: 9px;
    color: #888;
}

.bottom-nav i {
    font-size: 17px;
}

.bottom-nav a.active {
    color: #111;
}

/* =================================
   RESPONSIVE
================================= */

@media(max-width:1100px) {
    .page {
        grid-template-columns: 200px minmax(0,1fr);
    }

    .right-sidebar {
        display: none;
    }
}

@media(max-width:700px) {
    body {
        padding-top: 65px;
        padding-bottom: 75px;
    }

    header {
        height: 60px;
        padding: 0 15px;
    }

    .logo {
        font-size: 24px;
    }

    .logo span {
        font-size: 7px;
    }

    .page {
        display: block;
        width: 95%;
        margin-top: 13px;
    }

    .left-sidebar {
        display: none;
    }

    .bottom-nav {
        display: flex;
    }

    .post,
    .create-post {
        padding: 15px;
        border-radius: 12px;
    }

    .feed-heading h1 {
        font-size: 29px;
    }

    .post-image {
        max-height: 480px;
    }

    .post-actions {
        gap: 17px;
    }
}

@media(prefers-reduced-motion:reduce) {
    *, *::before, *::after {
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
    }
}

</style>

</head>

<body>

<!-- WELCOME INTRO -->

<div class="intro" id="welcomeIntro">

    <svg class="bird one" viewBox="0 0 60 40">
        <path d="M2 20 Q15 2 29 20 Q44 2 58 20"/>
    </svg>

    <svg class="bird two" viewBox="0 0 60 40">
        <path d="M2 20 Q15 2 29 20 Q44 2 58 20"/>
    </svg>

    <svg class="bird three" viewBox="0 0 60 40">
        <path d="M2 20 Q15 2 29 20 Q44 2 58 20"/>
    </svg>

    <svg class="bird four" viewBox="0 0 60 40">
        <path d="M2 20 Q15 2 29 20 Q44 2 58 20"/>
    </svg>

    <svg class="bird five" viewBox="0 0 60 40">
        <path d="M2 20 Q15 2 29 20 Q44 2 58 20"/>
    </svg>
     <svg class="bird five" viewBox="0 0 60 40">
        <path d="M2 20 Q15 2 29 20 Q44 2 58 20"/>
    </svg>
     <svg class="bird five" viewBox="0 0 60 40">
        <path d="M2 20 Q15 2 29 20 Q44 2 58 20"/>
    </svg>
  

    <div class="intro-content">
        <small>VLAST PRESENTS</small>
        <h1>Memes Spark</h1>
        <p>THE INTERNET HAS A SENSE OF HUMOUR.</p>
        <div class="intro-line"></div>
    </div>

</div>

<!-- HEADER -->

<header>

    <a href="memes.php" class="logo">
        Vlast
        
    </a>

    <form class="header-search" method="GET" action="memes.php">
        <input
            type="search"
            name="search"
            placeholder="Search memes..."
            value="<?php echo h($_GET['search'] ?? ''); ?>"
        >
    </form>

</header>

<!-- MAIN PAGE -->

<div class="page">

    <!-- LEFT SIDEBAR -->

    <aside class="sidebar left-sidebar">

        <div class="sidebar-card profile-card">

            <?php if ($avatar): ?>
                <img src="<?php echo h($avatar); ?>" alt="Profile">
            <?php else: ?>
                <i class="fa-solid fa-circle-user"
                   style="font-size:65px;color:#aaa;"></i>
            <?php endif; ?>

            <h3><?php echo h($fullName); ?></h3>

            <p>
                <?php echo $isMemesAdmin
                    ? 'Memes Administrator'
                    : 'Vlast Member'; ?>
            </p>

        </div>

        <div class="sidebar-card">

            <nav class="side-menu">

                <a href="home.php">
                    <i class="fa-solid fa-house"></i>
                    Home
                </a>
                     <a href="user_profile.php?id=<?php echo $currentUserId; ?>">
                    <i class="fa-solid fa-user"></i>
                    My Profile
                </a>

              
                <a href="messages.php">
                    <i class="fa-solid fa-envelope"></i>
                    Messages
                </a>

                <a href="notification.php">
                    <i class="fa-solid fa-bell"></i>
                    Notifications
                </a>
  <a href="memes.php" class="active">
                    <i class="fa-solid fa-bolt"></i>
                    Memes Spark
                </a>

           

                <a href="settings.php">
                    <i class="fa-solid fa-gear"></i>
                    Settings
                </a>

                <a href="login.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>

            </nav>

        </div>

    </aside>

    <!-- MAIN FEED -->

    <main class="feed">

        <div class="feed-heading">
            <small>WELCOME TO</small>
            <h1>Memes Spark.</h1>
            <p>Your daily dose of humour, creativity and entertainment.</p>
        </div>

        <!-- ONLY MEMES ADMINS CAN SEE THIS -->

        <?php if ($isMemesAdmin): ?>

            <section class="create-post">

                <div class="create-heading">
                    <strong>Create a meme post</strong>
                    <small>MEMES ADMIN</small>
                </div>

                <form id="createPostForm" enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token"
                           value="<?php echo h($csrf); ?>">

                    <textarea
                        name="text"
                        placeholder="What's happening? Share something funny..."
                    ></textarea>

                    <div class="upload-row">

                        <label class="upload-label" for="memeImage">
                            <i class="fa-regular fa-image"></i>
                            Add image
                        </label>

                        <input
                            type="file"
                            name="file"
                            id="memeImage"
                            accept="image/jpeg,image/png,image/gif,image/webp"
                            hidden
                        >

                        <button class="publish-button" type="submit">
                            Publish meme
                        </button>

                    </div>

                    <p class="selected-image" id="selectedImage"></p>
                    <p class="create-error" id="createError"></p>

                </form>

            </section>

        <?php endif; ?>

        <!-- MEMES FEED -->

        <?php

        $search = trim($_GET['search'] ?? '');

        if ($search !== '') {
            // Search meme text only.
            $searchPosts = $connection->prepare(
                "SELECT
                    p.id, p.text, p.picture, p.date, p.uploader_id,
                    u.first_name, u.last_name, u.picturepr,
                    u.verified, u.memes_admin,

                    (SELECT COUNT(*) FROM likes l
                     WHERE l.post_id = p.id) AS like_count,

                    (SELECT COUNT(*) FROM likes l
                     WHERE l.post_id = p.id
                     AND l.user_id = ?) AS is_liked,

                    (SELECT COUNT(*) FROM `comment` c
                     WHERE c.post_id = p.id) AS comment_count

                 FROM memes p
                 INNER JOIN user_details u ON u.id = p.uploader_id
                 WHERE p.text LIKE ?
                 ORDER BY p.date DESC"
            );

            $searchLike = '%' . $search . '%';

            $searchPosts->bind_param(
                "is",
                $currentUserId,
                $searchLike
            );

            $searchPosts->execute();
            $posts = $searchPosts->get_result();
        }

        ?>

        <div id="memeFeed">

        <?php if ($posts->num_rows > 0): ?>

            <?php while ($post = $posts->fetch_assoc()): ?>

                <?php
                    $postId = (int)$post['id'];
                    $ownerId = (int)$post['uploader_id'];
                    $liked = (int)$post['is_liked'] > 0;

                    $commentStmt = $connection->prepare(
                        "SELECT c.coment, c.date,
                                u.first_name, u.last_name
                         FROM `comment` c
                         INNER JOIN user_details u
                            ON u.id = c.user_id
                         WHERE c.post_id = ?
                         ORDER BY c.id ASC"
                    );

                    $commentStmt->bind_param("i", $postId);
                    $commentStmt->execute();

                    $comments = $commentStmt->get_result();
                ?>

                <article class="post" id="post-<?php echo $postId; ?>">

                    <div class="post-header">

                        <?php if (!empty($post['picturepr'])): ?>

                            <img
                                src="<?php echo h(imagePath($post['picturepr'])); ?>"
                                alt="Profile"
                            >

                        <?php else: ?>

                            <i class="fa-solid fa-circle-user post-avatar"
                               style="font-size:43px;color:#aaa;"></i>

                        <?php endif; ?>

                        <div class="post-user">

                            <strong>

                                <a href="other_users_pp.php?id=<?php echo $ownerId; ?>">
                                    <?php echo h(
                                        $post['first_name'] . ' ' .
                                        $post['last_name']
                                    ); ?>
                                </a>

                                <?php if ($post['verified']): ?>
                                    <i class="fa-solid fa-circle-check verified"></i>
                                <?php endif; ?>

                                <?php if ((int)$post['memes_admin'] === 1): ?>
                                    <span class="admin-badge">MEMES ADMIN</span>
                                <?php endif; ?>

                            </strong>

                            <small>
                                <?php echo h(date(
                                    'M j, Y • g:i A',
                                    strtotime($post['date'])
                                )); ?>
                            </small>

                        </div>

                        <?php if ($ownerId === $currentUserId): ?>

                            <button
                                type="button"
                                class="delete-button"
                                data-id="<?php echo $postId; ?>"
                                title="Delete your post"
                            >
                                <i class="fa-solid fa-trash"></i>
                            </button>

                        <?php endif; ?>

                    </div>

                    <?php if (!empty($post['text'])): ?>

                        <div class="post-text"><?php
                            echo nl2br(h($post['text']));
                        ?></div>

                    <?php endif; ?>

                    <?php if (!empty($post['picture'])): ?>

                        <img
                            class="post-image"
                            src="<?php echo h(imagePath($post['picture'])); ?>"
                            alt="Meme"
                            loading="lazy"
                        >

                    <?php endif; ?>

                    <!-- ENGAGEMENT -->

                    <div class="post-actions">

                        <button
                            type="button"
                            class="like-button <?php echo $liked ? 'liked' : ''; ?>"
                            data-id="<?php echo $postId; ?>"
                        >

                            <i class="<?php echo $liked
                                ? 'fa-solid'
                                : 'fa-regular'; ?> fa-heart"></i>

                            <span><?php echo (int)$post['like_count']; ?></span>

                        </button>

                        <button
                            type="button"
                            class="comment-toggle"
                        >
                            <i class="fa-regular fa-comment"></i>
                            <span class="comment-count">
                                <?php echo (int)$post['comment_count']; ?>
                            </span>
                        </button>

                        <button
                            type="button"
                            class="share-button"
                            data-id="<?php echo $postId; ?>"
                        >
                            <i class="fa-solid fa-share-nodes"></i>
                            Share
                        </button>

                    </div>

                    <!-- COMMENTS -->

                    <div class="comment-section">

                        <div class="comment-list">

                            <?php if ($comments->num_rows > 0): ?>

                                <?php while ($comment = $comments->fetch_assoc()): ?>

                                    <div class="comment-item">

                                        <strong>
                                            <?php echo h(
                                                $comment['first_name'] . ' ' .
                                                $comment['last_name']
                                            ); ?>
                                        </strong>

                                        <?php echo nl2br(h($comment['coment'])); ?>

                                    </div>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <p class="no-comment">
                                    No comments yet.
                                </p>

                            <?php endif; ?>

                        </div>

                        <form class="comment-form">

                            <input type="hidden" name="post_id"
                                   value="<?php echo $postId; ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo h($csrf); ?>">

                            <input
                                type="text"
                                name="comment_text"
                                placeholder="Write something..."
                                maxlength="2000"
                                required
                            >

                            <button type="submit">Send</button>

                        </form>

                        <p class="comment-error"></p>

                    </div>

                </article>

                <?php $commentStmt->close(); ?>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty-feed">
                <i class="fa-regular fa-face-smile"></i>
                <p>No memes available yet. Check back later.</p>
            </div>

        <?php endif; ?>

        </div>

    </main>

    <!-- RIGHT SIDEBAR -->

    <aside class="sidebar right-sidebar">

        <div class="sidebar-card right-card">
            <h3>About Memes Spark</h3>

            <p>
                A place for Vlast members to discover, enjoy and
                engage with entertaining content.
            </p>
        </div>

        <div class="sidebar-card right-card">
            <h3>Community guidelines</h3>

            <p>
                Keep it entertaining. Respect other members.
                Do not share harmful or abusive content.
            </p>
        </div>

    </aside>

</div>

<!-- MOBILE NAV -->

<nav class="bottom-nav">

    <a href="home.php">
        <i class="fa-solid fa-house"></i>
        Home
    </a>

    <a href="memes.php" class="active">
        <i class="fa-solid fa-bolt"></i>
        Memes
    </a>

    <a href="messages.php">
        <i class="fa-solid fa-envelope"></i>
        Messages
    </a>

    <a href="notification.php">
        <i class="fa-solid fa-bell"></i>
        Alerts
    </a>

    <a href="user_profile.php?id=<?php echo $currentUserId; ?>">
        <i class="fa-solid fa-user"></i>
        Profile
    </a>

</nav>

<script>

/* =====================================
   WELCOME ANIMATION
===================================== */

const intro = document.getElementById('welcomeIntro');

window.addEventListener('load', () => {
    setTimeout(() => {
        intro.classList.add('finished');
    }, 3500);
});

/* =====================================
   COMMON AJAX REQUEST
===================================== */

async function sendMemesRequest(data) {

    const response = await fetch(window.location.href, {
        method: 'POST',
        body: data,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Something went wrong.');
    }

    return result;
}

/* =====================================
   IMAGE NAME
===================================== */

const memeImage = document.getElementById('memeImage');

if (memeImage) {

    memeImage.addEventListener('change', function() {

        document.getElementById('selectedImage').textContent =
            this.files.length
                ? 'Selected: ' + this.files[0].name
                : '';

    });

}

/* =====================================
   CREATE POST
===================================== */

const createForm = document.getElementById('createPostForm');

if (createForm) {

    createForm.addEventListener('submit', async function(e) {

        e.preventDefault();

        const button = createForm.querySelector('.publish-button');
        const error = document.getElementById('createError');

        const original = button.textContent;

        button.disabled = true;
        button.textContent = 'Publishing...';
        error.textContent = '';

        const data = new FormData(createForm);
        data.append('create_post_ajax', '1');

        try {

            const result = await sendMemesRequest(data);

            createForm.reset();

            document.getElementById('selectedImage').textContent = '';

            const message = document.createElement('div');
            message.className = 'empty-feed';
            message.textContent = 'Your meme has been published.';

            error.style.color = 'green';
            error.textContent = result.message;

            setTimeout(() => location.reload(), 700);

        } catch (err) {

            error.style.color = '#d33';
            error.textContent = err.message;

        } finally {

            button.disabled = false;
            button.textContent = original;

        }

    });

}

/* =====================================
   LIKE / UNLIKE
===================================== */

document.addEventListener('click', async function(e) {

    const button = e.target.closest('.like-button');

    if (!button) return;

    if (button.disabled) return;

    button.disabled = true;

    const data = new FormData();

    data.append('csrf_token', window.MEMES_CSRF);
    data.append('toggle_like_ajax', '1');
    data.append('post_id', button.dataset.id);

    try {

        const result = await sendMemesRequest(data);

        button.classList.toggle('liked', result.liked);

        const icon = button.querySelector('i');

        icon.classList.toggle('fa-solid', result.liked);
        icon.classList.toggle('fa-regular', !result.liked);

        button.querySelector('span').textContent = result.count;

    } catch (err) {

        alert(err.message);

    } finally {

        button.disabled = false;

    }

});

/* =====================================
   SHOW / HIDE COMMENTS
===================================== */

document.addEventListener('click', function(e) {

    const button = e.target.closest('.comment-toggle');

    if (!button) return;

    const post = button.closest('.post');
    const section = post.querySelector('.comment-section');

    section.classList.toggle('show');

    if (section.classList.contains('show')) {
        section.querySelector('input[name="comment_text"]').focus();
    }

});

/* =====================================
   ADD COMMENT
===================================== */

document.addEventListener('submit', async function(e) {

    const form = e.target.closest('.comment-form');

    if (!form) return;

    e.preventDefault();

    const post = form.closest('.post');
    const input = form.querySelector('[name="comment_text"]');
    const button = form.querySelector('button');
    const error = post.querySelector('.comment-error');

    if (!input.value.trim()) return;

    const data = new FormData(form);

    data.append('add_comment_ajax', '1');

    button.disabled = true;
    button.textContent = 'Sending...';

    error.textContent = '';

    try {

        const result = await sendMemesRequest(data);

        const list = post.querySelector('.comment-list');

        const empty = list.querySelector('.no-comment');

        if (empty) empty.remove();

        const item = document.createElement('div');
        item.className = 'comment-item';

        const name = document.createElement('strong');
        name.textContent = result.name;

        const content = document.createElement('span');
        content.textContent = result.text;

        item.append(name, content);
        list.appendChild(item);

        post.querySelector('.comment-count').textContent = result.count;

        input.value = '';

    } catch (err) {

        error.textContent = err.message;

    } finally {

        button.disabled = false;
        button.textContent = 'Send';

    }

});

/* =====================================
   DELETE OWN POST
===================================== */

document.addEventListener('click', async function(e) {

    const button = e.target.closest('.delete-button');

    if (!button) return;

    if (!confirm('Delete this meme permanently?')) return;

    button.disabled = true;

    const data = new FormData();

    data.append('csrf_token', window.MEMES_CSRF);
    data.append('delete_post_ajax', '1');
    data.append('post_id', button.dataset.id);

    try {

        await sendMemesRequest(data);

        const post = button.closest('.post');
        post.remove();

        const feed = document.getElementById('memeFeed');

        if (!feed.querySelector('.post')) {

            const empty = document.createElement('div');
            empty.className = 'empty-feed';
            empty.textContent = 'No memes available yet. Check back later.';

            feed.appendChild(empty);

        }

    } catch (err) {

        alert(err.message);
        button.disabled = false;

    }

});

/* =====================================
   SHARE
===================================== */

document.addEventListener('click', async function(e) {

    const button = e.target.closest('.share-button');

    if (!button) return;

    const post = button.closest('.post');

    const url = window.location.origin +
        window.location.pathname +
        '#post-' + button.dataset.id;

    const text = post.querySelector('.post-text')?.textContent ||
        'Check out this meme on Vlast!';

    try {

        if (navigator.share) {

            await navigator.share({
                title: 'Memes Spark | Vlast',
                text: text,
                url: url
            });

        } else {

            await navigator.clipboard.writeText(url);
            alert('Meme link copied.');

        }

    } catch (err) {

        if (err.name !== 'AbortError') {
            alert('Unable to share this meme.');
        }

    }

});

</script>

</body>
</html>

<?php
$postsStmt->close();
$connection->close();
?>
