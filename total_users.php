
<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "social_media";

$connection = new mysqli($servername, $username, $password, $dbname);

if ($connection->connect_error) {
    die("Database connection failed.");
}

$connection->set_charset("utf8mb4");

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $connection->prepare("
        SELECT * FROM user_details
        WHERE first_name LIKE ?
        OR last_name LIKE ?
        OR email LIKE ?
        ORDER BY id DESC
    ");

    $term = "%".$search."%";
    $stmt->bind_param("sss", $term, $term, $term);
    $stmt->execute();
    $select_query = $stmt->get_result();
} else {
    $select_query = $connection->query("
        SELECT * FROM user_details ORDER BY id DESC
    ");
}

$totalUsers = $connection->query("SELECT COUNT(*) AS total FROM user_details")->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Vlast | User Management</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<script src="theme.js"></script>
<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    background:#f8f8fc;
    color:#24243a;
    font-family:'DM Sans',sans-serif;
}

a{
    text-decoration:none;
    color:inherit;
}

button,input{
    font-family:inherit;
}

/* SIDEBAR */

.sidebar{
    position:fixed;
    top:0;
    left:0;
    width:250px;
    height:100vh;
    background:#17172b;
    padding:27px 19px;
    display:flex;
    flex-direction:column;
    z-index:1000;
}

.brand{
    display:flex;
    align-items:center;
    gap:11px;
    padding:0 10px;
    margin-bottom:52px;
}

.brand-icon{
    width:38px;
    height:38px;
    border-radius:12px;
    background:#7655f6;
    display:grid;
    place-items:center;
    color:white;
}

.brand h2{
    color:white;
    font-family:'Manrope',sans-serif;
    font-size:24px;
    letter-spacing:-1px;
}

.brand h2 span{
    color:#9c86ff;
}

.nav-heading{
    color:#66667f;
    font-size:10px;
    font-weight:800;
    letter-spacing:1.5px;
    padding:0 12px;
    margin-bottom:13px;
}

.nav-menu{
    display:flex;
    flex-direction:column;
    gap:7px;
}

.nav-menu a{
    display:flex;
    align-items:center;
    gap:14px;
    padding:13px 14px;
    border-radius:9px;
    color:#9696ad;
    font-size:12px;
    font-weight:600;
    transition:.2s;
}

.nav-menu a i{
    width:19px;
}

.nav-menu a:hover{
    background:#25253e;
    color:white;
}

.nav-menu a.active{
    background:linear-gradient(110deg,#7655f6,#6040db);
    color:white;
}

.nav-group{
    margin-top:35px;
}

.sidebar-bottom{
    margin-top:auto;
    border-top:1px solid #303047;
    padding-top:15px;
}

/* MAIN */

.main{
    margin-left:250px;
    padding:0 40px 40px;
}

/* HEADER */

.topbar{
    height:85px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    border-bottom:1px solid #ededf3;
    margin-bottom:35px;
}

.breadcrumb{
    font-size:12px;
    color:#a0a0b1;
}

.breadcrumb strong{
    color:#24243a;
}

.top-actions{
    display:flex;
    align-items:center;
    gap:20px;
}

.bell{
    width:40px;
    height:40px;
    background:white;
    border:1px solid #eeeef4;
    border-radius:9px;
    display:grid;
    place-items:center;
    color:#77778d;
}

.admin{
    display:flex;
    align-items:center;
    gap:10px;
    border-left:1px solid #eeeef4;
    padding-left:18px;
}

.admin-avatar{
    width:39px;
    height:39px;
    border-radius:50%;
    display:grid;
    place-items:center;
    background:#eae5ff;
    color:#7655f6;
}

.admin h4{
    font-size:11px;
}

.admin p{
    color:#9999aa;
    font-size:10px;
    margin-top:4px;
}

/* PAGE TITLE */

.page-heading{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:27px;
}

.page-heading h1{
    font-family:'Manrope',sans-serif;
    font-size:24px;
    font-weight:800;
    letter-spacing:-.8px;
}

.page-heading p{
    font-size:12px;
    color:#9999aa;
    margin-top:7px;
}

.add-button{
    padding:13px 18px;
    background:#7655f6;
    color:white;
    border-radius:8px;
    font-size:11px;
    font-weight:700;
}

/* SUMMARY */

.summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:17px;
    margin-bottom:25px;
}

