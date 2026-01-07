<?php
session_start();
include 'db_connect.php';
include 'includes/db_helper.php';
include 'includes/security_helper.php';
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
$error = "";
$lockout_info = null;
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "Помилка безпеки. Будь ласка, спробуйте ще раз.";
    } else {
        $login = sanitize_input($_POST['username']);
        $pass  = $_POST['password'];
        $lockout_info = check_account_lockout($conn, $login);
        if ($lockout_info['locked']) {
            $minutes = ceil($lockout_info['remaining_time'] / 60);
            $error = "Обліковий запис заблоковано через занадто багато невдалих спроб входу. Спробуйте ще раз через {$minutes} хвилин.";
        } else {
            $sql = "SELECT user_id, username, password_hash, role, driver_id FROM users WHERE username = ?";
            $user = db_fetch_one($conn, $sql, 's', $login);

            if ($user) {
                if (password_verify($pass, $user['password_hash'])) {
                    record_login_attempt($conn, $login, true);
                    clear_login_attempts($conn, $login);
                    
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'] ?? 'admin';
                    $_SESSION['driver_id'] = $user['driver_id'] ?? null;
                    
                    header("Cache-Control: no-cache, no-store, must-revalidate");
                    header("Pragma: no-cache");
                    header("Expires: 0");
                    
                    $redirect = ($_SESSION['role'] === 'driver')
                        ? 'index.php?page=trips'
                        : 'index.php';
                    header("Location: " . $redirect, true, 303);
                    exit;
                } else {
                    record_login_attempt($conn, $login, false);
                    
                    $lockout_info = check_account_lockout($conn, $login);
                    $remaining = get_remaining_attempts($conn, $login);
                    
                    if ($lockout_info['locked']) {
                        $minutes = ceil($lockout_info['remaining_time'] / 60);
                        $error = "Обліковий запис заблоковано через занадто багато невдалих спроб входу. Спробуйте ще раз через {$minutes} хвилин.";
                    } else {
                        $error = "Невірний пароль. Залишилось спроб: {$remaining}";
                    }
                }
            } else {
                $error = "Користувача не знайдено";
            }
        }
    }
} else {
    if (isset($_GET['username'])) {
        $check_username = sanitize_input($_GET['username']);
        $lockout_info = check_account_lockout($conn, $check_username);
    }
}
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вхід у систему</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="custom.css">
</head>
<body class="d-flex justify-content-center align-items-center vh-100 bg-light">
    <div class="card shadow" style="width: 100%; max-width: 400px;">
        <div class="card-body p-4">
            <h2 class="card-title text-center mb-4">Вхід АТП</h2>
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if($lockout_info && $lockout_info['locked']): ?>
                <div class="alert alert-danger">
                    <strong>Обліковий запис тимчасово заблоковано</strong>
                    <p class="mb-0 mt-2">
                        Занадто багато невдалих спроб входу. Спробуйте ще раз через 
                        <strong><?php echo ceil($lockout_info['remaining_time'] / 60); ?> хвилин</strong>.
                    </p>
                </div>
            <?php endif; ?>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <input type="text" name="username" class="form-control" placeholder="Логін" required autofocus>
                </div>
                <div class="mb-3">
                    <input type="password" name="password" class="form-control" placeholder="Пароль" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Увійти</button>
            </form>
        </div>
    </div>
</body>
</html>