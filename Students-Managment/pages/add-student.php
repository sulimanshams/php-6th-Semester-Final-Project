<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if (!isset($_SESSION['student_passwords']) || !is_array($_SESSION['student_passwords'])) {
    $_SESSION['student_passwords'] = [];
}

$baseUrl = '../';
$activePage = 'add-student';
$errors = [];
$classes = [];

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'student_management';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if (!$mysqli->connect_error) {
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

function generateTemporaryPassword(int $minLength = 8, int $maxLength = 10): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*()';
    $length = random_int($minLength, $maxLength);
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $password;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $dateOfBirth = trim($_POST['date_of_birth'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $classId = isset($_POST['class_id']) ? (int) $_POST['class_id'] : 0;
    $photoPath = '';

    if ($name === '') {
        $errors[] = 'Full name is required.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if ($dateOfBirth === '' || DateTime::createFromFormat('Y-m-d', $dateOfBirth) === false) {
        $errors[] = 'A valid date of birth is required.';
    }

    if ($phone === '' || !preg_match('/^[0-9\s+()\-]{7,20}$/', $phone)) {
        $errors[] = 'A valid phone number is required.';
    }

    if ($department === '') {
        $errors[] = 'Department is required.';
    }

    if ($classId <= 0) {
        $errors[] = 'Please select a class.';
    }

    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $errors[] = 'Unable to create upload directory.';
    }

    if (!empty($_FILES['profileImage']['name'])) {
        $file = $_FILES['profileImage'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload profile image.';
        } else {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $fileType = finfo_file($fileInfo, $file['tmp_name']);
            finfo_close($fileInfo);

            if (!in_array($fileType, $allowedTypes, true)) {
                $errors[] = 'Only JPG and PNG image files are allowed.';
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
        if ($mysqli->connect_error) {
            $errors[] = 'Database connection failed: ' . htmlspecialchars($mysqli->connect_error, ENT_QUOTES, 'UTF-8');
        } else {
            $query = 'SELECT id FROM users WHERE email = ? LIMIT 1';
            if ($stmt = $mysqli->prepare($query)) {
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $errors[] = 'This email address is already registered.';
                }
                $stmt->close();
            } else {
                $errors[] = 'Unable to prepare email validation query.';
            }

            $classCheck = 'SELECT id FROM classes WHERE id = ? LIMIT 1';
            if (empty($errors) && $classStmt = $mysqli->prepare($classCheck)) {
                $classStmt->bind_param('i', $classId);
                $classStmt->execute();
                $classStmt->store_result();
                if ($classStmt->num_rows === 0) {
                    $errors[] = 'Selected class does not exist.';
                }
                $classStmt->close();
            }

            if (empty($errors)) {
                $generatedPassword = generateTemporaryPassword();
                $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);
                $role = 'student';

                $insertUser = 'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)';
                if ($stmt = $mysqli->prepare($insertUser)) {
                    $stmt->bind_param('ssss', $name, $email, $passwordHash, $role);
                    if ($stmt->execute()) {
                        $userId = $stmt->insert_id;
                        $stmt->close();

                        $nameParts = preg_split('/\s+/', $name);
                        $firstName = $nameParts[0] ?? '';
                        $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';
                        $createdAt = date('Y-m-d H:i:s');

                        $insertStudent = 'INSERT INTO students (user_id, first_name, last_name, date_of_birth, phone, department, class_id, photo, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
                        if ($stmt = $mysqli->prepare($insertStudent)) {
                            $stmt->bind_param('issssssis', $userId, $firstName, $lastName, $dateOfBirth, $phone, $department, $classId, $photoPath, $createdAt);
                            if ($stmt->execute()) {
                                $studentId = $stmt->insert_id;
                                $_SESSION['student_created'] = [
                                    'name' => $name,
                                    'password' => $generatedPassword,
                                ];
                                $_SESSION['student_passwords'][$studentId] = $generatedPassword;
                                $stmt->close();
                                $mysqli->close();
                                header('Location: student-list.php');
                                exit;
                            }
                            $errors[] = 'Unable to create student record.';
                            $stmt->close();
                        } else {
                            $errors[] = 'Unable to prepare student insert query.';
                        }
                    } else {
                        $errors[] = 'Unable to create user account.';
                        $stmt->close();
                    }
                } else {
                    $errors[] = 'Unable to prepare user insert query.';
                }
            }

            $mysqli->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Add Student | Student Management</title>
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
                            <h1 class="h3 mb-1">Add Student</h1>
                            <p class="text-muted mb-0">Register a new student record.</p>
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
                            <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>" enctype="multipart/form-data">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="name">Full Name</label>
                                        <input class="form-control" id="name" name="name" type="text" placeholder="Enter full name" value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="email">Email</label>
                                        <input class="form-control" id="email" name="email" type="email" placeholder="student@example.edu" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="dateOfBirth">Date of Birth</label>
                                        <input class="form-control" id="dateOfBirth" name="date_of_birth" type="date" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="phone">Phone</label>
                                        <input class="form-control" id="phone" name="phone" type="tel" placeholder="+1234567890" value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="department">Department</label>
                                        <input class="form-control" id="department" name="department" type="text" placeholder="Enter department" value="<?= htmlspecialchars($_POST['department'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="classId">Class</label>
                                        <select class="form-select" id="classId" name="class_id" required>
                                            <option value="" <?= empty($_POST['class_id']) ? 'selected' : ''; ?> disabled>Select class</option>
                                            <?php foreach ($classes as $classItem): ?>
                                                <option value="<?= htmlspecialchars($classItem['id'], ENT_QUOTES, 'UTF-8'); ?>" <?= (int)($_POST['class_id'] ?? 0) === (int)$classItem['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($classItem['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="profileImage">Profile Image</label>
                                        <input class="form-control" id="profileImage" name="profileImage" type="file" accept="image/jpeg,image/png" />
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end mt-4">
                                    <a class="btn btn-secondary me-2" href="student-list.php">Cancel</a>
                                    <button class="btn btn-primary" type="submit">Save Student</button>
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
