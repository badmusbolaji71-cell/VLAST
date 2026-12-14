
<?php
session_start();

$connection = new mysqli("localhost", "root", "", "social_media");

if ($connection->connect_error) {
    die("Database connection failed.");
}

$connection->set_charset("utf8mb4");

// TOTAL POSTS
$se = "SELECT COUNT(*) AS total FROM user_post";
$result = mysqli_query($connection, $se);
$row = mysqli_fetch_assoc($result);
$totalPosts = $row['total'] ?? 0;

// TOTAL USERS
$ses = "SELECT COUNT(*) AS total FROM user_details";
$results = mysqli_query($connection, $ses);
$rows = mysqli_fetch_assoc($results);
$totalUsers = $rows['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Vlast | Admin Dashboard</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
rel="stylesheet">
<script src="theme.js"></script>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

body{
    background:#f5f6fa;
    color:#202334;
}

a{
    text-decoration:none;
    color:inherit;
}

/* SIDEBAR */

.sidebar{
    width:255px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    background:#171a2b;
    padding:28px 18px;
    color:white;
    display:flex;
    flex-direction:column;
    z-index:1000;
}

.logo{
    font-size:27px;
    font-weight:800;
    letter-spacing:-1px;
    padding:0 14px;
    margin-bottom:45px;
}

.logo span{
    color:#7965ff;
}

.admin-label{
    color:#777d98;
    font-size:11px;
    font-weight:700;
    padding:0 14px;
    margin-bottom:15px;
    letter-spacing:1.5px;
}

.nav-links{
    display:flex;
    flex-direction:column;
    gap:8px;
}

.nav-links a{
    padding:14px;
    border-radius:9px;
    color:#a5a9bd;
    display:flex;
    align-items:center;
    gap:14px;
    font-size:13px;
    font-weight:600;
    transition:.3s;
}

.nav-links a i{
    width:19px;
    font-size:16px;
}

.nav-links a:hover,
.nav-links a.active{
    background:#292d45;
    color:white;
}

.nav-links a.active{
    border-left:3px solid #7965ff;
}

.sidebar-bottom{
    margin-top:auto;
    border-top:1px solid #30334a;
    padding-top:20px;
}

/* MAIN */

.main{
    margin-left:255px;
    padding:30px 35px;
}

/* TOPBAR */

.topbar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:38px;
}

.welcome h2{
    font-size:24px;
    font-weight:800;
}

.welcome p{
    color:#9295a5;
    font-size:13px;
    margin-top:7px;
}

.top-right{
    display:flex;
    align-items:center;
    gap:22px;
}

.search{
    background:white;
    border:1px solid #ebedf2;
    padding:12px 15px;
    border-radius:9px;
    display:flex;
    gap:10px;
    width:230px;
}

.search input{
    border:none;
    outline:none;
    width:100%;
    font-size:12px;
}

.notification{
    width:42px;
    height:42px;
    border-radius:10px;
    background:white;
    display:grid;
    place-items:center;
    color:#555b70;
    position:relative;
}

.notification span{
    position:absolute;
    width:7px;
    height:7px;
    border-radius:50%;
    background:#ff5252;
    top:9px;
    right:9px;
}

.admin-profile{
    display:flex;
    align-items:center;
    gap:10px;
}

.admin-avatar,.admin-profile img{
    width:40px;
    height:40px;
    border-radius:50%;
    background:#7965ff;
    display:grid;
    place-items:center;
    color:white;
}

.admin-profile h4{
    font-size:12px;
}

.admin-profile p{
    font-size:10px;
    color:#999;
    margin-top:4px;
}

/* PAGE INTRO */

