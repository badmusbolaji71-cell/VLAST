<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "social_media";

$connection = new mysqli($servername, $username, $password, $dbname);

if ($connection->connect_error) {
    die("Database connection failed.");
}

$connection->set_charset("utf8mb4");

$userId = (int)$_SESSION['id'];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* LIKE AND UNLIKE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_like'])) {

    $postId = (int)($_POST['post_id'] ?? 0);

    if ($postId > 0) {

        $checkPost = $connection->prepare(
            "SELECT id FROM user_post WHERE id = ? LIMIT 1"
        );

        $checkPost->bind_param("i", $postId);
        $checkPost->execute();
        $postExists = $checkPost->get_result()->num_rows > 0;
        $checkPost->close();

        if ($postExists) {

            $checkLike = $connection->prepare(
                "SELECT post_id FROM likes
                 WHERE user_id = ? AND post_id = ?
                 LIMIT 1"
            );

            $checkLike->bind_param("ii", $userId, $postId);
            $checkLike->execute();

            $alreadyLiked = $checkLike->get_result()->num_rows > 0;
            $checkLike->close();

            if ($alreadyLiked) {

                $deleteLike = $connection->prepare(
                    "DELETE FROM likes
                     WHERE user_id = ? AND post_id = ?"
                );

                $deleteLike->bind_param("ii", $userId, $postId);
                $deleteLike->execute();
                $deleteLike->close();

            } else {

                $insertLike = $connection->prepare(
                    "INSERT INTO likes (user_id, post_id)
                     VALUES (?, ?)"
                );

                $insertLike->bind_param("ii", $userId, $postId);
                $insertLike->execute();
                $insertLike->close();

            }
        }
    }

    $returnPost = (int)($_POST['return_post'] ?? 0);

    if ($returnPost > 0) {
        header("Location: user_profile.php?view=" . $returnPost . "#posts");
    } else {
        header("Location: user_profile.php#posts");
    }

    exit;
}


/* ADD COMMENT */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {

    $postId = (int)($_POST['post_id'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($postId > 0 && $comment !== '' && strlen($comment) <= 2000) {

        $checkPost = $connection->prepare(
            "SELECT id FROM user_post WHERE id = ? LIMIT 1"
        );

        $checkPost->bind_param("i", $postId);
        $checkPost->execute();
        $exists = $checkPost->get_result()->num_rows > 0;
        $checkPost->close();

        if ($exists) {

            $addComment = $connection->prepare(
                "INSERT INTO post_comments (post_id, user_id, comment)
                 VALUES (?, ?, ?)"
            );

            $addComment->bind_param("iis", $postId, $userId, $comment);
            $addComment->execute();
            $addComment->close();
        }
    }

    header("Location: user_profile.php?view=" . $postId . "#posts");
    exit;
}


/* DELETE OWN POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post'])) {

    
if(isset($_POST['delete_post'])){
    $deletepost = mysqli_query($connection,"DELETE from user_post where post_id = '$postId'");
     $deletepost->bind_param("i", $postId);
                $deletepost->execute();
                $deletepost->close();



                $deleteLikes = $connection->prepare(
                    "DELETE FROM likes WHERE post_id = ?"
                );

                $deleteLikes->bind_param("i", $postId);
                $deleteLikes->execute();
                $deleteLikes->close();

        }
    
    }




/* GET USER */
$userQuery = $connection->prepare(
    "SELECT * FROM user_details WHERE id = ? LIMIT 1"
);

$userQuery->bind_param("i", $userId);
$userQuery->execute();

$userResult = $userQuery->get_result();
$user = $userResult->fetch_assoc();

$userQuery->close();

if (!$user) {
    die("User profile not found.");
}


/* PROFILE STATISTICS */
$postCountQuery = $connection->prepare(
    "SELECT COUNT(*) AS total
     FROM user_post
     WHERE uploader_id = ?"
);

$postCountQuery->bind_param("i", $userId);
$postCountQuery->execute();

$postCount = $postCountQuery->get_result()->fetch_assoc()['total'];

$postCountQuery->close();


$followerQuery = $connection->prepare(
    "SELECT COUNT(*) AS total
     FROM follow
     WHERE following_id = ?"
);

$followerQuery->bind_param("i", $userId);
$followerQuery->execute();

$followerCount = $followerQuery->get_result()->fetch_assoc()['total'];

$followerQuery->close();


$followingQuery = $connection->prepare(
    "SELECT COUNT(*) AS total
     FROM follow
     WHERE follower_id = ?"
);

$followingQuery->bind_param("i", $userId);
$followingQuery->execute();

$followingCount = $followingQuery->get_result()->fetch_assoc()['total'];

$followingQuery->close();


/* GET POSTS AND REAL LIKE COUNTS */
$postsQuery = $connection->prepare(
    "SELECT
        p.id,
        p.text,
        p.picture,
        p.date,

        (
            SELECT COUNT(*)
            FROM likes l
            WHERE l.post_id = p.id
        ) AS likes_count,

        (
            SELECT COUNT(*)
            FROM likes l2
            WHERE l2.post_id = p.id
            AND l2.user_id = ?
        ) AS is_liked

     FROM user_post p

     WHERE p.uploader_id = ?

     ORDER BY p.date DESC"
);

$postsQuery->bind_param("ii", $userId, $userId);
$postsQuery->execute();

$postsResult = $postsQuery->get_result();

$imagePosts = [];
$textPosts = [];

while ($post = $postsResult->fetch_assoc()) {

    if (!empty($post['picture'])) {
        $imagePosts[] = $post;
    } elseif (!empty(trim($post['text'] ?? ''))) {
        $textPosts[] = $post;
    }
}

$postsQuery->close();







$fullName = trim($user['first_name'] . " " . $user['last_name']);

$profileImage = !empty($user['picturepr'])
    ? "image/" . $user['picturepr']
    : "";

$coverImage = !empty($user['coverpic'])
    ? "image/" . $user['coverpic']
    : "";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Vlast | Profile</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link rel="preconnect" href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

<style>


* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --background: #f3f5f7;
    --surface: #ffffff;
    --accent: #171717;
    --text: #222222;
    --muted: #858585;
    --border: #e9e9e9;
    --soft: #f5f5f6;
    --sidebar: #ffffff;
    --shadow: 0 8px 30px rgba(0,0,0,.045);
    --radius: 20px;
}

html {
    scroll-behavior: smooth;
}

body {
    background: var(--background);
    color: var(--text);
    font-family: 'Poppins', sans-serif;
    padding-bottom: 0;
    transition: background .25s, color .25s;
}

button, a, input {
    font-family: inherit;
}

/* HEADER */

header {
    height: 72px;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 1000;
    background: rgba(255,255,255,.94);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 6%;
    border-bottom: 1px solid rgba(0,0,0,.055);
    box-shadow: 0 3px 20px rgba(0,0,0,.035);
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 34px;
    font-weight: 700;
    color: var(--text);
    text-decoration: none;
    letter-spacing: -1.5px;
}

.header-icons {
    display: flex;
    align-items: center;
    gap: 13px;
}

.header-icons a {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #777;
    text-decoration: none;
    font-size: 17px;
    border-radius: 13px;
    transition: .25s ease;
}

.header-icons a:hover {
    color: #111;
    background: #f1f1f1;
    transform: translateY(-2px);
}

.header-icons a.active {
    background: #171717;
    color: #fff;
}

/* PAGE */

.page {
    width: 100%;
    max-width: 1120px;
    margin: auto;
    padding: 105px 22px 65px;
}

/* PROFILE CARD */

.profile-card {
    background: var(--surface);
    border-radius: 23px;
    overflow: hidden;
    border: 1px solid rgba(0,0,0,.035);
    box-shadow: var(--shadow);
}

/* COVER */

.cover {
    width: 100%;
    height: 360px;
    position: relative;
    overflow: hidden;
    background: linear-gradient(130deg, #111, #444, #888);
}

.cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .7s ease;
}

.cover:hover img {
    transform: scale(1.015);
}

.cover::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        to bottom,
        rgba(0,0,0,.03),
        transparent 50%,
        rgba(0,0,0,.3)
    );
    pointer-events: none;
}