.summary-card{
    background:white;
    border:1px solid #eeeef4;
    border-radius:12px;
    padding:20px;
    display:flex;
    align-items:center;
    gap:15px;
}

.summary-icon{
    width:44px;
    height:44px;
    border-radius:11px;
    background:#f0edff;
    color:#7655f6;
    display:grid;
    place-items:center;
    font-size:17px;
}

.summary-card h2{
    font-family:'Manrope',sans-serif;
    font-size:23px;
}

.summary-card p{
    color:#9999aa;
    font-size:11px;
    margin-top:4px;
}

/* TABLE PANEL */

.table-panel{
    background:white;
    border:1px solid #eeeef4;
    border-radius:13px;
    overflow:hidden;
}

.table-header{
    padding:23px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    border-bottom:1px solid #f0f0f5;
}

.table-header h3{
    font-family:'Manrope',sans-serif;
    font-size:15px;
}

.table-header p{
    color:#9999aa;
    font-size:10px;
    margin-top:5px;
}

.search-box{
    width:270px;
    height:40px;
    border:1px solid #eeeef4;
    background:#fafafd;
    display:flex;
    align-items:center;
    gap:10px;
    padding:0 13px;
    border-radius:8px;
    color:#9999aa;
}

.search-box input{
    width:100%;
    border:none;
    outline:none;
    background:transparent;
    font-size:11px;
}

/* TABLE */

.table-scroll{
    width:100%;
    overflow-x:auto;
}

table{
    width:100%;
    min-width:1100px;
    border-collapse:collapse;
    text-align:left;
}

thead{
    background:#fafafd;
}

th{
    color:#9999aa;
    font-size:10px;
    font-weight:700;
    padding:16px 17px;
    white-space:nowrap;
    text-transform:uppercase;
    letter-spacing:.5px;
}

td{
    padding:15px 17px;
    border-top:1px solid #f2f2f6;
    font-size:11px;
    color:#55556b;
    white-space:nowrap;
}

tbody tr:hover{
    background:#fcfbff;
}

.serial{
    color:#aaaabd;
}

.user{
    display:flex;
    align-items:center;
    gap:11px;
}

.user img,
.no-picture{
    width:38px;
    height:38px;
    border-radius:50%;
    object-fit:cover;
    background:#eeeaff;
    display:grid;
    place-items:center;
    color:#7655f6;
}

.user-name{
    font-weight:700;
    color:#303047;
    font-size:11px;
}

.user-email{
    color:#9999aa;
    font-size:10px;
    margin-top:4px;
}

/* ACTION BUTTONS */

.action-form{
    display:inline;
}

.action-btn{
    border:none;
    padding:8px 11px;
    border-radius:6px;
    font-size:10px;
    font-weight:700;
    cursor:pointer;
    transition:.2s;
    white-space:nowrap;
}

.suspend{
    color:#dc9140;
    background:#fff4e7;
}

.delete{
    color:#e05266;
    background:#fff0f1;
}

.deactivate{
    color:#77778d;
    background:#f0f0f5;
}

.activate{
    color:#1d9b6c;
    background:#e8f8f0;
}

.admin-btn{
    color:#7655f6;
    background:#f0edff;
}

.verify{
    color:#2989db;
    background:#eaf4ff;
}

.view{
    color:white;
    background:#7655f6;
}

.action-btn:hover{
    filter:brightness(.96);
    transform:translateY(-1px);
}

/* STATUS */

.status{
    padding:6px 10px;
    border-radius:20px;
    font-size:9px;
    font-weight:700;
}

.status-active{
    color:#20976c;
    background:#e7f8ef;
}

.status-inactive{
    color:#d28b3c;
    background:#fff3e4;
}

/* EMPTY */

.empty{
    text-align:center;
    padding:60px 20px;
    color:#9999aa;
}

.empty i{
    font-size:30px;
    margin-bottom:14px;
    color:#c5b9ff;
}

.empty h3{
    color:#45455d;
    font-size:14px;
    margin-bottom:7px;
}

.empty p{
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
    border:1px solid #0b0b0c;
    background:white;
    border-radius:8px;
    font-size:17px;
}

