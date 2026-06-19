<?php
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

$baseUrl = '../';
$activePage = 'students';
$currentUserId = (int) $_SESSION['user']['id'];

$student = null;
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'student_management';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if (!$mysqli->connect_error) {
    $query = 'SELECT students.id, students.user_id, CONCAT(students.first_name, " ", students.last_name) AS full_name, users.email, students.photo, students.department, classes.name AS class_name, students.date_of_birth, students.phone FROM students JOIN users ON students.user_id = users.id LEFT JOIN classes ON students.class_id = classes.id WHERE students.user_id = ? LIMIT 1';
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->bind_param('i', $currentUserId);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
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
        <title>Students | Student Management</title>
        <link href="<?= $baseUrl; ?>css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    </head>
    <body class="sb-nav-fixed">
        <?php include __DIR__ . '/../includes/header.php'; ?>
        <div id="layoutSidenav">
            <div id="layoutSidenav_nav">
                <?php include __DIR__ . '/../includes/sidebar.php'; ?>
            </div>
            <div id="layoutSidenav_content">
                <main class="container-fluid px-4 py-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <h1 class="h3 mb-1">My Profile</h1>
                            <p class="text-muted mb-0">Your student record and profile management.</p>
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Department</th>
                                            <th>Class</th>
                                            <th>Photo</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($student): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?= htmlspecialchars($student['department'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?= htmlspecialchars($student['class_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td>
                                                    <?php if (!empty($student['photo']) && file_exists(__DIR__ . '/../' . $student['photo'])): ?>
                                                        <img src="<?= htmlspecialchars($baseUrl . $student['photo'], ENT_QUOTES, 'UTF-8'); ?>" alt="Student photo" class="img-thumbnail" style="max-width: 60px;" />
                                                    <?php else: ?>
                                                        <span class="text-muted">No photo</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <a class="btn btn-sm btn-outline-primary" href="edit-student.php?id=<?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?>">Edit Profile</a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center">Student record not found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </main>
                <?php include __DIR__ . '/../includes/footer.php'; ?>
            </div>
        </div>
    </body>
</html>
