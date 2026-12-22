<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM transactions WHERE user_id = ? AND type = 'income'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_income = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM transactions WHERE user_id = ? AND type = 'expense'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_expenses = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$balance = $total_income - $total_expenses;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker | Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="container pt-4">
    <div class="user-bar">
        <span>Welcome, <?= htmlspecialchars($user_name) ?>!</span>
        <form method="POST" action="auth/logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <button type="submit" class="btn btn-light btn-sm">Logout</button>
        </form>
    </div>

    <h1 class="brand">Expense Tracker</h1>

    <nav class="menu">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="transactions/add.php">Add Transaction</a>
        <a href="transactions/list.php">History</a>
        <a href="transactions/manage.php">Categories</a>
        <a href="reports/monthly.php">Monthly Reports</a>
        <a href="budget.php">Budget</a>
        <a href="export.php">Export CSV</a>
    </nav>
</header>

<main class="container py-4">
    <h2 class="page-title">Dashboard Overview</h2>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="stat income">
                <h5>Total Income</h5>
                <h3>₹<?= number_format($total_income, 2) ?></h3>
                <p>Money received</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat expense">
                <h5>Total Expenses</h5>
                <h3>₹<?= number_format($total_expenses, 2) ?></h3>
                <p>Money spent</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat balance">
                <h5>Available Balance</h5>
                <h3>₹<?= number_format($balance, 2) ?></h3>
                <p>Your current balance</p>
            </div>
        </div>
    </div>

    <div class="welcome-panel mt-4">
        <h4>Welcome to your Expense Tracker!</h4>
        <p class="mb-0">Manage your income, expenses, budgets and financial activities
        in one place. Stay organised and keep track of your money.</p>
    </div>
</main>
<script src="assets/js/script.js"></script>
</body>
</html>