.overlay{
    display:none;
}

/* RESPONSIVE */

@media(max-width:1100px){
    .main{
        padding-left:24px;
        padding-right:24px;
    }

    .summary{
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:700px){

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
        padding:0 4px 10px;
    }

    .menu-toggle{
        display:block;
    }

    .topbar{
        height:12px;
        margin-bottom:5px;
    }

    .admin div:last-child{
        display:none;
    }

    .top-actions{
        gap:10px;
    }

    .page-heading h1{
        font-size:20px;
    }

    .page-heading{
        align-items:flex-start;
        gap:10px;
    }

    .add-button{
        font-size:10px;
        padding:11px;
    }

    .summary{
        gap:10px;
    }

    .summary-card{
        padding:13px;
        gap:9px;
    }

    .summary-icon{
        width:35px;
        height:35px;
        font-size:14px;
    }

    .summary-card h2{
        font-size:19px;
    }

    .table-header{
        align-items:flex-start;
        flex-direction:column;
    }

    .search-box{
        width:100%;
    }

    .footer{
        flex-wrap:wrap;
        gap:10px;
    }
}

</style>

</head>

<body>

<div class="overlay" id="overlay" onclick="toggleMenu()"></div>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
       
        <h2>Vlast<span>.</span></h2>
    </div>

    <div class="nav-heading">WORKSPACE</div>

    <nav class="nav-menu">

        <a href="admin_homepage.php">
            <i class="fa-solid fa-grid-2"></i>
            Dashboard
        </a>

        <a href="total_users.php" class="active">
            <i class="fa-solid fa-users"></i>
            User Management
        </a>

        <a href="home.php">
            <i class="fa-solid fa-layer-group"></i>
            Post Management
        </a>

        <a href="reports.php">
            <i class="fa-solid fa-chart-line"></i>
            Analytics & Reports
        </a>

        <a href="suspended_users.php">
            <i class="fa-regular fa-bell"></i>
           Suspended Users
        </a>

    </nav>

    <div class="nav-group">
        <div class="nav-heading">SYSTEM</div>

        <nav class="nav-menu">
              <a href="home.php">
                <i class="fa-solid fa-home"></i>
                Back to Home
            </a>
            <a href="settings.php">
                <i class="fa-solid fa-sliders"></i>
                Settings
            </a>
        </nav>
    </div>

    <div class="sidebar-bottom">
        <nav class="nav-menu">
            <a href="logout.php">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Sign out
            </a>
        </nav>
    </div>

</aside>

<!-- MAIN -->

