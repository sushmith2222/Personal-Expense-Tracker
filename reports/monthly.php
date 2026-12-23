
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$month = $_GET['month'] ?? date('Y-m');

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}

$start_date = $month . "-01";
$end_date = date('Y-m-d', strtotime($start_date . " +1 month"));

$stmt = $conn->prepare(
    "SELECT type, COALESCE(SUM(amount), 0) AS total
     FROM transactions
     WHERE user_id = ?
     AND transaction_date >= ?
     AND transaction_date < ?
     GROUP BY type"
);

$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();

$income = 0;
$expense = 0;

while ($row = $result->fetch_assoc()) {
    if ($row['type'] === 'income') {
        $income = (float)$row['total'];
    } elseif ($row['type'] === 'expense') {
        $expense = (float)$row['total'];
    }
}

$balance = $income - $expense;

$categoryLabels = [];
$categoryAmounts = [];

$catStmt = $conn->prepare(
    "SELECT c.name, SUM(t.amount) AS total
     FROM transactions t
     JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ?
     AND t.type = 'expense'
     AND t.transaction_date >= ?
     AND t.transaction_date < ?
     GROUP BY c.id, c.name
     ORDER BY total DESC"
);

$catStmt->bind_param("iss", $user_id, $start_date, $end_date);
$catStmt->execute();
$catResult = $catStmt->get_result();

while ($row = $catResult->fetch_assoc()) {
    $categoryLabels[] = $row['name'];
    $categoryAmounts[] = (float)$row['total'];
}

$catStmt->close();
$stmt->close();

$incomeJson = json_encode($income);
$expenseJson = json_encode($expense);

$labelsJson = json_encode(
    $categoryLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

$amountsJson = json_encode($categoryAmounts);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Monthly Reports | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .report-heading {
            text-align: center;
            color: #20255f;
            font-weight: 700;
            margin-bottom: 25px;
        }

        .report-filter {
            max-width: 650px;
            margin: 0 auto 25px;
        }

        .report-filter h4 {
            text-align: center;
            margin-bottom: 20px;
        }

        .report-filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .report-filter-actions .btn {
            min-width: 130px;
        }

        .report-card {
            height: 100%;
            border: none;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 12px 28px rgba(35,25,100,.20);
        }

        .income-report {
            background: linear-gradient(135deg, #effbef, #9fe3aa);
        }

        .expense-report {
            background: linear-gradient(135deg, #fff0ea, #ffb497);
        }

        .balance-report {
            background: linear-gradient(135deg, #eaf4ff, #99d5fb);
        }

        .report-card h5 {
            color: #292d63;
            font-size: 16px;
            font-weight: 600;
        }

        .report-card h3 {
            font-size: 27px;
            font-weight: 700;
            margin-top: 12px;
            overflow-wrap: anywhere;
        }

        /* CHARTS SIDE BY SIDE */
        .charts-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-top: 25px;
        }

        .chart-panel {
            background: #f8f7ff;
            border-radius: 18px;
            padding: 22px;
            min-width: 0;
            box-shadow: 0 12px 30px rgba(35,25,100,.20);
        }

        .chart-panel h4 {
            color: #20255f;
            font-weight: 700;
            font-size: 19px;
            margin-bottom: 20px;
            text-align: center;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .report-bottom {
            margin-top: 25px;
            display: flex;
            justify-content: flex-start;
        }

        @media (max-width: 768px) {
            .charts-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .report-card h3 {
                font-size: 23px;
            }

            .chart-panel {
                padding: 18px;
            }

            .chart-container {
                height: 260px;
            }

            .report-filter-actions .btn {
                flex: 1;
            }
        }
    </style>
</head>

<body>

<header class="app-header">
    <h1><a href="../dashboard.php">Expense Tracker</a></h1>
</header>

<main class="container py-3">

    <h2 class="report-heading">Monthly Financial Report</h2>

    <div class="app-panel report-filter">
        <h4>Select Report Month</h4>

        <form method="GET">
            <label class="form-label">Choose Month</label>

            <input type="month"
                   name="month"
                   value="<?= htmlspecialchars($month) ?>"
                   class="form-control"
                   required>

            <div class="report-filter-actions">
                <button type="submit" class="btn btn-primary">
                    View Report
                </button>

                <a href="monthly.php" class="btn btn-outline-secondary">
                    Current Month
                </a>
            </div>
        </form>
    </div>

    <!-- Financial Summary -->
    <div class="row g-4">

        <div class="col-md-4">
            <div class="report-card income-report">
                <h5>Total Income</h5>
                <h3>₹<?= number_format($income, 2) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="report-card expense-report">
                <h5>Total Expenses</h5>
                <h3>₹<?= number_format($expense, 2) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="report-card balance-report">
                <h5>Remaining Balance</h5>
                <h3>₹<?= number_format($balance, 2) ?></h3>
            </div>
        </div>

    </div>

    <!-- Both Charts in One Row -->
    <div class="charts-row">

        <div class="chart-panel">
            <h4>Income vs Expenses</h4>

            <div class="chart-container">
                <canvas id="incomeExpenseChart"></canvas>
            </div>
        </div>

        <div class="chart-panel">
            <h4>Category-wise Expenses</h4>

            <div class="chart-container">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

    </div>

    <div class="report-bottom">
        <a href="../dashboard.php" class="btn btn-outline-secondary">
            ← Back to Dashboard
        </a>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const income = <?= $incomeJson ?>;
const expense = <?= $expenseJson ?>;

new Chart(document.getElementById('incomeExpenseChart'), {
    type: 'bar',
    data: {
        labels: ['Income', 'Expenses'],
        datasets: [{
            label: 'Amount (₹)',
            data: [income, expense],
            backgroundColor: ['#198754', '#dc3545'],
            borderRadius: 8,
            maxBarThickness: 90
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $labelsJson ?>,
        datasets: [{
            data: <?= $amountsJson ?>,
            backgroundColor: [
                '#0d6efd',
                '#198754',
                '#ffc107',
                '#dc3545',
                '#6610f2',
                '#fd7e14',
                '#20c997'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});
</script>

</body>
</html>
