<?php
session_start();

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$loggedInUser = $_SESSION['user'];
$baseUrl = '';
$activePage = 'dashboard';

$totalStudents = 0;
$activeUsers = 0;
$pendingUploads = 0;

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'student_management';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_error) {
    error_log('Database connection failed: ' . $mysqli->connect_error);
} else {
    $query = 'SELECT COUNT(*) FROM students';
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->execute();
        $stmt->bind_result($totalStudents);
        $stmt->fetch();
        $stmt->close();
    }

    $query = 'SELECT COUNT(*) FROM users WHERE role = ?';
    if ($stmt = $mysqli->prepare($query)) {
        $role = 'student';
        $stmt->bind_param('s', $role);
        $stmt->execute();
        $stmt->bind_result($activeUsers);
        $stmt->fetch();
        $stmt->close();
    }

    $tableExists = false;
    if ($stmt = $mysqli->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ? LIMIT 1')) {
        $tableName = 'files';
        $stmt->bind_param('ss', $dbName, $tableName);
        $stmt->execute();
        $stmt->store_result();
        $tableExists = $stmt->num_rows === 1;
        $stmt->close();
    }

    if ($tableExists && $stmt = $mysqli->prepare('SELECT COUNT(*) FROM files')) {
        $stmt->execute();
        $stmt->bind_result($pendingUploads);
        $stmt->fetch();
        $stmt->close();
    }

    $mysqli->close();
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Dashboard | Student Management</title>
        <link href="css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    </head>
    <body class="sb-nav-fixed">
        <?php include __DIR__ . '/includes/header.php'; ?>
        <div id="layoutSidenav">
            <div id="layoutSidenav_nav">
                <?php include __DIR__ . '/includes/sidebar.php'; ?>
            </div>
            <div id="layoutSidenav_content">
                <main class="container-fluid px-4 py-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <h1 class="h3 mb-1">Admin Dashboard</h1>
                            <p class="text-muted mb-0"> Herat University , Computer Since Faculty  Student Management.</p>
                        </div>
                    </div>
                    <div class="row gx-4 gy-4">
                        <div class="col-xl-4 col-md-6">
                            <div class="card card-summary border-0 h-100 shadow-sm">
                                <div class="card-body">
                                    <div class="small text-uppercase text-muted">Total Students</div>
                                    <div class="h2"><?= htmlspecialchars($totalStudents, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <p class="text-muted mb-0">Placeholder metrics for future backend.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-6">
                            <div class="card card-summary border-0 h-100 shadow-sm">
                                <div class="card-body">
                                    <div class="small text-uppercase text-muted">Active Users</div>
                                    <div class="h2"><?= htmlspecialchars($activeUsers, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <p class="text-muted mb-0">Role-based access placeholders.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-6">
                            <div class="card card-summary border-0 h-100 shadow-sm">
                                <div class="card-body">
                                    <div class="small text-uppercase text-muted">Pending Uploads</div>
                                    <div class="h2"><?= htmlspecialchars($pendingUploads, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <p class="text-muted mb-0">Student file upload placeholders.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
                <?php include __DIR__ . '/includes/footer.php'; ?>
            </div>
        </div>
    </body>
</html>