<main class="main">

    <header class="topbar">

        <div style="display:flex;align-items:center;gap:12px;">
            <button class="menu-toggle" onclick="toggleMenu()">
                <i class="fa-solid fa-bars"></i>
            </button>



    </header>

    <!-- PAGE TITLE -->

    <section class="page-heading">

        <div>
            <h1>User Management</h1>
            <p>Manage, monitor and control your Vlast community.</p>
        </div>

        <a href="admin_homepage.php" class="add-button">
            <i class="fa-solid fa-arrow-left"></i>
            Dashboard
        </a>

    </section>

    <!-- SUMMARY -->

    <section class="summary">

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <h2><?php echo number_format($totalUsers); ?></h2>
                <p>Total registered users</p>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-user-check"></i>
            </div>
            <div>
                <h2><?php echo number_format($totalUsers); ?></h2>
                <p>Accounts in database</p>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <h2><i class="fa-solid fa-lock" style="font-size:17px;color:#7655f6;"></i></h2>
                <p>Account administration</p>
            </div>
        </div>

    </section>

    <!-- USERS TABLE -->

    <section class="table-panel">

        <div class="table-header">

            <div>
                <h3>All Members</h3>
                <p>Browse and manage registered Vlast accounts.</p>
            </div>

            <form method="GET" class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Search name or email..."
                    value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                >
                <?php if($search !== ''): ?>
                    <a href="total_users.php" title="Clear search">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                <?php endif; ?>
            </form>

        </div>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>SN</th>
                        <th>Member</th>
                        <th>Email Address</th>
                        <th>Suspend</th>
                        <th>Delete</th>
                       
                        <th>Activate</th>
                        <th>View</th>
                        <th>Admin</th>
                        <th>Verify</th>
                        <th>collect your blue thick</th>
                    </tr>
                </thead>

                <tbody>

                <?php

                $i = 1;

                if($select_query && mysqli_num_rows($select_query) > 0){

                    while($row = mysqli_fetch_assoc($select_query)){

                        $id = (int)$row['id'];

                        $firstName = htmlspecialchars($row['first_name'] ?? '', ENT_QUOTES, 'UTF-8');
                        $lastName = htmlspecialchars($row['last_name'] ?? '', ENT_QUOTES, 'UTF-8');
                        $email = htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8');

                        $picture = basename($row['picturepr'] ?? '');
                        $picturePath = "image/" . rawurlencode($picture);
if($_SERVER['REQUEST_METHOD'] == 'POST'){
                        if(isset($_POST['submit'])){
                            
                        }
}
                ?>

                    <tr>

                        <td class="serial">
                            <?php echo $i++; ?>
                        </td>

                        <td>
                            <div class="user">

                                <?php if($picture !== ''): ?>
                                    <img
                                        src="<?php echo htmlspecialchars($picturePath, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="Profile"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                                    >
                                    <div class="no-picture" style="display:none;">
                                        <i class="fa-solid fa-user"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="no-picture">
                                        <i class="fa-solid fa-user"></i>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <div class="user-name">
                                        <?php echo $firstName . " " . $lastName; ?>
                                    </div>
                                    
                                </div>

                            </div>
                        </td>

                        <td><?php echo $email; ?></td>


                        <td>
                            <?php

                            if($_SERVER['REQUEST_METHOD'] == 'POST'){
                          
                                if(isset($_POST['suspend'])){
                                    $idd = $_POST['suspendd'];
                                    $update = mysqli_query($connection,"UPDATE user_details SET suspend = '1' where id ='$idd'");
                                }
                                  if(isset($_POST['update'])){
                                    $up = $_POST['up'];
                                    $update_act = mysqli_query($connection,"UPDATE user_details SET suspend = '0' where id ='$up'");
                                }
                                    if(isset($_POST['make_admin'])){
                                    $admin = $_POST['admin'];
                                    $update_admin = mysqli_query($connection,"UPDATE user_details SET memes_admin = '1' where id ='$admin'");
                                }
                                     if(isset($_POST['verifyy'])){
                                    $user = $_POST['verify'];
                                    $verify_user = mysqli_query($connection,"UPDATE user_details SET verified = '1' where id ='$user'");
                                }


                            }
                             ?>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="suspendd" value="<?php echo $id; ?>">
                                <button class="action-btn suspend" name="suspend" type="submit">
                                    Suspend
                                </button>
                           
                        </td>

                        <td>
                            
                                 
                                <input type="hidden" name="delete" value="<?php echo $id; ?>">
                                <button class="action-btn delete" name="delete" type="submit">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            
                        </td>

                        

                        <td>
                        
                                <input type="hidden" name="up" value="<?php echo $id; ?>">
                                <button class="action-btn activate" name="update" type="submit">
                                    Activate
                                </button>
                     
                        </td>

                        <td>
                            <a class="action-btn view"
                               href="other_users_pp.php?id=<?php echo $id; ?>">
                                View
                            </a>
                        </td>

                        <td>
                           
                                <input type="hidden" name="admin" value="<?php echo $id; ?>">
                                <button class="action-btn admin-btn" name="make_admin" type="submit">
                                    <i class="fa-solid fa-shield"></i>
                                </button>
                     
                        </td>

                        <td>
                        
                                <input type="hidden" name="verify" value="<?php echo $id; ?>">
                                <button class="action-btn verify" name="verifyy" type="submit">
                                    <i class="fa-solid fa-circle-check"></i>
                                </button>
                          
                        </td>
                   


                    </tr>

                <?php
                    }

                }else{
                ?>

                    <tr>
                        <td colspan="10">
                            <div class="empty">
                                <i class="fa-solid fa-users-slash"></i>
                                <h3>No users found</h3>
                                <p>There are no matching accounts in your search.</p>
                            </div>
                        </td>
                    </tr>

                <?php
                }
                ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="footer">
        <span>© <?php echo date('Y'); ?> Vlast. All rights reserved.</span>
        <span>User Management Centre</span>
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
