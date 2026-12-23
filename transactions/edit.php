
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$message = "";

if (!$id || $id <= 0) {
    die("Invalid transaction ID.");
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$stmt = $conn->prepare(
    "SELECT * FROM transactions WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$transaction = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$transaction) {
    die("Transaction not found.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    $type = $_POST['type'] ?? '';
    $amountInput = $_POST['amount'] ?? '';
    $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
    $categoryInput = $_POST['category_id'] ?? '';
    $category_id = filter_var($categoryInput, FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    $date = $_POST['transaction_date'] ?? '';

    $allowed_types = ['income', 'expense'];
    $allowed_methods = ['Cash', 'UPI', 'Card', 'Bank Transfer'];

    $date_obj = DateTime::createFromFormat('!Y-m-d', $date);

    if (
        !in_array($type, $allowed_types, true) ||
        $amount === false || $amount <= 0 ||
        $amount > 9999999999.99 ||
        !$category_id || $category_id <= 0 ||
        !in_array($payment_method, $allowed_methods, true) ||
        !$date_obj || $date_obj->format('Y-m-d') !== $date ||
        strlen($description) > 1000
    ) {
        $message = "Please enter valid details.";
    } else {

        $check = $conn->prepare(
            "SELECT id FROM categories
             WHERE id = ? AND user_id = ? AND type = ?"
        );

        $check->bind_param("iis", $category_id, $user_id, $type);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {

            $message = "Invalid category selected.";

        } else {

            $update = $conn->prepare(
                "UPDATE transactions
                 SET type = ?, amount = ?, category_id = ?,
                     description = ?, payment_method = ?,
                     transaction_date = ?
                 WHERE id = ? AND user_id = ?"
            );

            $update->bind_param(
                "sdisssii",
                $type,
                $amount,
                $category_id,
                $description,
                $payment_method,
                $date,
                $id,
                $user_id
            );

            if ($update->execute()) {

                $update->close();
                $check->close();

                header("Location: list.php?updated=1");
                exit;

            } else {
                $message = "Unable to update transaction.";
            }

            $update->close();
        }

        $check->close();
    }

    $transaction['type'] = $type;
    $transaction['amount'] = $amountInput;
    $transaction['category_id'] = $categoryInput;
    $transaction['description'] = $description;
    $transaction['payment_method'] = $payment_method;
    $transaction['transaction_date'] = $date;
}

$categories = $conn->prepare(
    "SELECT id, name, type FROM categories
     WHERE user_id = ? ORDER BY name"
);

$categories->bind_param("i", $user_id);
$categories->execute();
$category_result = $categories->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Edit Transaction | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .edit-panel {
            max-width: 680px;
            margin: 10px auto 35px;
        }

        .edit-panel h2 {
            text-align: center;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .edit-subtitle {
            text-align: center;
            color: #777ba7;
            margin-bottom: 28px;
        }

        .edit-field {
            margin-bottom: 19px;
        }

        .edit-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .edit-actions .btn {
            flex: 1;
            min-height: 46px;
        }

        @media (max-width: 480px) {
            .edit-actions {
                flex-direction: column;
            }

            .edit-panel {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header class="app-header">
    <h1><a href="../dashboard.php">Expense Tracker</a></h1>
</header>

<main class="container py-3">

    <div class="app-panel edit-panel">

        <h2>Edit Transaction</h2>

        <p class="edit-subtitle">
            Update your transaction details below.
        </p>

        <?php if ($message): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="edit-field">
                <label class="form-label">Transaction Type</label>

                <select name="type" class="form-select" required>
                    <option value="income" <?= $transaction['type'] === 'income' ? 'selected' : '' ?>>
                        Income
                    </option>

                    <option value="expense" <?= $transaction['type'] === 'expense' ? 'selected' : '' ?>>
                        Expense
                    </option>
                </select>
            </div>

            <div class="edit-field">
                <label class="form-label">Amount (₹)</label>

                <input type="number"
                       name="amount"
                       step="0.01"
                       min="0.01"
                       value="<?= htmlspecialchars((string)$transaction['amount']) ?>"
                       class="form-control"
                       required>
            </div>

            <div class="edit-field">
                <label class="form-label">Category</label>

                <select name="category_id" class="form-select" required>

                    <?php while ($cat = $category_result->fetch_assoc()): ?>

                        <option value="<?= (int)$cat['id'] ?>"
                            <?= (string)$cat['id'] === (string)$transaction['category_id'] ? 'selected' : '' ?>>

                            <?= htmlspecialchars($cat['name']) ?>
                            (<?= htmlspecialchars($cat['type']) ?>)

                        </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div class="edit-field">
                <label class="form-label">Payment Method</label>

                <select name="payment_method" class="form-select" required>

                    <?php foreach (['Cash', 'UPI', 'Card', 'Bank Transfer'] as $method): ?>

                        <option value="<?= htmlspecialchars($method) ?>"
                            <?= $transaction['payment_method'] === $method ? 'selected' : '' ?>>

                            <?= htmlspecialchars($method) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="edit-field">
                <label class="form-label">Transaction Date</label>

                <input type="date"
                       name="transaction_date"
                       value="<?= htmlspecialchars($transaction['transaction_date']) ?>"
                       class="form-control"
                       required>
            </div>

            <div class="edit-field">
                <label class="form-label">Description</label>

                <textarea name="description"
                          class="form-control"
                          rows="3"><?= htmlspecialchars($transaction['description'] ?? '') ?></textarea>
            </div>

            <div class="edit-actions">

                <button type="submit" class="btn btn-primary">
                    Update Transaction
                </button>

                <a href="list.php" class="btn btn-outline-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</main>

</body>
</html>
