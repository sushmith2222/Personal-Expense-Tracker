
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
$message = "";
$messageType = "info";

$month = date('Y-m');

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request. Please refresh the page.");
    }

    $month = $_POST['month'] ?? date('Y-m');
    $amountInput = $_POST['budget_amount'] ?? '';
    $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);

    if (
        !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ||
        $amount === false ||
        $amount <= 0
    ) {
        $message = "Please enter a valid month and budget amount.";
        $messageType = "danger";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO budgets (user_id, month_year, budget_amount)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE budget_amount = VALUES(budget_amount)"
        );

        $stmt->bind_param("isd", $user_id, $month, $amount);

        if ($stmt->execute()) {
            $message = "Monthly budget saved successfully!";
            $messageType = "success";
        } else {
            $message = "Unable to save budget.";
            $messageType = "danger";
        }

        $stmt->close();
    }
}

// Get monthly budget
$stmt = $conn->prepare(
    "SELECT budget_amount FROM budgets
     WHERE user_id = ? AND month_year = ?"
);

$stmt->bind_param("is", $user_id, $month);
$stmt->execute();

$budgetResult = $stmt->get_result();
$budgetRow = $budgetResult->fetch_assoc();

$budget = (float)($budgetRow['budget_amount'] ?? 0);
$stmt->close();

// Calculate monthly expenses
$start_date = $month . "-01";
$end_date = date('Y-m-d', strtotime($start_date . " +1 month"));

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM transactions
     WHERE user_id = ?
     AND type = 'expense'
     AND transaction_date >= ?
     AND transaction_date < ?"
);

$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();

$expenseResult = $stmt->get_result();
$expenseRow = $expenseResult->fetch_assoc();

$expenses = (float)$expenseRow['total'];
$stmt->close();

$remaining = $budget - $expenses;

$percentage = $budget > 0
    ? min(($expenses / $budget) * 100, 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Monthly Budget | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .budget-heading {
            text-align: center;
            color: #20255f;
            font-weight: 700;
            margin-bottom: 25px;
        }

        .budget-form-panel {
            max-width: 700px;
            margin: 0 auto 30px;
        }

        .budget-form-panel h4 {
            text-align: center;
            margin-bottom: 25px;
        }

        .budget-actions {
            display: flex;
            gap: 12px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .budget-actions .btn {
            min-width: 140px;
        }

        .budget-card {
            height: 100%;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 12px 28px rgba(35,25,100,.20);
        }

        .budget-card h5 {
            color: #292d63;
            font-size: 16px;
            font-weight: 600;
        }

        .budget-card h3 {
            color: #20255f;
            font-size: 27px;
            font-weight: 700;
            margin-top: 12px;
            overflow-wrap: anywhere;
        }

        .budget-total {
            background: linear-gradient(135deg, #effbef, #9fe3aa);
        }

        .budget-expense {
            background: linear-gradient(135deg, #fff0ea, #ffb497);
        }

        .budget-remaining {
            background: linear-gradient(135deg, #eaf4ff, #99d5fb);
        }

        .budget-progress-panel {
            background: #f8f7ff;
            border-radius: 18px;
            padding: 25px;
            margin-top: 25px;
            box-shadow: 0 12px 30px rgba(35,25,100,.20);
        }

        .budget-progress-panel h4 {
            color: #20255f;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .progress {
            height: 18px;
            border-radius: 20px;
            background: #deddf2;
        }

        .progress-bar {
            border-radius: 20px;
        }

        .budget-status {
            margin-top: 25px;
        }

        .budget-bottom {
            margin-top: 25px;
        }

        @media (max-width: 576px) {
            .budget-card h3 {
                font-size: 23px;
            }

            .budget-actions .btn {
                flex: 1;
            }

            .budget-progress-panel {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<header class="app-header">
    <h1>
        <a href="dashboard.php">Expense Tracker</a>
    </h1>
</header>

<main class="container py-3">

    <h2 class="budget-heading">Monthly Budget Management</h2>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- Budget Form -->
    <div class="app-panel budget-form-panel">

        <h4>Set Your Monthly Budget</h4>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">
                <label class="form-label">Select Month</label>

                <input type="month"
                       name="month"
                       value="<?= htmlspecialchars($month) ?>"
                       class="form-control"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Monthly Budget (₹)</label>

                <input type="number"
                       name="budget_amount"
                       step="0.01"
                       min="0.01"
                       value="<?= $budget > 0 ? htmlspecialchars((string)$budget) : '' ?>"
                       class="form-control"
                       placeholder="Enter your monthly budget"
                       required>
            </div>

            <div class="budget-actions">

                <button type="submit" class="btn btn-primary">
                    Save Budget
                </button>

                <a href="dashboard.php" class="btn btn-outline-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

    <!-- Budget Summary -->
    <div class="row g-4">

        <div class="col-md-4">
            <div class="budget-card budget-total">
                <h5>Monthly Budget</h5>
                <h3>₹<?= number_format($budget, 2) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="budget-card budget-expense">
                <h5>Total Expenses</h5>
                <h3>₹<?= number_format($expenses, 2) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="budget-card budget-remaining">
                <h5>Remaining Budget</h5>

                <h3>
                    ₹<?= number_format($remaining, 2) ?>
                </h3>
            </div>
        </div>

    </div>

    <!-- Budget Progress -->
    <?php if ($budget > 0): ?>

        <div class="budget-progress-panel">

            <h4>Budget Usage</h4>

            <div class="d-flex justify-content-between mb-2">
                <span>Amount spent</span>
                <strong><?= number_format($percentage, 1) ?>%</strong>
            </div>

            <div class="progress">
                <div class="progress-bar <?= $expenses > $budget ? 'bg-danger' : 'bg-success' ?>"
                     role="progressbar"
                     style="width: <?= $percentage ?>%"
                     aria-valuenow="<?= $percentage ?>"
                     aria-valuemin="0"
                     aria-valuemax="100">
                </div>
            </div>

            <p class="mt-3 mb-0">
                Spent ₹<?= number_format($expenses, 2) ?>
                out of ₹<?= number_format($budget, 2) ?>.
            </p>

        </div>

    <?php endif; ?>

    <!-- Budget Status -->
    <?php if ($budget > 0 && $expenses > $budget): ?>

        <div class="alert alert-danger budget-status">
            Warning! You have exceeded your monthly budget.
        </div>

    <?php elseif ($budget > 0): ?>

        <div class="alert alert-success budget-status">
            You are within your monthly budget.
        </div>

    <?php endif; ?>

    <div class="budget-bottom">
        <a href="dashboard.php" class="btn btn-outline-secondary">
            ← Back to Dashboard
        </a>
    </div>

</main>

</body>
</html>