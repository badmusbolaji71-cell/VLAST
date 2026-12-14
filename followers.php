
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$connection = new mysqli("localhost", "root", "", "social_media");

if ($connection->connect_error) {
    die("Database connection failed.");
}

$connection->set_charset("utf8mb4");

$currentUserId = (int)$_SESSION['id'];
$message = "";

/* FOLLOW BACK */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_back'])) {

    $followerId = (int)($_POST['follow_back_id'] ?? 0);

    if ($followerId > 0 && $followerId !== $currentUserId) {

        $check = $connection->prepare("
            SELECT id FROM follow
            WHERE follower_id = ? AND following_id = ?
            LIMIT 1
        ");

        $check->bind_param("ii", $currentUserId, $followerId);
        $check->execute();

        $alreadyFollowing = $check->get_result()->num_rows > 0;

        if (!$alreadyFollowing) {

            $insert = $connection->prepare("
                INSERT IGNORE INTO follow (follower_id, following_id)
                VALUES (?, ?)
            ");

            $insert->bind_param("ii", $currentUserId, $followerId);
            $insert->execute();
            $insert->close();

        }

        $check->close();
    }

    header("Location: followers.php");
    exit;
}

/* GET FOLLOWERS AND CHECK IF I FOLLOW THEM BACK */

$stmt = $connection->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.picturepr,
        CASE
            WHEN back.id IS NOT NULL THEN 1
            ELSE 0
        END AS is_following

    FROM follow AS f

    INNER JOIN user_details AS u
        ON u.id = f.follower_id

    LEFT JOIN follow AS back
        ON back.follower_id = ?
        AND back.following_id = u.id

    WHERE f.following_id = ?

    ORDER BY u.id DESC
");

$stmt->bind_param("ii", $currentUserId, $currentUserId);
$stmt->execute();

$followers = $stmt->get_result();

/* TOTAL FOLLOWERS */

$countStmt = $connection->prepare("
    SELECT COUNT(*) AS total
    FROM follow
    WHERE following_id = ?
");

$countStmt->bind_param("i", $currentUserId);
$countStmt->execute();

$totalFollowers = $countStmt->get_result()->fetch_assoc()['total'] ?? 0;

/* PEOPLE I FOLLOW BACK */

$mutualStmt = $connection->prepare("
    SELECT COUNT(*) AS total
    FROM follow AS f
    INNER JOIN follow AS back
        ON back.follower_id = f.following_id
        AND back.following_id = f.follower_id
    WHERE f.following_id = ?
");

$mutualStmt->bind_param("i", $currentUserId);
$mutualStmt->execute();

$totalMutual = $mutualStmt->get_result()->fetch_assoc()['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Vlast | Your Followers</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    background:#f7f7fc;
    color:#25253b;
    font-family:'DM Sans',sans-serif;
}

a{
    text-decoration:none;
    color:inherit;
}

button{
    font-family:inherit;
    cursor:pointer;
}

/* SIDEBAR */

.sidebar{
    width:245px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    background:#17172b;
    padding:28px 18px;
    display:flex;
    flex-direction:column;
    z-index:1000;
}

.logo{
    display:flex;
    align-items:center;
    gap:11px;
    padding:0 10px;
    margin-bottom:50px;
}

.logo-icon{
    width:38px;
    height:38px;
    background:#7655f6;
    color:white;
    display:grid;
    place-items:center;
    border-radius:12px;
}

.logo h2{
    color:white;
    font-family:'Manrope',sans-serif;
    font-size:24px;
}

.logo h2 span{
    color:#9c86ff;
}

.nav-title{
    font-size:10px;
    font-weight:800;
    letter-spacing:1.5px;
    color:#66667f;
    padding:0 12px;
    margin-bottom:14px;
}

.nav{
    display:flex;
    flex-direction:column;
    gap:7px;
}

.nav a{
    display:flex;
    align-items:center;
    gap:13px;
    padding:13px;
    color:#9696ad;
    border-radius:9px;
    font-size:12px;
    font-weight:600;
    transition:.2s;
}

.nav a i{
    width:19px;
}

.nav a:hover,
.nav a.active{
    background:#292443;
    color:white;
}

.nav a.active{
    background:linear-gradient(110deg,#7655f6,#6040db);
}

.sidebar-bottom{
    margin-top:auto;
    border-top:1px solid #303047;
    padding-top:17px;
}

/* MAIN */

.main{
    margin-left:245px;
    padding:0 40px 40px;
}

/* TOPBAR */

.topbar{
    height:80px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    border-bottom:1px solid #ededf3;
    margin-bottom:38px;
}

.breadcrumb{
    color:#a0a0b1;
    font-size:12px;
}

.breadcrumb strong{
    color:#25253b;
}

.top-profile{
    display:flex;
    align-items:center;
    gap:10px;
}

.top-avatar{
    width:38px;
    height:38px;
    border-radius:50%;
    background:#eeeaff;
    color:#7655f6;
    display:grid;
    place-items:center;
}

.top-profile h4{
    font-size:11px;
}

.top-profile p{
    color:#9999aa;
    font-size:10px;
    margin-top:4px;
}

/* INTRO */

.intro{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:27px;
}

.intro h1{
    font-family:'Manrope',sans-serif;
    font-size:25px;
    font-weight:800;
    letter-spacing:-.8px;
}

.intro p{
    color:#9999aa;
    font-size:12px;
    margin-top:8px;
}

.back-link{
    padding:11px 15px;
    background:white;
    border:1px solid #eeeef4;
    border-radius:8px;
    font-size:11px;
    font-weight:700;
    color:#77778d;
}

/* SUMMARY */

.summary{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:17px;
    margin-bottom:30px;
}

.summary-card{
    background:white;
    border:1px solid #eeeef4;
    border-radius:12px;
    padding:21px;
    display:flex;
    align-items:center;
    gap:15px;
}

.summary-icon{
    width:45px;
    height:45px;
    border-radius:12px;
    background:#f0edff;
    color:#7655f6;
    display:grid;
    place-items:center;
    font-size:18px;
}

.summary-card h2{
    font-family:'Manrope',sans-serif;
    font-size:24px;
}

.summary-card p{
    color:#9999aa;
    font-size:11px;
    margin-top:4px;
}

/* FOLLOWERS SECTION */

.followers-panel{
    background:white;
    border:1px solid #eeeef4;
    border-radius:14px;
    overflow:hidden;
}

.panel-header{
    padding:23px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    border-bottom:1px solid #f0f0f5;
}

.panel-header h3{
    font-family:'Manrope',sans-serif;
    font-size:15px;
    font-weight:800;
}

.panel-header p{
    color:#9999aa;
    font-size:10px;
    margin-top:6px;
}

.total-label{
    padding:7px 12px;
    border-radius:20px;
    background:#f0edff;
    color:#7655f6;
    font-size:10px;
    font-weight:800;
}

/* FOLLOWER CARD */

.follower-list{
    padding:5px 25px;
}

.follower{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    padding:19px 0;
    border-bottom:1px solid #f0f0f5;
}

.follower:last-child{
    border-bottom:none;
}

.follower-left{
    display:flex;
    align-items:center;
    gap:14px;
    min-width:0;
}

.profile-picture{
    width:52px;
    height:52px;
    border-radius:50%;
    object-fit:cover;
    background:#eeeaff;
    flex-shrink:0;
}

.profile-placeholder{
    width:52px;
    height:52px;
    border-radius:50%;
    background:#eeeaff;
    color:#7655f6;
    display:grid;
    place-items:center;
    flex-shrink:0;
    font-size:19px;
}

.follower-details{
    min-width:0;
}

.follower-details h4{
    font-size:13px;
    font-weight:800;
    color:#303047;
    margin-bottom:5px;
}

.follower-details p{
    font-size:10px;
    color:#9999aa;
}

.follower-details a:hover h4{
    color:#7655f6;
}

.follower-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-shrink:0;
}

/* BUTTONS */

.follow-back{
    border:none;
    background:#7655f6;
    color:white;
    padding:11px 17px;
    border-radius:8px;
    font-size:10px;
    font-weight:800;
    transition:.2s;
}

.follow-back:hover{
    background:#6040db;
    transform:translateY(-2px);
}

.message-btn{
    background:#f0edff;
    color:#7655f6;
    padding:11px 17px;
    border-radius:8px;
    font-size:10px;
    font-weight:800;
    transition:.2s;
}

.message-btn:hover{
    background:#e4ddff;
}

.view-btn{
    width:34px;
    height:34px;
    border:1px solid #eeeef4;
    background:white;
    border-radius:8px;
    display:grid;
    place-items:center;
    color:#9999aa;
    font-size:11px;
}

.view-btn:hover{
    color:#7655f6;
    border-color:#cfc3ff;
}

/* EMPTY */

.empty{
    padding:75px 20px;
    text-align:center;
}

.empty-icon{
    width:65px;
    height:65px;
    background:#f0edff;
    color:#7655f6;
    display:grid;
    place-items:center;
    margin:0 auto 17px;
    border-radius:20px;
    font-size:25px;
}

.empty h3{
    font-size:15px;
    margin-bottom:8px;
}

.empty p{
    color:#9999aa;
    font-size:11px;
}

/* FOOTER */

.footer{
    margin-top:25px;
    padding-top:20px;
    border-top:1px solid #eeeef4;
    display:flex;
    justify-content:space-between;
    color:#a1a1b1;
    font-size:10px;
}

.menu-toggle{
    display:none;
    width:38px;
    height:38px;
    background:white;
    border:1px solid #eeeef4;
    border-radius:8px;
}

.overlay{
    display:none;
}

/* MOBILE */

@media(max-width:750px){

    .sidebar{
        transform:translateX(-100%);
        transition:.3s;
    }

    .sidebar.show{
        transform:translateX(0);
    }

    .overlay.show{
        display:block;
        position:fixed;
        inset:0;
        background:#0008;
        z-index:999;
    }

    .main{
        margin-left:0;
        padding:0 15px 30px;
    }

    .menu-toggle{
        display:block;
    }

    .topbar{
        height:70px;
        margin-bottom:27px;
    }

    .top-profile div:last-child{
        display:none;
    }

    .intro h1{
        font-size:21px;
    }

    .summary{
        gap:10px;
    }

    .summary-card{
        padding:14px;
        gap:9px;
    }

    .summary-icon{
        width:37px;
        height:37px;
        font-size:14px;
    }

    .summary-card h2{
        font-size:20px;
    }

    .panel-header{
        padding:18px;
    }

    .follower-list{
        padding:5px 16px;
    }

    .follower{
        gap:8px;
    }

    .profile-picture,
    .profile-placeholder{
        width:43px;
        height:43px;
    }

    .follower-details h4{
        font-size:11px;
    }

    .follow-back,
    .message-btn{
        padding:10px 11px;
        font-size:9px;
    }

    .view-btn{
        display:none;
    }

    .footer{
        gap:10px;
        flex-wrap:wrap;
    }
}

@media(max-width:380px){

    .follower-left{
        gap:8px;
    }

    .profile-picture,
    .profile-placeholder{
        width:37px;
        height:37px;
    }

    .follower-details h4{
        font-size:10px;
    }

    .follow-back,
    .message-btn{
        padding:9px 8px;
        font-size:8px;
    }
}

</style>
</head>

<body>

<div class="overlay" id="overlay" onclick="toggleMenu()"></div>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="logo">
        <div class="logo-icon">
            <i class="fa-solid fa-bolt"></i>
        </div>
        <h2>Vlast<span>.</span></h2>
    </div>

    <div class="nav-title">YOUR COMMUNITY</div>

    <nav class="nav">

        <a href="home.php">
            <i class="fa-solid fa-house"></i>
            Home
        </a>

        <a href="explore_user.php">
            <i class="fa-solid fa-compass"></i>
            Explore
        </a>

        <a href="followers.php" class="active">
            <i class="fa-solid fa-users"></i>
            Followers
        </a>

        <a href="messages.php">
            <i class="fa-regular fa-message"></i>
            Messages
        </a>

        <a href="notifications.php">
            <i class="fa-regular fa-bell"></i>
            Notifications
        </a>

    </nav>

    <div class="sidebar-bottom">
        <nav class="nav">
            <a href="user_profile.php">
                <i class="fa-regular fa-user"></i>
                My Profile
            </a>

            <a href="logout.php">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Logout
            </a>
        </nav>
    </div>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <header class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="menu-toggle" onclick="toggleMenu()">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="breadcrumb">
                Vlast / <strong>Followers</strong>
            </div>

        </div>

        <div class="top-profile">

            <div class="top-avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <div>
                <h4>My Community</h4>
                <p>Followers</p>
            </div>

        </div>

    </header>

    <!-- INTRO -->

    <section class="intro">

        <div>
            <h1>Your Followers</h1>
            <p>People who are following your Vlast journey.</p>
        </div>

        <a href="user_profile.php" class="back-link">
            <i class="fa-solid fa-user"></i>
            My Profile
        </a>

    </section>

    <!-- SUMMARY -->

    <section class="summary">

        <div class="summary-card">

            <div class="summary-icon">
                <i class="fa-solid fa-users"></i>
            </div>

            <div>
                <h2><?php echo number_format($totalFollowers); ?></h2>
                <p>Total Followers</p>
            </div>

        </div>

        <div class="summary-card">

            <div class="summary-icon">
                <i class="fa-solid fa-user-group"></i>
            </div>

            <div>
                <h2><?php echo number_format($totalMutual); ?></h2>
                <p>People You Follow Back</p>
            </div>

        </div>

    </section>

    <!-- FOLLOWERS -->

    <section class="followers-panel">

        <div class="panel-header">

            <div>
                <h3>People Following You</h3>
                <p>Connect with your followers and follow them back.</p>
            </div>

            <span class="total-label">
                <?php echo number_format($totalFollowers); ?> Followers
            </span>

        </div>

        <div class="follower-list">

            <?php if($followers->num_rows > 0): ?>

                <?php while($person = $followers->fetch_assoc()): ?>

                    <?php

                    $personId = (int)$person['id'];

                    $firstName = htmlspecialchars($person['first_name'] ?? '', ENT_QUOTES, 'UTF-8');
                    $lastName = htmlspecialchars($person['last_name'] ?? '', ENT_QUOTES, 'UTF-8');

                    $picture = basename($person['picturepr'] ?? '');
                    $picturePath = "image/" . rawurlencode($picture);

                    $isFollowing = (int)$person['is_following'];

                    ?>

                    <div class="follower">

                        <div class="follower-left">

                            <a href="other_users_pp.php?id=<?php echo $personId; ?>">

                                <?php if($picture !== ''): ?>

                                    <img
                                        src="<?php echo htmlspecialchars($picturePath, ENT_QUOTES, 'UTF-8'); ?>"
                                        class="profile-picture"
                                        alt="Profile picture"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                                    >

                                    <div class="profile-placeholder" style="display:none;">
                                        <i class="fa-solid fa-user"></i>
                                    </div>

                                <?php else: ?>

                                    <div class="profile-placeholder">
                                        <i class="fa-solid fa-user"></i>
                                    </div>

                                <?php endif; ?>

                            </a>

                            <div class="follower-details">

                                <a href="other_users_pp.php?id=<?php echo $personId; ?>">
                                    <h4><?php echo $firstName . " " . $lastName; ?></h4>
                                </a>

                                <p>
                                    <?php if($isFollowing): ?>
                                        <i class="fa-solid fa-user-check" style="color:#7655f6;"></i>
                                        Following each other
                                    <?php else: ?>
                                        <i class="fa-solid fa-user-plus"></i>
                                        Follows you
                                    <?php endif; ?>
                                </p>

                            </div>

                        </div>

                        <div class="follower-actions">

                            <?php if($isFollowing): ?>

                                <a href="messages.php?user_id=<?php echo $personId; ?>"
                                   class="message-btn">
                                    <i class="fa-regular fa-message"></i>
                                    Message
                                </a>

                            <?php else: ?>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="follow_back_id"
                                        value="<?php echo $personId; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="follow_back"
                                        class="follow-back"
                                    >
                                        <i class="fa-solid fa-user-plus"></i>
                                        Follow Back
                                    </button>

                                </form>

                            <?php endif; ?>

                            <a href="other_users_pp.php?id=<?php echo $personId; ?>"
                               class="view-btn"
                               title="View Profile">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty">

                    <div class="empty-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>

                    <h3>No followers yet</h3>

                    <p>When people follow you on Vlast, they'll appear here.</p>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <footer class="footer">
        <span>© <?php echo date('Y'); ?> Vlast. All rights reserved.</span>
        <span>Your Community</span>
    </footer>

</main>

<script>

function toggleMenu(){

    document.getElementById("sidebar").classList.toggle("show");

    document.getElementById("overlay").classList.toggle("show");

}

</script>

</body>
</html>
