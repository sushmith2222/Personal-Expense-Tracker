
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$type = "";
$amount = "";
$category_id = "";
$description = "";
$payment_method = "";
$transaction_date = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    $type = $_POST['type'] ?? '';
    $amountInput = $_POST['amount'] ?? '';
    $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
    $category_id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    $transaction_date = $_POST['transaction_date'] ?? '';

    $allowed_types = ['income', 'expense'];
    $allowed_methods = ['Cash', 'UPI', 'Card', 'Bank Transfer'];

    $dateObject = DateTime::createFromFormat('!Y-m-d', $transaction_date);

    if (
        !in_array($type, $allowed_types, true) ||
        $amount === false || $amount <= 0 ||
        $amount > 9999999999.99 ||
        !$category_id || $category_id <= 0 ||
        !in_array($payment_method, $allowed_methods, true) ||
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $transaction_date ||
        strlen($description) > 1000
    ) {
        $message = "Please enter valid transaction details.";
    } else {

        $check = $conn->prepare(
            "SELECT id FROM categories
             WHERE id = ? AND user_id = ? AND type = ?"
        );

        $check->bind_param("iis", $category_id, $user_id, $type);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {
            $message = "Please select a valid category.";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO transactions
                (user_id, category_id, type, amount, description,
                 payment_method, transaction_date)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "iisdsss",
                $user_id,
                $category_id,
                $type,
                $amount,
                $description,
                $payment_method,
                $transaction_date
            );

            if ($stmt->execute()) {
                $stmt->close();
                $check->close();
                header("Location: list.php?added=1");
                exit;
            } else {
                $message = "Unable to save transaction.";
            }

            $stmt->close();
        }

        $check->close();
    }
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Transaction | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<header class="app-header">
    <a href="../dashboard.php">
        <h1>Expense Tracker</h1>
    </a>
</header>

<main class="container py-4">

    <div class="app-panel mx-auto" style="max-width: 650px;">

        <h2>Add New Transaction</h2>

        <?php if ($message): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <label class="form-label">Transaction Type</label>
            <select name="type" class="form-select mb-3" required>
                <option value="">Select Type</option>
                <option value="income" <?= $type === 'income' ? 'selected' : '' ?>>Income</option>
                <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>Expense</option>
            </select>

            <label class="form-label">Amount (₹)</label>
            <input type="number" name="amount"
                   class="form-control mb-3"
                   min="0.01" step="0.01"
                   value="<?= htmlspecialchars((string)($_POST['amount'] ?? '')) ?>"
                   required>

            <label class="form-label">Category</label>
            <select name="category_id" class="form-select mb-3" required>
                <option value="">Select Category</option>

                <?php while ($cat = $category_result->fetch_assoc()): ?>
                    <option value="<?= (int)$cat['id'] ?>"
                        <?= (string)$category_id === (string)$cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                        (<?= htmlspecialchars($cat['type']) ?>)
                    </option>
                <?php endwhile; ?>
            </select>

            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-select mb-3" required>
                <option value="">Select Method</option>
                <option value="Cash" <?= $payment_method === 'Cash' ? 'selected' : '' ?>>Cash</option>
                <option value="UPI" <?= $payment_method === 'UPI' ? 'selected' : '' ?>>UPI</option>
                <option value="Card" <?= $payment_method === 'Card' ? 'selected' : '' ?>>Card</option>
                <option value="Bank Transfer" <?= $payment_method === 'Bank Transfer' ? 'selected' : '' ?>>Bank Transfer</option>
            </select>

            <label class="form-label">Transaction Date</label>
            <input type="date" name="transaction_date"
                   class="form-control mb-3"
                   value="<?= htmlspecialchars($transaction_date) ?>"
                   required>

            <label class="form-label">Description</label>
            <textarea name="description"
                      class="form-control mb-4"
                      rows="3"><?= htmlspecialchars($description) ?></textarea>

            <button type="submit" class="btn btn-primary w-100">
                Save Transaction
            </button>

            <a href="../dashboard.php"
               class="btn btn-outline-secondary w-100 mt-2">
                Back to Dashboard
            </a>

        </form>
    </div>
</main>

</body>
</html>
