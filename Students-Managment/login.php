<?php
session_start();

$baseUrl = rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/';
$loginError = '';

if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header('Location: ' . $baseUrl . 'pages/student-list.php');
        exit;
    }

    header('Location: ' . $baseUrl . 'pages/students.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $loginError = 'Invalid credentials';
    } else {
        $dbHost = 'localhost';
        $dbUser = 'root';
        $dbPass = '';
        $dbName = 'student_management';

        $mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
        if ($mysqli->connect_error) {
            die('Database connection failed: ' . htmlspecialchars($mysqli->connect_error, ENT_QUOTES, 'UTF-8'));
        }

        $stmt = $mysqli->prepare('SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 1) {
                $stmt->bind_result($userId, $userName, $storedPassword, $userRole);
                $stmt->fetch();

                if (password_verify($password, $storedPassword)) {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => $userId,
                        'name' => $userName,
                        'role' => $userRole,
                    ];

                    if ($userRole === 'admin') {
                        header('Location: ' . $baseUrl . 'pages/students-list.php');
                        exit;
                    }

                    header('Location: ' . $baseUrl . 'pages/students.php');
                    exit;
                }
            }

            $loginError = 'Invalid credentials';
            $stmt->close();
        } else {
            $loginError = 'Unable to prepare login request.';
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
        <title>Login | Student Management</title>
        <link href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    </head>
    <body class="bg-primary">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-5">
                    <div class="card shadow-lg border-0 rounded-lg">
                        <div class="card-header text-center">
                            <h3 class="my-3">Student Management Login</h3>
                            <p class="text-muted mb-0">Access the administration and student portal.</p>
                        </div>
                        <div class="card-body">
                            <?php if ($loginError !== ''): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                            <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="form-floating mb-3">
                                    <input class="form-control" id="inputEmail" name="email" type="email" placeholder="name@example.com" required />
                                    <label for="inputEmail">Email address</label>
                                </div>
                                <div class="form-floating mb-3">
                                    <input class="form-control" id="inputPassword" name="password" type="password" placeholder="Password" required />
                                    <label for="inputPassword">Password</label>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" id="rememberPassword" type="checkbox" />
                                    <label class="form-check-label" for="rememberPassword">Remember Me</label>
                                </div>
                                <div class="d-grid">
                                    <button class="btn btn-primary" type="submit">Login</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