.cover-empty {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: rgba(255,255,255,.75);
    letter-spacing: .5px;
    gap: 12px;
}

.cover-empty i {
    font-size: 52px;
    opacity: .8;
}

.cover-empty span {
    font-size: 12px;
}

/* PROFILE CONTENT */

.profile-content {
    padding: 0 42px 45px;
    position: relative;
}

/* PROFILE PICTURE */

.profile-picture-wrapper {
    width: 158px;
    height: 158px;
    margin-top: -79px;
    position: relative;
    z-index: 5;
}

.profile-picture {
    width: 158px;
    height: 158px;
    border-radius: 50%;
    background: #eee;
    border: 7px solid var(--surface);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 7px 25px rgba(0,0,0,.13);
}

.profile-picture img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-picture i {
    font-size: 48px;
    color: #999;
}

/* USER INFORMATION */

.profile-info {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 25px;
    margin-top: 17px;
}

.profile-name {
    min-width: 0;
}

.profile-name h1 {
    font-size: 29px;
    font-weight: 700;
    line-height: 1.35;
    letter-spacing: -.7px;
    display: inline-block;
    overflow-wrap: anywhere;
}

.profile-name > i {
    font-size: 17px;
    margin-left: 7px;
    vertical-align: middle;
}

.username {
    color: var(--muted);
    font-size: 12px;
    margin-top: 5px;
    overflow-wrap: anywhere;
}

.username i {
    margin-right: 5px;
    font-size: 11px;
}

.bio {
    margin-top: 15px;
    max-width: 650px;
    color: #737373;
    font-size: 13px;
    line-height: 1.9;
    overflow-wrap: anywhere;
}

/* EDIT BUTTON */

.edit-btn {
    background: #171717;
    color: white;
    padding: 12px 21px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    white-space: nowrap;
    transition: .25s ease;
    box-shadow: 0 5px 14px rgba(0,0,0,.12);
}

.edit-btn:hover {
    background: #383838;
    transform: translateY(-3px);
    box-shadow: 0 9px 20px rgba(0,0,0,.15);
}

/* STATS */

.stats {
    display: flex;
    gap: 55px;
    margin-top: 30px;
    padding: 23px 0;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
}

