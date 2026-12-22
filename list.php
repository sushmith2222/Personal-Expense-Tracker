
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$search = trim($_GET['search'] ?? '');

$searchTerm = "%" . $search . "%";

$stmt = $conn->prepare(
    "SELECT t.id, t.type, t.amount, t.description,
            t.payment_method, t.transaction_date,
            c.name AS category_name
     FROM transactions t
     LEFT JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ?
     AND (? = '' OR t.transaction_date >= ?)
     AND (? = '' OR t.transaction_date <= ?)
     AND (? = '' OR t.description LIKE ? OR c.name LIKE ?)
     ORDER BY t.transaction_date DESC, t.id DESC"
);

$stmt->bind_param(
    "isssssss",
    $user_id,
    $start_date,
    $start_date,
    $end_date,
    $end_date,
    $search,
    $searchTerm,
    $searchTerm
);

$stmt->execute();
$transactions = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transaction History</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .history-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .history-top h2 {
            margin: 0;
            font-weight: 700;
            color: #20255f;
        }

        .filter-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .filter-actions .btn {
            min-width: 95px;
        }

        .search-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .search-row .form-control {
            flex: 1;
            min-width: 200px;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .action-buttons .btn {
            min-width: 70px;
            padding: 7px 12px;
        }

        .dashboard-button {
            margin-top: 20px;
        }

        @media (max-width: 576px) {
            .history-top {
                flex-direction: column;
                align-items: stretch;
            }

            .history-top .btn {
                width: 100%;
            }

            .filter-actions .btn {
                flex: 1;
            }

            .action-buttons {
                min-width: 150px;
            }
        }
    </style>
</head>

<body>

<header class="app-header">
    <h1><a href="../dashboard.php">Expense Tracker</a></h1>
</header>

<main class="container py-4">

    <div class="history-top">
        <h2>Transaction History</h2>

        <a href="add.php" class="btn btn-primary">
            + Add Transaction
        </a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">
            Transaction added successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">
            Transaction updated successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">
            Transaction deleted successfully!
        </div>
    <?php endif; ?>


    <!-- Search Panel -->
    <div class="app-panel">

        <h4>Search Transactions</h4>

        <form method="GET">

            <div class="search-row">

                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Search category or description..."
                       value="<?= htmlspecialchars($search) ?>">

                <input type="hidden"
                       name="start_date"
                       value="<?= htmlspecialchars($start_date) ?>">

                <input type="hidden"
                       name="end_date"
                       value="<?= htmlspecialchars($end_date) ?>">

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        Search
                    </button>

                    <a href="list.php" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>

            </div>

        </form>

    </div>


    <!-- Date Filter Panel -->
    <div class="app-panel">

        <h4>Filter by Date</h4>

        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-4">
                <label class="form-label">Start Date</label>

                <input type="date"
                       name="start_date"
                       value="<?= htmlspecialchars($start_date) ?>"
                       class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label">End Date</label>

                <input type="date"
                       name="end_date"
                       value="<?= htmlspecialchars($end_date) ?>"
                       class="form-control">
            </div>

            <div class="col-md-4">
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        Apply Filter
                    </button>

                    <a href="list.php" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </div>

        </form>

    </div>


    <!-- Transaction Table -->
    <div class="app-panel">

        <h4>All Transactions</h4>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Description</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($transactions->num_rows > 0): ?>

                    <?php while ($row = $transactions->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($row['transaction_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?>
                        </td>

                        <td>
                            <?php if ($row['type'] === 'income'): ?>
                                <span class="badge bg-success">Income</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Expense</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <strong>
                                ₹<?= number_format((float)$row['amount'], 2) ?>
                            </strong>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['payment_method']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['description'] ?? '') ?>
                        </td>

                        <td>
                            <div class="action-buttons">

                                <a href="edit.php?id=<?= (int)$row['id'] ?>"
                                   class="btn btn-sm btn-primary">
                                    Edit
                                </a>

                                <form method="POST"
                                      action="delete.php"
                                      onsubmit="return confirm('Are you sure you want to delete this transaction?');">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int)$row['id'] ?>">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <button type="submit"
                                            class="btn btn-sm btn-danger">
                                        Delete
                                    </button>

                                </form>

                            </div>
                        </td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-4">
                            No transactions found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="dashboard-button">
            <a href="../dashboard.php"
               class="btn btn-outline-secondary">
                ← Back to Dashboard
            </a>
        </div>

    </div>

</main>

</body>
</html>
