<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

$baseUrl = '../';
$activePage = 'students';
$isAdmin = $_SESSION['user']['role'] === 'admin';
$currentUserId = $_SESSION['user']['id'];

$errors = [];
$student = [
    'id' => 0,
    'user_id' => 0,
    'first_name' => '',
    'last_name' => '',
    'photo' => '',
    'email' => '',
    'name' => '',
    'department' => '',
    'class_id' => 0,
];
$classes = [];

$studentId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
if ($studentId <= 0) {
    header('Location: students.php');
    exit;
}

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'student_management';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_error) {
    $errors[] = 'Database connection failed.';
} else {
    $sql = 'SELECT students.id, students.user_id, students.first_name, students.last_name, students.photo, students.department, students.class_id, users.email, users.name FROM students JOIN users ON students.user_id = users.id WHERE students.id = ? LIMIT 1';
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $student = $row;
        } else {
            $errors[] = 'Student not found.';
        }
        $stmt->close();
    } else {
        $errors[] = 'Unable to load student data.';
    }

    if (empty($errors)) {
        if (!$isAdmin && $currentUserId !== $student['user_id']) {
            header('Location: students.php');
            exit;
        }

        $classQuery = 'SELECT id, name FROM classes ORDER BY name ASC';
        if ($classStmt = $mysqli->prepare($classQuery)) {
            $classStmt->execute();
            $classResult = $classStmt->get_result();
            while ($classRow = $classResult->fetch_assoc()) {
                $classes[] = $classRow;
            }
            $classStmt->close();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $photoPath = $student['photo'];
    $department = $student['department'];
    $classId = (int) ($student['class_id'] ?? 0);

    if ($name === '' || $email === '') {
        $errors[] = 'Name and email are required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if ($isAdmin) {
        $department = trim($_POST['department'] ?? '');
        $classId = isset($_POST['class_id']) ? (int) $_POST['class_id'] : 0;
        if ($department === '') {
            $errors[] = 'Department is required.';
        }
        if ($classId <= 0) {
            $errors[] = 'Please select a class.';
        }
    }

    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (!empty($_FILES['profileImage']['name'])) {
        $file = $_FILES['profileImage'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload profile image.';
        } else {
            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $fileType = finfo_file($fileInfo, $file['tmp_name']);
            finfo_close($fileInfo);
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            if (!in_array($fileType, $allowedTypes, true)) {
                $errors[] = 'Only JPG and PNG images are allowed.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Profile image must be smaller than 2MB.';
            } else {
                $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $safeName = preg_replace('/[^A-Za-z0-9_-]/', '', pathinfo($file['name'], PATHINFO_FILENAME));
                $uniqueName = $safeName . '_' . time() . '.' . $extension;
                $destination = $uploadDir . '/' . $uniqueName;
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $photoPath = 'uploads/' . $uniqueName;
                } else {
                    $errors[] = 'Unable to save uploaded image.';
                }
            }
        }
    }

    if (empty($errors)) {
        $query = 'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1';
        if ($stmt = $mysqli->prepare($query)) {
            $stmt->bind_param('si', $email, $student['user_id']);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = 'This email address is already in use.';
            }
            $stmt->close();
        }
    }

    if ($isAdmin && empty($errors)) {
        $classCheck = 'SELECT id FROM classes WHERE id = ? LIMIT 1';
        if ($classStmt = $mysqli->prepare($classCheck)) {
            $classStmt->bind_param('i', $classId);
            $classStmt->execute();
            $classStmt->store_result();
            if ($classStmt->num_rows === 0) {
                $errors[] = 'Selected class does not exist.';
            }
            $classStmt->close();
        }
    }

    if (empty($errors)) {
        $updateUser = 'UPDATE users SET name = ?, email = ? WHERE id = ?';
        if ($stmt = $mysqli->prepare($updateUser)) {
            $stmt->bind_param('ssi', $name, $email, $student['user_id']);
            $stmt->execute();
            $stmt->close();
        } else {
            $errors[] = 'Unable to update user information.';
        }
    }

    if (empty($errors)) {
        $nameParts = preg_split('/\s+/', $name);
        $firstName = $nameParts[0] ?? '';
        $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';
        if ($isAdmin) {
            $updateStudent = 'UPDATE students SET first_name = ?, last_name = ?, department = ?, class_id = ?, photo = ? WHERE id = ?';
            if ($stmt = $mysqli->prepare($updateStudent)) {
                $stmt->bind_param('sssisi', $firstName, $lastName, $department, $classId, $photoPath, $studentId);
                $stmt->execute();
                $stmt->close();
                header('Location: students.php?updated=1');
                exit;
            }
        } else {
            $updateStudent = 'UPDATE students SET first_name = ?, last_name = ?, photo = ? WHERE id = ?';
            if ($stmt = $mysqli->prepare($updateStudent)) {
                $stmt->bind_param('sssi', $firstName, $lastName, $photoPath, $studentId);
                $stmt->execute();
                $stmt->close();
                header('Location: students.php?updated=1');
                exit;
            }
        }
        $errors[] = 'Unable to update student record.';
    }

    if (empty($errors)) {
        $student['name'] = $name;
        $student['email'] = $email;
        $student['photo'] = $photoPath;
        $nameParts = preg_split('/\s+/', $name);
        $student['first_name'] = $nameParts[0] ?? '';
        $student['last_name'] = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Edit Student | Student Management</title>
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
                            <h1 class="h3 mb-1">Edit Student</h1>
                            <p class="text-muted mb-0">Update student information. Input values are pre-filled placeholders.</p>
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?id=' . $studentId, ENT_QUOTES, 'UTF-8'); ?>" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label" for="name">Name</label>
                                    <input class="form-control" id="name" name="name" type="text" value="<?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?>" required />
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="email">Email</label>
                                    <input class="form-control" id="email" name="email" type="email" value="<?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8'); ?>" required />
                                </div>
                                <?php if ($isAdmin): ?>
                                    <div class="mb-3">
                                        <label class="form-label" for="department">Department</label>
                                        <input class="form-control" id="department" name="department" type="text" value="<?= htmlspecialchars($student['department'], ENT_QUOTES, 'UTF-8'); ?>" required />
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="classId">Class</label>
                                        <select class="form-select" id="classId" name="class_id" required>
                                            <option value="" <?= empty($student['class_id']) ? 'selected' : ''; ?> disabled>Select class</option>
                                            <?php foreach ($classes as $classItem): ?>
                                                <option value="<?= htmlspecialchars($classItem['id'], ENT_QUOTES, 'UTF-8'); ?>" <?= (int)$student['class_id'] === (int)$classItem['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($classItem['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label class="form-label" for="profileImage">Profile Image</label>
                                    <input class="form-control" id="profileImage" name="profileImage" type="file" />
                                </div>
                                <div class="d-flex justify-content-end">
                                    <a class="btn btn-secondary me-2" href="students.php">Cancel</a>
                                    <button class="btn btn-primary" type="submit">Update Student</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </main>
                <?php include __DIR__ . '/../includes/footer.php'; ?>
            </div>
        </div>
    </body>
</html>
