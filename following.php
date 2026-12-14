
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

$currentUserId = (int) $_SESSION['id'];
$message = "";

/* FOLLOW BACK */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_back'])) {

    $personId = (int) ($_POST['follow_back_id'] ?? 0);

    if ($personId > 0 && $personId !== $currentUserId) {

        $check = $connection->prepare("
            SELECT id
            FROM follow
            WHERE follower_id = ? AND following_id = ?
            LIMIT 1
        ");

        $check->bind_param("ii", $currentUserId, $personId);
        $check->execute();

        $alreadyFollowing = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$alreadyFollowing) {

            $insert = $connection->prepare("
                INSERT IGNORE INTO follow (follower_id, following_id)
                VALUES (?, ?)
            ");

            $insert->bind_param("ii", $currentUserId, $personId);
            $insert->execute();
            $insert->close();
        }
    }

    header("Location: following.php");
    exit;
}

/* GET FOLLOWING LIST */
$sql = "
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.picturepr,
        CASE
            WHEN back.id IS NOT NULL THEN 1
            ELSE 0
        END AS follows_back
    FROM follow AS f
    INNER JOIN user_details AS u
        ON u.id = f.following_id
    LEFT JOIN follow AS back
        ON back.follower_id = f.following_id
        AND back.following_id = f.follower_id
    WHERE f.follower_id = ?
    ORDER BY f.id DESC
";

$stmt = $connection->prepare($sql);
$stmt->bind_param("i", $currentUserId);
$stmt->execute();

$result = $stmt->get_result();

$following = [];

while ($row = $result->fetch_assoc()) {
    $following[] = $row;
}

$stmt->close();

/* COUNTS */
$countFollowing = count($following);
$countFollowBack = 0;

foreach ($following as $person) {
    if ((int)$person['follows_back'] === 1) {
        $countFollowBack++;
    }
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vlast | Following</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: #f5f6fa;
    color: #202033;
}

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 245px;
    height: 100vh;
    background: #17152b;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    z-index: 100;
}

.logo {
    font-size: 27px;
    font-weight: 800;
    color: white;
    letter-spacing: -1px;
    margin: 0 0 45px 12px;
}

.logo span {
    color: #9275ff;
}

.nav-links {
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.nav-links a {
    display: flex;
    align-items: center;
    gap: 15px;
    text-decoration: none;
    color: #a8a5bb;
    padding: 14px 15px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
    transition: .2s;
}

.nav-links a i {
    width: 20px;
    font-size: 17px;
}

.nav-links a:hover,
.nav-links a.active {
    background: #30294f;
    color: white;
}

.nav-links a.active i {
    color: #a58bff;
}

.sidebar-bottom {
    margin-top: auto;
}

.sidebar-bottom a {
    display: flex;
    gap: 14px;
    align-items: center;
    padding: 14px;
    color: #aaa7bd;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
}

.main {
    margin-left: 245px;
    padding: 45px 55px;
    max-width: 1500px;
}

.top-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.heading-text h1 {
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -1px;
}

.heading-text p {
    color: #858397;
    margin-top: 8px;
    font-size: 14px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 220px));
    gap: 18px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 16px;
    border: 1px solid #ecebf2;
    display: flex;
    align-items: center;
    gap: 16px;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: #f0ebff;
    color: #7955ed;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.stat-card h3 {
    font-size: 23px;
    font-weight: 800;
}

.stat-card p {
    color: #9290a2;
    font-size: 12px;
    margin-top: 4px;
}

.content-card {
    background: white;
    border: 1px solid #ecebf2;
    border-radius: 18px;
    overflow: hidden;
}

.card-heading {
    padding: 25px 28px;
    border-bottom: 1px solid #eeeef3;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-heading h2 {
    font-size: 17px;
    font-weight: 800;
}

.card-heading span {
    font-size: 12px;
    color: #88869a;
}

.person {
    padding: 18px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    border-bottom: 1px solid #f0eff4;
    transition: .2s;
}

.person:last-child {
    border-bottom: none;
}

.person:hover {
    background: #faf9ff;
}