.stat {
    text-align: left;
    min-width: 70px;
}

.stat strong {
    display: block;
    font-size: 21px;
    font-weight: 700;
    line-height: 1.5;
}

.stat strong a {
    color: inherit;
    text-decoration: none;
}

.stat strong a:hover {
    color: #777;
}

.stat span {
    font-size: 10px;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 500;
}

/* PROFILE TABS */

.profile-tabs {
    display: flex;
    border-bottom: 1px solid var(--border);
    margin-top: 12px;
    gap: 10px;
}

.profile-tabs a {
    position: relative;
    flex: 1;
    text-align: center;
    padding: 19px 8px;
    text-decoration: none;
    color: #929292;
    font-size: 12px;
    font-weight: 500;
    transition: .25s;
}

.profile-tabs a i {
    margin-right: 7px;
}

.profile-tabs a:hover {
    color: #171717;
    background: #fafafa;
}

.profile-tabs a.active {
    color: #171717;
    font-weight: 700;
}

.profile-tabs a.active::after {
    content: "";
    position: absolute;
    left: 25%;
    right: 25%;
    bottom: -1px;
    height: 3px;
    background: #171717;
    border-radius: 5px 5px 0 0;
}

/* POST SECTION */

.post-section {
    margin-top: 38px;
    scroll-margin-top: 95px;
}

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 21px;
}

.section-heading h2 {
    font-size: 18px;
    font-weight: 700;
    letter-spacing: -.3px;
}

.section-heading h2 i {
    margin-right: 7px;
    color: #777;
    font-size: 16px;
}

.section-heading span {
    color: var(--muted);
    font-size: 11px;
    background: #ededed;
    padding: 7px 12px;
    border-radius: 20px;
}

/* IMAGE POSTS GRID */

.posts {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.post-card {
    border: none;
    padding: 0;
    background: #eee;
    position: relative;
    aspect-ratio: 1 / 1;
    overflow: hidden;
    cursor: pointer;
    border-radius: 13px;
    text-align: left;
    isolation: isolate;
}

.post-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .5s ease;
}

.post-card:hover img {
    transform: scale(1.07);
}

.post-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        transparent 45%,
        rgba(0,0,0,.72)
    );
    display: flex;
    align-items: flex-end;
    padding: 16px;
    opacity: 0;
    transition: .3s ease;
}

.post-card:hover .post-overlay {
    opacity: 1;
}

.post-overlay-content {
    width: 100%;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 11px;
    gap: 8px;
}

.post-overlay-content span {
    display: flex;
    align-items: center;
    gap: 6px;
}

/* EMPTY POSTS */

.empty-state {
    grid-column: 1 / -1;
    padding: 65px 15px;
    text-align: center;
    background: #fafafa;
    border: 1px dashed #ddd;
    border-radius: 17px;
    color: var(--muted);
}

.empty-state i {
    display: block;
    font-size: 39px;
    margin-bottom: 15px;
    color: #aaa;
}

.empty-state p {
    font-size: 12px;
}

/* TEXT POSTS */

.text-posts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.text-post-card {
    background: #fafafa;
    border: 1px solid #ededed;
    border-radius: 17px;
    padding: 23px;
    cursor: pointer;
    transition: .25s ease;
    min-height: 175px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

.text-post-card::before {
    content: "“";
    position: absolute;
    top: -23px;
    right: 13px;
    font-family: 'Playfair Display', serif;
    font-size: 100px;
    color: rgba(0,0,0,.045);
    pointer-events: none;
}

.text-post-card:hover {
    transform: translateY(-5px);
    background: #fff;
    border-color: #ddd;
    box-shadow: 0 12px 28px rgba(0,0,0,.065);
}

.text-post-content {
    position: relative;
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    line-height: 1.75;
    color: #292929;
    overflow-wrap: anywhere;
    display: -webkit-box;
    -webkit-line-clamp: 4;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.text-post-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 22px;
    color: var(--muted);
    font-size: 10px;
}

.text-post-footer span {
    display: flex;
    gap: 6px;
    align-items: center;
}

.text-post-footer span:first-child i {
    color: #e63946;
}

/* POST MODAL */

.post-modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.78);
    z-index: 3000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 25px;
    backdrop-filter: blur(7px);
    -webkit-backdrop-filter: blur(7px);
}

.post-modal.show {
    display: flex;
}

.modal-box {
    background: var(--surface);
    width: 100%;
    max-width: 950px;
    max-height: 90vh;
    border-radius: 19px;
    overflow: hidden;
    display: grid;
    grid-template-columns: 1.2fr .8fr;
    position: relative;
    box-shadow: 0 20px 80px rgba(0,0,0,.25);
    animation: modalIn .25s ease;
}

