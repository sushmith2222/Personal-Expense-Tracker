
<?php
session_start();
require_once "../config/db.php";

$message = "";
$messageType = "info";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!empty($_GET['registered'])) {
    $message = "Registration successful! Please login.";
    $messageType = "success";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request. Please refresh the page.");
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email or password.";
        $messageType = "danger";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, name, email, password FROM users WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $stmt->close();

            header("Location: ../dashboard.php");
            exit;

        } else {
            $message = "Invalid email or password.";
            $messageType = "danger";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px 15px;
            font-family: "Segoe UI", Arial, sans-serif;
            background:
                linear-gradient(155deg, transparent 55%, rgba(255,190,230,.55) 70%, transparent 85%),
                linear-gradient(135deg, #8ea8f5 0%, #9d8ce8 50%, #7b6fd0 100%) fixed;
        }

        .login-container {
            width: 100%;
            max-width: 460px;
        }

        .login-card {
            background: #f8f7ff;
            border: 1px solid rgba(255,255,255,.65);
            border-radius: 22px;
            padding: 38px;
            box-shadow: 0 15px 40px rgba(35,25,100,.25);
        }

        .login-brand {
            text-align: center;
            color: #20255f;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .login-subtitle {
            text-align: center;
            color: #777ba7;
            margin-bottom: 30px;
        }

        .form-label {
            color: #292d63;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            min-height: 48px;
            border: 1px solid #c8c9e8;
            border-radius: 10px;
            padding: 11px 14px;
            background: white;
        }

        .form-control:focus {
            border-color: #7774d9;
            box-shadow: 0 0 0 3px rgba(119,116,217,.15);
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            margin-top: 12px;
            border-radius: 10px;
            background: #343b91;
            border: 1px solid #343b91;
            color: white;
            font-weight: 700;
            font-size: 16px;
            transition: .2s ease;
        }

        .login-btn:hover {
            background: #252b70;
            border-color: #252b70;
            color: white;
            transform: translateY(-1px);
        }

        .register-text {
            text-align: center;
            margin-top: 25px;
            margin-bottom: 0;
            color: #555985;
        }

        .register-text a {
            color: #343b91;
            font-weight: 700;
            text-decoration: none;
        }

        .register-text a:hover {
            text-decoration: underline;
        }

        @media (max-width: 576px) {
            .login-card {
                padding: 27px 22px;
            }

            .login-brand {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <div class="login-card">

        <h1 class="login-brand">Expense Tracker</h1>

        <p class="login-subtitle">
            Welcome back! Login to manage your finances.
        </p>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-4">
                <label class="form-label">Email Address</label>

                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="Enter your email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>

                <input type="password"
                       name="password"
                       class="form-control"
                       placeholder="Enter your password"
                       required>
            </div>

            <button type="submit" class="login-btn">
                Login
            </button>

        </form>

        <p class="register-text">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

    </div>

</div>

</body>
</html>