.person-info {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

.person-info img {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #eee9ff;
}

.person-name {
    min-width: 0;
}

.person-name a {
    color: #222136;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
}

.person-name a:hover {
    color: #7955ed;
}

.person-name p {
    font-size: 12px;
    color: #9290a2;
    margin-top: 5px;
}

.actions {
    display: flex;
    align-items: center;
    gap: 9px;
}

.btn {
    border: none;
    border-radius: 10px;
    padding: 11px 17px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    transition: .2s;
    font-family: inherit;
}

.btn-follow {
    background: #7955ed;
    color: white;
}

.btn-follow:hover {
    background: #6240d3;
}

.btn-message {
    background: #f0edff;
    color: #7955ed;
}

.btn-message:hover {
    background: #e6e0ff;
}

.empty {
    text-align: center;
    padding: 75px 20px;
}

.empty i {
    font-size: 38px;
    color: #b7a6f8;
    margin-bottom: 18px;
}

.empty h3 {
    font-size: 17px;
    margin-bottom: 8px;
}

.empty p {
    color: #9290a2;
    font-size: 13px;
}

.empty a {
    display: inline-block;
    margin-top: 20px;
    background: #7955ed;
    color: white;
    padding: 12px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

.menu-btn {
    display: none;
    border: none;
    background: #7955ed;
    color: white;
    padding: 10px 13px;
    border-radius: 9px;
    font-size: 17px;
}

@media(max-width: 900px) {
    .main {
        padding: 35px 25px;
    }
}

@media(max-width: 650px) {
    .sidebar {
        transform: translateX(-100%);
        transition: .25s;
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
        padding: 25px 15px;
    }

    .menu-btn {
        display: block;
    }

    .top-heading {
        gap: 12px;
    }

    .heading-text h1 {
        font-size: 24px;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 15px 12px;
        gap: 10px;
    }

    .stat-icon {
        width: 40px;
        height: 40px;
        font-size: 16px;
    }

    .stat-card h3 {
        font-size: 19px;
    }

    .stat-card p {
        font-size: 10px;
    }

    .card-heading {
        padding: 20px 16px;
    }

    .person {
        padding: 15px;
    }

    .person-info {
        gap: 10px;
    }

    .person-info img {
        width: 45px;
        height: 45px;
    }

    .person-name a {
        font-size: 12px;
    }

    .person-name p {
        font-size: 10px;
    }

    .btn {
        padding: 10px 11px;
        font-size: 10px;
    }
}

@media(max-width: 390px) {
    .person {
        align-items: flex-start;
    }

    .actions {
        flex-direction: column;
        align-items: stretch;
    }

    .btn {
        white-space: nowrap;
    }
}
</style>
</head>

<body>

<aside class="sidebar" id="sidebar">

    <div class="logo">Vlast<span>.</span></div>

    <nav class="nav-links">
        <a href="home.php">
            <i class="fa-solid fa-house"></i> Home
        </a>

        <a href="explore_user.php">
            <i class="fa-solid fa-compass"></i> Explore
        </a>

        <a href="followers.php">
            <i class="fa-solid fa-user-group"></i> Followers
        </a>

        <a href="following.php" class="active">
            <i class="fa-solid fa-user-check"></i> Following
        </a>

        <a href="messages.php">
            <i class="fa-solid fa-envelope"></i> Messages
        </a>

        <a href="notifications.php">
            <i class="fa-solid fa-bell"></i> Notifications
        </a>

        <a href="user_profile.php">
            <i class="fa-solid fa-user"></i> My Profile
        </a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>

</aside>

<main class="main">

    <div class="top-heading">

        <div class="heading-text">
            <h1>Following</h1>
            <p>People you're connected with on Vlast.</p>
        </div>

        <button class="menu-btn" onclick="toggleSidebar()" type="button">
            <i class="fa-solid fa-bars"></i>
        </button>

    </div>

    <section class="stats">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-user-check"></i>
            </div>

            <div>
                <h3><?php echo $countFollowing; ?></h3>
                <p>Following</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-heart"></i>
            </div>

            <div>
                <h3><?php echo $countFollowBack; ?></h3>
                <p>Following you back</p>
            </div>
        </div>

    </section>

    <section class="content-card">

        <div class="card-heading">
            <h2>People you're following</h2>
            <span><?php echo $countFollowing; ?> people</span>
        </div>

        <?php if (empty($following)): ?>

            <div class="empty">
                <i class="fa-solid fa-user-group"></i>
                <h3>You're not following anyone yet</h3>
                <p>Explore Vlast and connect with people you know.</p>
                <a href="explore_user.php">Explore people</a>
            </div>

        <?php else: ?>

            <?php foreach ($following as $person): ?>

                <?php
                    $personId = (int)$person['id'];
                    $fullName = trim($person['first_name'] . ' ' . $person['last_name']);

                    $picture = trim((string)($person['picturepr'] ?? ''));

                    if ($picture !== '') {
                        $picturePath = 'image/' . basename($picture);
                    } else {
                        $picturePath = 'https://placehold.co/100x100?text=User';
                    }
                ?>

                <div class="person">

                    <div class="person-info">

                        <a href="other_users_pp.php?id=<?php echo $personId; ?>">
                            <img
                                src="<?php echo h($picturePath); ?>"
                                alt="Profile picture"
                                onerror="this.src='https://placehold.co/100x100?text=User';"
                            >
                        </a>

                        <div class="person-name">
                            <a href="other_users_pp.php?id=<?php echo $personId; ?>">
                                <?php echo h($fullName); ?>
                            </a>

                            <p>
                                <?php
                                echo ((int)$person['follows_back'] === 1)
                                    ? 'Follows you'
                                    : 'Does not follow you back';
                                ?>
                            </p>
                        </div>

                    </div>

                    <div class="actions">

                        <?php if ((int)$person['follows_back'] === 1): ?>

                            <a class="btn btn-message"
                               href="messages.php?user_id=<?php echo $personId; ?>">
                                <i class="fa-solid fa-paper-plane"></i>
                                Message
                            </a>

                        <?php else: ?>

                            <form method="POST" action="following.php">
                                <input type="hidden" name="follow_back_id"
                                       value="<?php echo $personId; ?>">

                                <button type="submit" name="follow_back"
                                        class="btn btn-follow">
                                    <i class="fa-solid fa-user-plus"></i>
                                    Follow Back
                                </button>
                            </form>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}
</script>

</body>
</html>