@keyframes modalIn {
    from {
        opacity: 0;
        transform: translateY(15px) scale(.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.modal-image {
    background: #111;
    min-height: 400px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-image img {
    width: 100%;
    height: 100%;
    max-height: 90vh;
    object-fit: contain;
}

.modal-image.hide {
    display: none;
}

.modal-details {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 25px;
    overflow-y: auto;
}

.modal-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 17px;
    border-bottom: 1px solid var(--border);
}

.modal-author {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
}

.modal-author img,
.modal-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    background: #eee;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.modal-author strong {
    font-size: 12px;
    display: block;
}

.modal-author small {
    font-size: 10px;
    color: var(--muted);
}

.modal-close {
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 50%;
    background: #f1f1f1;
    color: #222;
    cursor: pointer;
    flex-shrink: 0;
    transition: .2s;
}

.modal-close:hover {
    background: #222;
    color: #fff;
}

.modal-caption {
    padding: 23px 0;
    font-size: 13px;
    line-height: 1.9;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    flex: 1;
    color: var(--text);
}

.modal-engagement {
    border-top: 1px solid var(--border);
    padding-top: 17px;
}

.like-form {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.like-button {
    border: none;
    border-radius: 11px;
    padding: 12px 17px;
    background: #f1f1f1;
    color: #222;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.like-button:hover {
    background: #222;
    color: white;
}

.like-button.liked {
    color: #e63946;
    background: rgba(230,57,70,.1);
}

.like-count {
    font-size: 12px;
    color: var(--muted);
}

.modal-share {
    width: 100%;
    border: 1px solid var(--border);
    background: transparent;
    color: var(--text);
    padding: 12px;
    border-radius: 11px;
    margin-top: 12px;
    cursor: pointer;
    font-size: 11px;
    font-weight: 600;
    transition: .2s;
}

.modal-share:hover {
    background: #f2f2f2;
}

/* POST MENU */

.modal-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.post-menu-wrap {
    position: relative;
}

.post-menu-button {
    width: 36px;
    height: 36px;
    border: 0;
    border-radius: 50%;
    background: #f1f1f1;
    color: #222;
    cursor: pointer;
}

.post-menu-dropdown {
    display: none;
    position: absolute;
    top: 43px;
    right: 0;
    min-width: 160px;
    padding: 7px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--surface);
    box-shadow: 0 10px 30px rgba(0,0,0,.15);
    z-index: 20;
}

.post-menu-dropdown.show {
    display: block;
}

.delete-post-button {
    width: 100%;
    border: 0;
    border-radius: 8px;
    padding: 11px;
    background: transparent;
    color: #e63946;
    text-align: left;
    cursor: pointer;
    font-size: 12px;
    transition: .2s;
}

.delete-post-button:hover {
    background: rgba(230,57,70,.09);
}

/* COMMENTS */

.comments-area {
    margin-top: 18px;
    border-top: 1px solid var(--border);
    padding-top: 15px;
}

.comments-heading {
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 13px;
}

.comments-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 220px;
    overflow-y: auto;
}

.comment-item {
    display: flex;
    align-items: flex-start;
    gap: 9px;
}

.comment-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    background: #eee;
    flex-shrink: 0;
}

.comment-avatar-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #888;
}

.comment-content {
    min-width: 0;
    flex: 1;
    background: #f4f4f4;
    border-radius: 11px;
    padding: 9px 12px;
    overflow-wrap: anywhere;
}

.comment-content strong {
    display: block;
    font-size: 10px;
    margin-bottom: 4px;
}

.comment-content p {
    font-size: 11px;
    line-height: 1.6;
    white-space: pre-wrap;
}

.no-comments {
    color: var(--muted);
    font-size: 11px;
    padding: 8px 0;
}

.comment-form {
    display: flex;
    gap: 8px;
    margin-top: 13px;
}

.comment-form input {
    flex: 1;
    min-width: 0;
    border: 1px solid var(--border);
    background: #fafafa;
    color: var(--text);
    border-radius: 10px;
    padding: 12px;
    outline: none;
    font: inherit;
    font-size: 11px;
    transition: .2s;
}

.comment-form input:focus {
    border-color: #999;
    background: white;
}

.comment-form button {
    border: 0;
    border-radius: 10px;
    padding: 0 16px;
    background: #171717;
    color: #fff;
    cursor: pointer;
    font-size: 11px;
    font-weight: 600;
}

/* MOBILE NAV */

.mobile-nav {
    display: none;
}

/* TABLET */

@media(max-width: 800px) {
    .page {
        padding-left: 15px;
        padding-right: 15px;
    }

    .cover {
        height: 300px;
    }

    .profile-content {
        padding-left: 27px;
        padding-right: 27px;
    }

    .modal-box {
        grid-template-columns: 1fr .9fr;
    }

    .modal-details {
        padding: 19px;
    }
}

/* MOBILE */

