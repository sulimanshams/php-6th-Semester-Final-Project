<?php
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$baseUrl = '../';
$activePage = 'students';
$isAdmin = $_SESSION['user']['role'] === 'admin';
$currentUserId = (int) $_SESSION['user']['id'];

$limit = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) && (int) $_GET['page'] > 0 ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$messages = [];
if (!empty($_SESSION['student_created']) && $isAdmin) {
    $messages[] = sprintf('Student %s was created. Temporary password: %s', htmlspecialchars($_SESSION['student_created']['name'], ENT_QUOTES, 'UTF-8'), htmlspecialchars($_SESSION['student_created']['password'], ENT_QUOTES, 'UTF-8'));
    unset($_SESSION['student_created']);
}

if (isset($_GET['deleted'])) {
    $messages[] = 'Student record was deleted successfully.';
}

if (isset($_GET['updated'])) {
    $messages[] = 'Student profile was updated successfully.';
}

$students = [];
$totalStudents = 0;
$studentPlainPasswords = $_SESSION['student_passwords'] ?? [];
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'student_management';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if (!$mysqli->connect_error) {
    if (isset($_GET['export']) && $_GET['export'] === 'csv') {
        $exportQuery = 'SELECT students.first_name, students.last_name, students.phone, students.department, classes.name AS class_name FROM students JOIN users ON students.user_id = users.id LEFT JOIN classes ON students.class_id = classes.id ORDER BY students.created_at DESC';
        if ($exportStmt = $mysqli->prepare($exportQuery)) {
            $exportStmt->execute();
            $exportResult = $exportStmt->get_result();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="students.csv"');
            $output = fopen('php://output', 'w');
            fputcsv($output, ['first_name', 'last_name', 'phone', 'department', 'class_name']);
            while ($row = $exportResult->fetch_assoc()) {
                fputcsv($output, [
                    $row['first_name'],
                    $row['last_name'],
                    $row['phone'],
                    $row['department'],
                    $row['class_name'],
                ]);
            }
            fclose($output);
            $exportStmt->close();
            $mysqli->close();
            exit;
        }
    }

    $countSql = 'SELECT COUNT(*) FROM students JOIN users ON students.user_id = users.id';
    if ($countStmt = $mysqli->prepare($countSql)) {
        $countStmt->execute();
        $countStmt->bind_result($totalStudents);
        $countStmt->fetch();
        $countStmt->close();
    }

    $query = 'SELECT students.id, students.user_id AS student_user_id, students.first_name, students.last_name, students.phone, students.department, classes.name AS class_name FROM students JOIN users ON students.user_id = users.id LEFT JOIN classes ON students.class_id = classes.id ORDER BY students.created_at DESC LIMIT ? OFFSET ?';
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->bind_param('ii', $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
        $stmt->close();
    }

    $mysqli->close();
}

$totalPages = $totalStudents > 0 ? (int) ceil($totalStudents / $limit) : 1;
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Student List | Student Management</title>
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
                            <h1 class="h3 mb-1">Student List</h1>
                            <p class="text-muted mb-0">All registered students are shown here.</p>
                        </div>
                        <div>
                            <?php if ($isAdmin): ?>
                                <a href="add-student.php" class="btn btn-primary me-2"><i class="fas fa-plus me-1"></i>New Student</a>
                            <?php endif; ?>
                            <a href="?export=csv" class="btn btn-outline-secondary"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
                        </div>
                    </div>

                    <?php if (!empty($messages)): ?>
                        <div class="mb-3">
                            <?php foreach ($messages as $message): ?>
                                <div class="alert alert-success" role="alert">
                                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>First Name</th>
                                            <th>Last Name</th>
                                            <th>Phone</th>
                                            <th>Department</th>
                                            <th>Class Name</th>
                                            <?php if ($isAdmin): ?>
                                                <th>Password</th>
                                            <?php endif; ?>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($students) > 0): ?>
                                            <?php foreach ($students as $student): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <td><?= htmlspecialchars($student['first_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <td><?= htmlspecialchars($student['last_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <td><?= htmlspecialchars($student['phone'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <td><?= htmlspecialchars($student['department'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <td><?= htmlspecialchars($student['class_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <?php if ($isAdmin): ?>
                                                        <td><?= htmlspecialchars($studentPlainPasswords[$student['id']] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <?php endif; ?>
                                                    <td class="text-end">
                                                        <?php if ($isAdmin || (int) $student['student_user_id'] === $currentUserId): ?>
                                                            <a class="btn btn-sm btn-outline-primary me-1" href="edit-student.php?id=<?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?>">Edit</a>
                                                        <?php endif; ?>
                                                        <?php if ($isAdmin): ?>
                                                            <a class="btn btn-sm btn-outline-danger" href="delete-student.php?delete_id=<?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?>" onclick="return confirm('Are you sure you want to delete this student?');">Delete</a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="<?= $isAdmin ? 8 : 7; ?>" class="text-center">No students found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <nav class="d-flex justify-content-end mt-4" aria-label="Student pagination">
                                <ul class="pagination mb-0">
                                    <li class="page-item <?= $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?= max(1, $page - 1); ?>">Previous</a>
                                    </li>
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?= $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?= min($totalPages, $page + 1); ?>">Next</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </main>
                <?php include __DIR__ . '/../includes/footer.php'; ?>
            </div>
        </div>
    </body>
</html>
