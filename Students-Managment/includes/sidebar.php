<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Sidebar partial for Student Management System
$activePage = $activePage ?? '';
$userRole = $_SESSION['user']['role'] ?? '';
?>
<nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
    <div class="sb-sidenav-menu">
        <div class="nav">
            <?php if ($userRole === 'admin'): ?>
                <div class="sb-sidenav-menu-heading">Dashboard</div>
                <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : ''; ?>" href="<?= $baseUrl; ?>dashboard.php">
                    <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt"></i></div>
                    Dashboard
                </a>
                <div class="sb-sidenav-menu-heading">Students</div>
                <a class="nav-link <?= $activePage === 'students' ? 'active' : ''; ?>" href="<?= $baseUrl; ?>pages/students-list.php">
                    <div class="sb-nav-link-icon"><i class="fas fa-table"></i></div>
                    Students List
                </a>
                <a class="nav-link <?= $activePage === 'add-student' ? 'active' : ''; ?>" href="<?= $baseUrl; ?>pages/add-student.php">
                    <div class="sb-nav-link-icon"><i class="fas fa-user-plus"></i></div>
                    Add Student
                </a>
            <?php elseif ($userRole === 'student'): ?>
                <div class="sb-sidenav-menu-heading">Students</div>
                <a class="nav-link <?= $activePage === 'students' ? 'active' : ''; ?>" href="<?= $baseUrl; ?>pages/students.php">
                    <div class="sb-nav-link-icon"><i class="fas fa-user-graduate"></i></div>
                    My Profile
                </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="sb-sidenav-footer">
        <div class="small">Logged in as:</div>
        <div><?= htmlspecialchars($_SESSION['user']['name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?> (<?= htmlspecialchars(ucfirst($_SESSION['user']['role'] ?? 'user'), ENT_QUOTES, 'UTF-8'); ?>)</div>
    </div>
</nav>