@media(max-width: 600px) {
    body {
        padding-bottom: 80px;
    }

    header {
        height: 62px;
        padding: 0 17px;
    }

    .logo {
        font-size: 28px;
    }

    .header-icons {
        gap: 9px;
    }

    .header-icons a {
        width: 36px;
        height: 36px;
        font-size: 15px;
    }

    .header-icons a:nth-child(2),
    .header-icons a:nth-child(4) {
        display: none;
    }

    .page {
        padding: 76px 8px 25px;
    }

    .profile-card {
        border-radius: 16px;
    }

    .cover {
        height: 215px;
    }

    .profile-content {
        padding: 0 15px 27px;
    }

    .profile-picture-wrapper {
        width: 116px;
        height: 116px;
        margin-top: -58px;
    }

    .profile-picture {
        width: 116px;
        height: 116px;
        border-width: 5px;
    }

    .profile-picture i {
        font-size: 35px;
    }

    .profile-info {
        flex-direction: column;
        gap: 15px;
        margin-top: 14px;
    }

    .profile-name {
        width: 100%;
    }

    .profile-name h1 {
        font-size: 23px;
    }

    .profile-name > i {
        font-size: 14px;
    }

    .bio {
        font-size: 12px;
        margin-top: 11px;
        line-height: 1.8;
    }

    .edit-btn {
        width: 100%;
        justify-content: center;
        padding: 12px;
    }

    .stats {
        justify-content: space-between;
        gap: 8px;
        margin-top: 21px;
        padding: 17px 4px;
    }

    .stat {
        min-width: 0;
    }

    .stat strong {
        font-size: 17px;
    }

    .stat span {
        font-size: 9px;
        letter-spacing: .5px;
    }

    .profile-tabs {
        gap: 2px;
    }

    .profile-tabs a {
        padding: 15px 3px;
        font-size: 10px;
    }

    .profile-tabs a i {
        margin-right: 3px;
    }

    .post-section {
        margin-top: 27px;
    }

    .section-heading {
        margin-bottom: 14px;
    }

    .section-heading h2 {
        font-size: 15px;
    }

    .section-heading span {
        font-size: 9px;
        padding: 6px 10px;
    }

    .posts {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 5px;
    }

    .post-card {
        border-radius: 6px;
    }

    .post-overlay {
        opacity: 1;
        padding: 7px;
        background: linear-gradient(
            transparent 60%,
            rgba(0,0,0,.65)
        );
    }

    .post-overlay-content {
        font-size: 9px;
    }

    .text-posts {
        grid-template-columns: 1fr;
        gap: 11px;
    }

    .text-post-card {
        min-height: 135px;
        padding: 17px;
        border-radius: 14px;
    }

    .text-post-content {
        font-size: 16px;
    }

    /* MOBILE MODAL */

    .post-modal {
        padding: 0;
        align-items: flex-end;
    }

    .modal-box {
        width: 100%;
        max-width: none;
        max-height: 94vh;
        height: auto;
        border-radius: 20px 20px 0 0;
        display: flex;
        flex-direction: column;
        overflow-y: auto;
    }

    .modal-image {
        min-height: 0;
        height: 40vh;
        flex-shrink: 0;
    }

    .modal-image img {
        max-height: 40vh;
        object-fit: contain;
    }

    .modal-image.hide {
        display: none;
    }

    .modal-details {
        padding: 17px;
        overflow: visible;
        min-height: 240px;
    }

    .modal-caption {
        padding: 17px 0;
        font-size: 12px;
        min-height: 65px;
    }

    .modal-top {
        padding-bottom: 13px;
    }

    /* BOTTOM NAV */

    .mobile-nav {
        display: flex;
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 68px;
        background: rgba(255,255,255,.97);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border-top: 1px solid #ededed;
        box-shadow: 0 -5px 20px rgba(0,0,0,.055);
        align-items: center;
        justify-content: space-around;
        z-index: 1500;
        padding-bottom: env(safe-area-inset-bottom);
    }

    .mobile-nav a {
        width: 43px;
        height: 43px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 13px;
        color: #888;
        text-decoration: none;
        font-size: 18px;
        transition: .2s;
    }

    .mobile-nav a.active {
        background: #171717;
        color: white;
    }

    .mobile-nav a.add {
        background: #171717;
        color: white;
        width: 47px;
        height: 47px;
        border-radius: 15px;
        font-size: 19px;
        box-shadow: 0 5px 13px rgba(0,0,0,.15);
    }
}

/* SMALL PHONES */

@media(max-width: 360px) {
    .cover {
        height: 180px;
    }

    .profile-content {
        padding-left: 11px;
        padding-right: 11px;
    }

    .profile-picture-wrapper {
        width: 102px;
        height: 102px;
        margin-top: -51px;
    }

    .profile-picture {
        width: 102px;
        height: 102px;
    }

    .header-icons {
        gap: 5px;
    }

    .text-post-content {
        font-size: 14px;
    }
}

</style>

<script>
window.VLAST_USER_ID = <?php echo (int)$userId; ?>;
</script>

<script src="theme.js"></script>

</head>

<body>

<header>

    <a href="home.php" class="logo">Vlast</a>

    <div class="header-icons">

        <a href="home.php" title="Home">
            <i class="fa-solid fa-house"></i>
        </a>

        <a href="messages.php" title="Messages">
            <i class="fa-solid fa-message"></i>
        </a>

        <a href="explore_user.php" title="Explore">
            <i class="fa-solid fa-magnifying-glass"></i>
        </a>

        <a href="notification.php" title="Notifications">
            <i class="fa-solid fa-bell"></i>
        </a>

        <a href="user_profile.php" class="active" title="Profile">
            <i class="fa-solid fa-user"></i>
        </a>

        <a href="settings.php" title="Settings">
            <i class="fa-solid fa-gear"></i>
        </a>

    </div>

</header>


<main class="page">

