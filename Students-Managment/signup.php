<?php
session_start();

$baseUrl = rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/';
$signupError = '';
$signupSuccess = false;
$name = '';
$email = '';
$role = 'student';

if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header('Location: ' . $baseUrl . 'pages/student-list.php');
        exit;
    }

    header('Location: ' . $baseUrl . 'pages/students.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? 'student');

    if ($name === '' || $email === '' || $password === '' || $role === '') {
        $signupError = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $signupError = 'Please enter a valid email address.';
    } elseif (!in_array($role, ['admin', 'student'], true)) {
        $signupError = 'Invalid role selected.';
    } else {
        $dbHost = 'localhost';
        $dbUser = 'root';
        $dbPass = '';
        $dbName = 'student_management';

        $mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
        if ($mysqli->connect_error) {
            die('Database connection failed: ' . htmlspecialchars($mysqli->connect_error, ENT_QUOTES, 'UTF-8'));
        }

        $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $signupError = 'This email is already registered.';
            }

            $stmt->close();
        } else {
            $signupError = 'Unable to validate email address.';
        }

        if ($signupError === '') {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssss', $name, $email, $hashedPassword, $role);
                if ($stmt->execute()) {
                    $userId = $stmt->insert_id;
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => $userId,
                        'name' => $name,
                        'role' => $role,
                    ];

                    if ($role === 'admin') {
                        header('Location: ' . $baseUrl . 'pages/student-list.php');
                        exit;
                    }

                    header('Location: ' . $baseUrl . 'pages/students.php');
                    exit;
                }

                $signupError = 'Unable to create account. Please try again.';
                $stmt->close();
            } else {
                $signupError = 'Unable to prepare account creation.';
            }
        }

        $mysqli->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Signup | Student Management</title>
        <link href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    </head>
    <body class="bg-primary">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card shadow-lg border-0 rounded-lg">
                        <div class="card-header text-center">
                            <h3 class="my-3">Create a new account</h3>
                            <p class="text-muted mb-0">Register as an admin or student and sign in automatically.</p>
                        </div>
                        <div class="card-body">
                            <?php if ($signupError !== ''): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?= htmlspecialchars($signupError, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                            <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="form-floating mb-3">
                                    <input class="form-control" id="inputName" name="name" type="text" placeholder="Full name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" required />
                                    <label for="inputName">Full Name</label>
                                </div>
                                <div class="form-floating mb-3">
                                    <input class="form-control" id="inputEmail" name="email" type="email" placeholder="name@example.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required />
                                    <label for="inputEmail">Email address</label>
                                </div>
                                <div class="form-floating mb-3">
                                    <input class="form-control" id="inputPassword" name="password" type="password" placeholder="Password" required />
                                    <label for="inputPassword">Password</label>
                                </div>
                                <div class="mb-3">
                                    <label for="selectRole" class="form-label">Role</label>
                                    <select class="form-select" id="selectRole" name="role" required>
                                        <option value="student" <?= $role === 'student' ? 'selected' : ''; ?>>Student</option>
                                        <option value="admin" <?= $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </div>
                                <div class="d-grid mb-3">
                                    <button class="btn btn-primary" type="submit">Sign Up</button>
                                </div>
                            </form>
                        </div>
                        <div class="card-footer text-center py-3">
                            <div class="small">
                                Already have an account? <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>login.php">Login here</a>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