.page-intro{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.page-intro h3{
    font-size:18px;
    font-weight:800;
}

.page-intro p{
    font-size:12px;
    color:#999;
    margin-top:7px;
}

.date-label{
    background:white;
    padding:12px 15px;
    border:1px solid #eceef3;
    border-radius:8px;
    font-size:12px;
    color:#777;
}

/* STATISTICS */

.stats{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:18px;
    margin-bottom:30px;
}

.stat-card{
    background:white;
    padding:23px;
    border-radius:13px;
    border:1px solid #eceef3;
    transition:.3s;
}

.stat-card:hover{
    transform:translateY(-4px);
    box-shadow:0 10px 25px rgba(0,0,0,.04);
}

.stat-top{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:23px;
}

.stat-icon{
    width:43px;
    height:43px;
    border-radius:11px;
    display:grid;
    place-items:center;
    font-size:17px;
}

.purple{background:#efecff;color:#7965ff;}
.blue{background:#e8f3ff;color:#3289e8;}
.green{background:#e5f9f0;color:#20b87a;}
.orange{background:#fff1e6;color:#f29b45;}

.stat-card h1{
    font-size:29px;
    font-weight:800;
}

.stat-card p{
    color:#9295a5;
    font-size:12px;
    margin-top:7px;
    font-weight:500;
}

/* CONTENT GRID */

.content-grid{
    display:grid;
    grid-template-columns:1.5fr 1fr;
    gap:20px;
    margin-bottom:25px;
}

.panel{
    background:white;
    border:1px solid #eceef3;
    border-radius:13px;
    padding:24px;
}

.panel-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:25px;
}

.panel-header h3{
    font-size:15px;
    font-weight:800;
}

.panel-header a{
    color:#7965ff;
    font-size:11px;
    font-weight:700;
}

/* QUICK ACTIONS */

.actions{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px;
}

.action{
    padding:19px;
    border:1px solid #eeeef3;
    border-radius:11px;
    transition:.3s;
}

.action:hover{
    border-color:#7965ff;
    background:#faf9ff;
}

.action i{
    color:#7965ff;
    font-size:20px;
    margin-bottom:15px;
}

.action h4{
    font-size:12px;
    margin-bottom:7px;
}

.action p{
    font-size:10px;
    color:#999;
    line-height:1.6;
}

/* ACTIVITY */

.activity{
    display:flex;
    align-items:flex-start;
    gap:13px;
    padding:14px 0;
    border-bottom:1px solid #f0f0f3;
}

.activity:last-child{
    border:none;
}

.activity-icon{
    width:35px;
    height:35px;
    border-radius:50%;
    display:grid;
    place-items:center;
    background:#efecff;
    color:#7965ff;
    flex-shrink:0;
}

.activity h4{
    font-size:11px;
    margin-bottom:5px;
}

.activity p{
    font-size:10px;
    color:#999;
}

/* BOTTOM PANEL */

.bottom-panel{
    background:#171a2b;
    border-radius:14px;
    padding:27px;
    color:white;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.bottom-panel h3{
    font-size:17px;
    margin-bottom:8px;
}

.bottom-panel p{
    color:#a5a9bd;
    font-size:11px;
}

.bottom-panel a{
    background:#7965ff;
    color:white;
    padding:13px 19px;
    border-radius:8px;
    font-size:11px;
    font-weight:700;
}

/* MOBILE */

.menu-btn{
    display:none;
    border:none;
    background:white;
    font-size:20px;
    padding:10px;
    border-radius:8px;
}

.overlay{
    display:none;
}

@media(max-width:1100px){
    .stats{
        grid-template-columns:repeat(2,1fr);
    }

    .content-grid{
        grid-template-columns:1fr;
    }
}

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
        background:rgba(0,0,0,.5);
        z-index:999;
    }

    .main{
        margin-left:0;
        padding:20px 15px;
    }

    .menu-btn{
        display:block;
    }

    .topbar{
        gap:12px;
    }

    .top-right{
        gap:10px;
    }

    .search{
        display:none;
    }

    .admin-profile div:last-child{
        display:none;
    }

    .welcome h2{
        font-size:17px;
    }

    .page-intro h3{
        font-size:16px;
    }

    .date-label{
        display:none;
    }

    .stats{
        gap:12px;
    }

    .stat-card{
        padding:17px;
    }

    .stat-card h1{
        font-size:23px;
    }

    .panel{
        padding:18px;
    }

    .bottom-panel{
        gap:15px;
        flex-direction:column;
        align-items:flex-start;
    }
}

@media(max-width:380px){
    .stats{
        grid-template-columns:1fr;
    }
}

</style>
</head>

<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="logo">Vlast<span>.</span></div>

    <div class="admin-label">MAIN MENU</div>

    <nav class="nav-links">

        <a href="admin_homepage.php" class="active">
            <i class="fa-solid fa-chart-pie"></i>
            Dashboard
        </a>

        <a href="total_users.php">
            <i class="fa-solid fa-users"></i>
            Users
        </a>

        <a href="home.php">
            <i class="fa-solid fa-square-plus"></i>
            Posts
        </a>

        <a href="reports.php">
            <i class="fa-solid fa-chart-column"></i>
            Reports
        </a>

        <a href="notification.php">
            <i class="fa-regular fa-bell"></i>
            Notifications
        </a>

    </nav>

    <div class="admin-label" style="margin-top:35px;">
        PREFERENCES
    </div>

    <nav class="nav-links">

        <a href="home.php">
            <i class="fa-solid fa-home"></i>
            Back to Home
        </a>

    </nav>

    <div class="sidebar-bottom">

        <nav class="nav-links">

            <a href="login.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                Logout
            </a>

        </nav>

    </div>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <header class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">

            <button class="menu-btn" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="welcome">
                <?php
                $currentUserId = $_SESSION['id'];
                $admin = mysqli_fetch_assoc(mysqli_query($connection,"SELECT * from user_details where id = '$currentUserId'"));
                ?>
               
                <h2>Admin Dashboard</h2>
                <p>Welcome back,Admin <?php echo $admin['first_name']?>.</p>
            </div>

        </div>

        <div class="top-right">

            <div class="search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Search dashboard...">
            </div>

            <a href="notifications.php" class="notification">
                <i class="fa-regular fa-bell"></i>
                <span></span>
            </a>

            <div class="admin-profile">

                <div class="admin-avatar">
                         <img src="image/<?php echo $admin['picturepr']?>" alt="">
                </div>

                <div>
                    <h4>Administrator</h4>
                    <p>Super Admin</p>
                </div>

            </div>

        </div>

    </header>

    <section class="page-intro">

        <div>
            <h3>Overview</h3>
            <p>Track VLAST performance.</p>
        </div>

        <div class="date-label">
            <i class="fa-regular fa-calendar"></i>
            Admin Overview
        </div>

    </section>

    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat-card">

            <div class="stat-top">
                <div class="stat-icon purple">
                    <i class="fa-solid fa-users"></i>
                </div>
                <i class="fa-solid fa-ellipsis"></i>
            </div>

            <h1><?php echo number_format($totalUsers); ?></h1>
            <p>Total Users</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <div class="stat-icon blue">
                    <i class="fa-solid fa-square-plus"></i>
                </div>
                <i class="fa-solid fa-ellipsis"></i>
            </div>

            <h1><?php echo number_format($totalPosts); ?></h1>
            <p>Total Posts</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <div class="stat-icon green">
                    <i class="fa-solid fa-heart"></i>
                </div>
                <i class="fa-solid fa-ellipsis"></i>
            </div>

            <h1>--</h1>
            <p>Total Likes</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <div class="stat-icon orange">
                    <i class="fa-solid fa-comments"></i>
                </div>
                <i class="fa-solid fa-ellipsis"></i>
            </div>

            <h1>--</h1>
            <p>Total Comments</p>

        </div>

    </section>

    <!-- QUICK ACTIONS AND ACTIVITY -->

    <section class="content-grid">

        <div class="panel">

            <div class="panel-header">
                <h3>Quick Actions</h3>
            </div>

            <div class="actions">

                <a href="total_users.php" class="action">
                    <i class="fa-solid fa-users"></i>
                    <h4>Manage Users</h4>
                    <p>View and manage registered Vlast users.</p>
                </a>

                <a href="total_posts.php" class="action">
                    <i class="fa-solid fa-images"></i>
                    <h4>Manage Posts</h4>
                    <p>View and manage posts on your platform.</p>
                </a>

                <a href="reports.php" class="action">
                    <i class="fa-solid fa-chart-line"></i>
                    <h4>View Reports</h4>
                    <p>Monitor platform statistics and reports.</p>
                </a>

                <a href="notifications.php" class="action">
                    <i class="fa-solid fa-bell"></i>
                    <h4>Notifications</h4>
                    <p>View platform notifications and updates.</p>
                </a>

            </div>

        </div>

        <div class="panel">

            <div class="panel-header">
                <h3>Platform Activity</h3>
                <a href="#">View All</a>
            </div>

            <div class="activity">

                <div class="activity-icon">
                    <i class="fa-solid fa-user-plus"></i>
                </div>

                <div>
                    <h4>User Management</h4>
                    <p>Monitor newly registered users.</p>
                </div>

            </div>

            <div class="activity">

                <div class="activity-icon">
                    <i class="fa-solid fa-image"></i>
                </div>

                <div>
                    <h4>Post Management</h4>
                    <p>Keep track of posts shared on Vlast.</p>
                </div>

            </div>

            <div class="activity">

                <div class="activity-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <div>
                    <h4>Platform Security</h4>
                    <p>Keep your community safe and secure.</p>
                </div>

            </div>

            <div class="activity">

                <div class="activity-icon">
                    <i class="fa-solid fa-chart-simple"></i>
                </div>

                <div>
                    <h4>Platform Overview</h4>
                    <p>Review your platform's growth.</p>
                </div>

            </div>

        </div>

    </section>

    <!-- BOTTOM BANNER -->

    <section class="bottom-panel">

        <div>
            <h3>Welcome to Vlast Administration</h3>
            <p>Manage your community, monitor activity and keep Vlast running smoothly.</p>
        </div>

        <a href="total_users.php">
            Manage Community
            <i class="fa-solid fa-arrow-right"></i>
        </a>

    </section>

</main>

<script>

function toggleSidebar(){

    document.getElementById("sidebar").classList.toggle("show");

    document.getElementById("overlay").classList.toggle("show");

}

</script>

</body>
</html>