<section class="profile-card">

    <!-- COVER -->

    <div class="cover">

        <?php if ($coverImage): ?>

            <img src="<?php echo h($coverImage); ?>" alt="Cover photo">

        <?php else: ?>

            <div class="cover-empty">
                <i class="fa-regular fa-image"></i>
                <span>No cover photo</span>
            </div>

        <?php endif; ?>

    </div>


    <div class="profile-content">

        <!-- PROFILE PICTURE -->

        <div class="profile-picture-wrapper">

            <div class="profile-picture">

                <?php if ($profileImage): ?>

                    <img src="<?php echo h($profileImage); ?>" alt="Profile picture">

                <?php else: ?>

                    <i class="fa-solid fa-user"></i>

                <?php endif; ?>

            </div>

        </div>


        <!-- PROFILE INFORMATION -->
<?php 
if($user['verified'] == 1){
?>
  <div class="profile-info">

            <div class="profile-name">


                <h1><?php echo h($fullName); ?></h1><i class = "fa-solid fa-circle-check " style = "color:blue; height:20px;"></i>

                <div class="username">
                    <i class="fa-solid fa-link"></i>
                    vlast/<?php echo h($user['email']); ?>
                </div>

                <p class="bio">
                    <?php
                    echo !empty($user['bio'])
                        ? nl2br(h($user['bio']))
                        : "No bio yet.";
                    ?>
                </p>

            </div>

            <a href="user_edit.php?id=<?php echo $userId?>" class="edit-btn">
                <i class="fa-solid fa-pen"></i>
                Edit Profile
            </a>

        </div>
<?php }elseif($user['verified'] == 0){?>
        <div class="profile-info">

            <div class="profile-name">


                <h1><?php echo h($fullName); ?></h1>

                <div class="username">
                    <i class="fa-solid fa-link"></i>
                    vlast/<?php echo h($user['username']); ?>
                </div>

                <p class="bio">
                    <?php
                    echo !empty($user['bio'])
                        ? nl2br(h($user['bio']))
                        : "No bio yet.";
                    ?>
                </p>

            </div>

             <a href="user_edit.php?id=<?php echo $userId?>" class="edit-btn">
                <i class="fa-solid fa-pen"></i>
                Edit Profile
            </a>
            <form action="" method="post">
                <button>
                    <i class = "fa-solid fa-bin"></i>
                </button>
            </form>

        </div>
<?php }?>

        <!-- STATISTICS -->

        <div class="stats">

            <div class="stat">
                <strong><?php echo number_format($postCount); ?></strong>
                <span>Posts</span>
            </div>

            <div class="stat">
                <strong><a href="followers.php"><?php echo number_format($followerCount); ?></a></strong>
                <span>Followers</span>
            </div>

            <div class="stat">
                <strong><a href="following.php"><?php echo number_format($followingCount); ?></a></strong>
                <span>Following</span>
            </div>

        </div>


        <!-- PROFILE TABS -->

        <div class="profile-tabs">

            <a href="#posts" class="active">
                <i class="fa-solid fa-grip"></i>
                Posts
            </a>

            <a href="#photos">
                <i class="fa-solid fa-images"></i>
                Photos
            </a>

            <a href="#texts">
                <i class="fa-solid fa-quote-left"></i>
                Texts
            </a>

        </div>


        <!-- IMAGE POSTS -->

        <section class="post-section" id="posts">

            <div class="section-heading">

                <h2>
                    <i class="fa-solid fa-images"></i>
                    Your Posts
                </h2>

                <span><?php echo count($imagePosts); ?> posts</span>

            </div>

            <div class="posts" id="photos">

                <?php if (count($imagePosts) > 0): ?>

                    <?php foreach ($imagePosts as $post): ?>

                        <button
                            type="button"
                            class="post-card open-post"

                            data-id="<?php echo (int)$post['id']; ?>"

                            data-image="<?php echo h('image/' . $post['picture']); ?>"

                            data-text="<?php echo h($post['text']); ?>"

                            data-likes="<?php echo (int)$post['likes_count']; ?>"

                            data-liked="<?php echo (int)$post['is_liked']; ?>"

                            data-date="<?php echo h($post['date']); ?>"
                            data-comments="<?php echo h(json_encode($commentsByPost[(int)$post['id']] ?? [], JSON_UNESCAPED_UNICODE)); ?>"
                        >

                            <img
                                src="<?php echo h('image/' . $post['picture']); ?>"
                                alt="Post image"
                                loading="lazy"
                            >

                            <div class="post-overlay">

                                <div class="post-overlay-content">

                                    <span>
                                        <i class="fa-solid fa-heart"></i>
                                        <?php echo number_format($post['likes_count']); ?>
                                    </span>

                                    <span>
                                        <i class="fa-solid fa-expand"></i>
                                        View
                                    </span>

                                </div>

                            </div>

                        </button>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">

                        <i class="fa-regular fa-images"></i>

                        <p>You haven't shared any image posts yet.</p>

                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- TEXT-ONLY POSTS -->

        <section class="post-section" id="texts">

            <div class="section-heading">

                <h2>
                    <i class="fa-solid fa-quote-left"></i>
                    Your Texts
                </h2>

                <span><?php echo count($textPosts); ?> texts</span>

            </div>

            <div class="text-posts">

                <?php if (count($textPosts) > 0): ?>

                    <?php foreach ($textPosts as $post): ?>

                        <div
                            class="text-post-card open-post"

                            role="button"
                            tabindex="0"

                            data-id="<?php echo (int)$post['id']; ?>"

                            data-image=""

                            data-text="<?php echo h($post['text']); ?>"

                            data-likes="<?php echo (int)$post['likes_count']; ?>"

                            data-liked="<?php echo (int)$post['is_liked']; ?>"

                            data-date="<?php echo h($post['date']); ?>"
                            data-comments="<?php echo h(json_encode($commentsByPost[(int)$post['id']] ?? [], JSON_UNESCAPED_UNICODE)); ?>"
                        >

                            <div class="text-post-content">
                                <?php echo nl2br(h($post['text'])); ?>
                            </div>

                            <div class="text-post-footer">

                                <span>
                                    <i class="fa-solid fa-heart"></i>
                                    <?php echo number_format($post['likes_count']); ?> likes
                                </span>

                                <span>
                                    View post
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                </span>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">

                        <i class="fa-regular fa-file-lines"></i>

                        <p>You haven't shared any text posts yet.</p>

                    </div>

                <?php endif; ?>

            </div>

        </section>

    </div>

