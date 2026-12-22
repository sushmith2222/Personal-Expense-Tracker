
<?php
session_start();
require_once "../config/db.php";

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (
        $name === '' ||
        strlen($name) > 100 ||
        !preg_match("/^[\p{L}\p{M} .'-]+$/u", $name)
    ) {
        $message = "Enter a valid name (maximum 100 characters).";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255
    ) {
        $message = "Enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";

    } elseif (strlen($password) > 72) {
        $message = "Password is too long. Use a shorter password.";

    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Email already registered.";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $name,
                $email,
                $hashedPassword
            );

            if ($stmt->execute()) {

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header("Location: login.php?registered=1");
                exit;

            } else {
                $message = "Registration failed. Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Expense Tracker</title>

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

        .register-container {
            width: 100%;
            max-width: 480px;
        }

        .register-card {
            background: #f8f7ff;
            border: 1px solid rgba(255,255,255,.65);
            border-radius: 22px;
            padding: 35px;
            box-shadow: 0 15px 40px rgba(35,25,100,.25);
        }

        .register-brand {
            text-align: center;
            color: #20255f;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .register-subtitle {
            text-align: center;
            color: #777ba7;
            margin-bottom: 25px;
        }

        .form-label {
            color: #292d63;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            min-height: 47px;
            border: 1px solid #c8c9e8;
            border-radius: 10px;
            padding: 11px 14px;
            background: white;
        }

        .form-control:focus {
            border-color: #7774d9;
            box-shadow: 0 0 0 3px rgba(119,116,217,.15);
        }

        .register-btn {
            width: 100%;
            padding: 12px;
            margin-top: 10px;
            border-radius: 10px;
            background: #343b91;
            border: 1px solid #343b91;
            color: white;
            font-weight: 700;
            font-size: 16px;
            transition: .2s ease;
        }

        .register-btn:hover {
            background: #252b70;
            border-color: #252b70;
            color: white;
            transform: translateY(-1px);
        }

        .login-text {
            text-align: center;
            margin-top: 23px;
            margin-bottom: 0;
            color: #555985;
        }

        .login-text a {
            color: #343b91;
            font-weight: 700;
            text-decoration: none;
        }

        .login-text a:hover {
            text-decoration: underline;
        }

        @media (max-width: 576px) {
            .register-card {
                padding: 27px 22px;
            }

            .register-brand {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="register-container">

    <div class="register-card">

        <h1 class="register-brand">Expense Tracker</h1>

        <p class="register-subtitle">
            Create your account and start managing your finances.
        </p>

        <?php if ($message !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">
                <label class="form-label">Full Name</label>

                <input type="text"
                       name="name"
                       class="form-control"
                       maxlength="100"
                       placeholder="Enter your full name"
                       value="<?= htmlspecialchars($name ?? '') ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address</label>

                <input type="email"
                       name="email"
                       class="form-control"
                       maxlength="255"
                       placeholder="Enter your email"
                       value="<?= htmlspecialchars($email ?? '') ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>

                <input type="password"
                       name="password"
                       class="form-control"
                       minlength="8"
                       maxlength="72"
                       placeholder="Minimum 8 characters"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirm Password</label>

                <input type="password"
                       name="confirm_password"
                       class="form-control"
                       minlength="8"
                       maxlength="72"
                       placeholder="Re-enter your password"
                       required>
            </div>

            <button type="submit" class="register-btn">
                Create Account
            </button>

        </form>

        <p class="login-text">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>

</div>

</body>
</html>