</section>

</main>


<!-- POST VIEWER MODAL -->

<div class="post-modal" id="postModal">

    <div class="modal-box">

        <div class="modal-image" id="modalImageBox">

            <img src="" id="modalImage" alt="Full post">

        </div>


        <div class="modal-details">

            <div class="modal-top">

                <div class="modal-author">

                    <?php if ($profileImage): ?>

                        <img src="<?php echo h($profileImage); ?>" alt="">

                    <?php else: ?>

                        <div class="modal-avatar">
                            <i class="fa-solid fa-user"></i>
                        </div>

                    <?php endif; ?>

                    <div>
                        <strong><?php echo h($fullName); ?></strong>
                        <small id="modalDate"></small>
                    </div>

                </div>

                <div class="modal-actions">
                    <div class="post-menu-wrap">
                        <button type="button" class="post-menu-button" id="postMenuButton" title="Post options">
                            <i class="fa-solid fa-ellipsis"></i>
                        </button>

                        <div class="post-menu-dropdown" id="postMenuDropdown">

                            <form method="POST" id="deletePostForm">

                                <input type="hidden" name="post_id" id="deletePostId">

                                <button type="submit" name="delete_post" class="delete-post-button">
                                    <i class="fa-regular fa-trash-can"></i> Delete post
                                </button>

                            </form>

                        </div>
                    </div>

                    <button type="button" class="modal-close" id="closeModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>

                </div>

            </div>


            <div class="modal-caption" id="modalText"></div>


            <div class="modal-engagement">

                <form method="POST" class="like-form" id="modalLikeForm">

                    <input type="hidden" name="post_id" id="likePostId">

                    <input type="hidden" name="return_post" id="returnPostId">

                    <button type="submit" name="toggle_like" class="like-button" id="modalLikeButton">

                        <i class="fa-solid fa-heart"></i>
                        <span id="likeButtonText">Like</span>

                    </button>

                    <span class="like-count" id="modalLikeCount"></span>

                </form>


                <button type="button" class="modal-share" id="sharePost">
                    <i class="fa-solid fa-share-nodes"></i>
                    Share Post
                </button>


                <div class="comments-area">

                    <div class="comments-heading">
                        Comments (<span id="commentCount">0</span>)
                    </div>

                    <div class="comments-list" id="commentsList">
                        <p class="no-comments">No comments yet. Be the first to comment.</p>
                    </div>

                    <form method="POST" class="comment-form">

                        <input type="hidden" name="post_id" id="commentPostId">

                        <input type="text" name="comment" maxlength="2000" placeholder="Write a comment..." required>

                        <button type="submit" name="add_comment">Send</button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- MOBILE NAVIGATION -->

<nav class="mobile-nav">

    <a href="home.php" title="Home">
        <i class="fa-solid fa-house"></i>
    </a>

    <a href="explore_user.php" title="Explore">
        <i class="fa-solid fa-magnifying-glass"></i>
    </a>

    <a href="post.php" class="add" title="Create post">
        <i class="fa-solid fa-plus"></i>
    </a>

    <a href="notification.php" title="Notifications">
        <i class="fa-solid fa-bell"></i>
    </a>

    <a href="user_profile.php" class="active" title="Profile">
        <i class="fa-solid fa-user"></i>
    </a>

</nav>


<script>

/* POST MODAL */

const postModal = document.getElementById("postModal");

const modalImage = document.getElementById("modalImage");

const modalImageBox = document.getElementById("modalImageBox");

const modalText = document.getElementById("modalText");

const modalDate = document.getElementById("modalDate");

const modalLikeCount = document.getElementById("modalLikeCount");

const modalLikeButton = document.getElementById("modalLikeButton");

const likeButtonText = document.getElementById("likeButtonText");

const likePostId = document.getElementById("likePostId");

const returnPostId = document.getElementById("returnPostId");

let currentPostId = 0;

const commentsList = document.getElementById("commentsList");
const commentCount = document.getElementById("commentCount");
const commentPostId = document.getElementById("commentPostId");
const deletePostId = document.getElementById("deletePostId");
const postMenuButton = document.getElementById("postMenuButton");
const postMenuDropdown = document.getElementById("postMenuDropdown");


/* OPEN POST */

function openPost(post) {

    const image = post.dataset.image || "";

    const text = post.dataset.text || "";

    const id = post.dataset.id;

    const likes = parseInt(post.dataset.likes || "0");

    const liked = parseInt(post.dataset.liked || "0");

    currentPostId = id;

    if (image) {

        modalImageBox.classList.remove("hide");

        modalImage.src = image;

    } else {

        modalImageBox.classList.add("hide");

        modalImage.src = "";

    }

    modalText.textContent = text;

    modalDate.textContent = post.dataset.date || "";

    modalLikeCount.textContent = likes + (likes === 1 ? " like" : " likes");

    likePostId.value = id;

    returnPostId.value = id;
    commentPostId.value = id;
   

    let comments = [];

    try {
        comments = JSON.parse(post.dataset.comments || "[]");
    } catch (error) {
        comments = [];
    }

    commentCount.textContent = comments.length;
    commentsList.innerHTML = "";

    if (comments.length === 0) {

        commentsList.innerHTML = '<p class="no-comments">No comments yet. Be the first to comment.</p>';

    } else {

        comments.forEach(comment => {

            const item = document.createElement("div");
            item.className = "comment-item";

            if (comment.picture) {

                const avatar = document.createElement("img");
                avatar.className = "comment-avatar";
                avatar.src = "image/" + comment.picture;
                avatar.alt = "";
                item.appendChild(avatar);

            } else {

                const avatar = document.createElement("div");
                avatar.className = "comment-avatar comment-avatar-placeholder";
                avatar.innerHTML = '<i class="fa-solid fa-user"></i>';
                item.appendChild(avatar);

            }

            const content = document.createElement("div");
            content.className = "comment-content";

            const author = document.createElement("strong");
            author.textContent = comment.name || "Vlast user";

            const message = document.createElement("p");
            message.textContent = comment.comment || "";

            content.appendChild(author);
            content.appendChild(message);

            item.appendChild(content);
            commentsList.appendChild(item);

        });

    }

    postMenuDropdown.classList.remove("show");

    if (liked) {

        modalLikeButton.classList.add("liked");

        likeButtonText.textContent = "";

    } else {

        modalLikeButton.classList.remove("liked");

        likeButtonText.textContent = "";

    }

    postModal.classList.add("show");

    document.body.style.overflow = "hidden";

}


/* OPEN BUTTONS AND TEXT CARDS */

document.querySelectorAll(".open-post").forEach(post => {

    post.addEventListener("click", () => {
        openPost(post);
    });

    post.addEventListener("keydown", event => {

        if (event.key === "Enter" || event.key === " ") {

            event.preventDefault();

            openPost(post);

        }

    });

});


/* CLOSE MODAL */

function closePostModal() {

    postModal.classList.remove("show");

    document.body.style.overflow = "";

}

document.getElementById("closeModal").addEventListener("click", closePostModal);

postMenuButton.addEventListener("click", event => {
    event.stopPropagation();
    postMenuDropdown.classList.toggle("show");
});

document.addEventListener("click", event => {

    if (!event.target.closest(".post-menu-wrap")) {
        postMenuDropdown.classList.remove("show");
    }

});

postModal.addEventListener("click", event => {

    if (event.target === postModal) {
        closePostModal();
    }

});

document.addEventListener("keydown", event => {

    if (event.key === "Escape") {
        closePostModal();
    }

});


/* SHARE POST */

document.getElementById("sharePost").addEventListener("click", async () => {

    const url = window.location.origin +
        window.location.pathname +
        "?view=" + currentPostId;

    try {

        if (navigator.share) {

            await navigator.share({
                title: "Vlast post",
                text: "Check out this post on Vlast",
                url: url
            });

        } else if (navigator.clipboard && window.isSecureContext) {

            await navigator.clipboard.writeText(url);
            alert("Post link copied!");

        } else {

            const temp = document.createElement("textarea");
            temp.value = url;
            document.body.appendChild(temp);
            temp.select();
            document.execCommand("copy");
            temp.remove();
            alert("Post link copied!");

        }

    } catch (error) {

        if (error.name !== "AbortError") {
            alert("Unable to share this post.");
        }

    }

});


/* REOPEN POST AFTER LIKING OR UNLIKING */

const urlParams = new URLSearchParams(window.location.search);

const requestedPost = urlParams.get("view");

if (requestedPost) {

    const postToOpen = document.querySelector(
        '.open-post[data-id="' + requestedPost + '"]'
    );

    if (postToOpen) {
        openPost(postToOpen);
    }

}


/* PROFILE TAB ACTIVE STATE */

document.querySelectorAll(".profile-tabs a").forEach(tab => {

    tab.addEventListener("click", () => {

        document.querySelectorAll(".profile-tabs a").forEach(item => {
            item.classList.remove("active");
        });

        tab.classList.add("active");

    });

});

</script>

</body>
</html>

<?php
$connection->close();
?>