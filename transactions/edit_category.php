
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$message = "";

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: manage.php");
    exit;
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare(
    "SELECT name, type FROM categories
     WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage.php");
    exit;
}

$category = $result->fetch_assoc();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? '';

    if (
        $name === '' ||
        strlen($name) > 100 ||
        !in_array($type, ['income', 'expense'], true)
    ) {
        $message = "Please enter a valid category name and type.";
    } else {

        $check = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM transactions
             WHERE category_id = ? AND user_id = ?"
        );

        $check->bind_param("ii", $id, $user_id);
        $check->execute();
        $usage = $check->get_result()->fetch_assoc();
        $check->close();

        if ($type !== $category['type'] && $usage['total'] > 0) {

            $message = "Category type cannot be changed because transactions are linked to it.";

        } else {

            $duplicate = $conn->prepare(
                "SELECT id FROM categories
                 WHERE user_id = ? AND name = ? AND type = ?
                 AND id != ?"
            );

            $duplicate->bind_param("issi", $user_id, $name, $type, $id);
            $duplicate->execute();
            $duplicate_result = $duplicate->get_result();

            if ($duplicate_result->num_rows > 0) {

                $message = "This category already exists.";

            } else {

                $update = $conn->prepare(
                    "UPDATE categories
                     SET name = ?, type = ?
                     WHERE id = ? AND user_id = ?"
                );

                $update->bind_param("ssii", $name, $type, $id, $user_id);

                if ($update->execute()) {
                    header("Location: manage.php?updated=1");
                    exit;
                } else {
                    $message = "Could not update category.";
                }

                $update->close();
            }

            $duplicate->close();
        }
    }

    $category['name'] = $name;
    $category['type'] = $type;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Edit Category | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .category-edit-panel {
            max-width: 600px;
            margin: 10px auto 35px;
        }

        .category-edit-panel h2 {
            text-align: center;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .category-subtitle {
            text-align: center;
            color: #777ba7;
            margin-bottom: 28px;
        }

        .category-field {
            margin-bottom: 22px;
        }

        .category-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .category-actions .btn {
            flex: 1;
            min-height: 46px;
        }

        @media (max-width: 480px) {
            .category-edit-panel {
                padding: 20px;
            }

            .category-actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<header class="app-header">
    <h1><a href="../dashboard.php">Expense Tracker</a></h1>
</header>

<main class="container py-3">

    <div class="app-panel category-edit-panel">

        <h2>Edit Category</h2>

        <p class="category-subtitle">
            Update your category details below.
        </p>

        <?php if ($message !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="category-field">

                <label class="form-label">Category Name</label>

                <input type="text"
                       name="name"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($category['name']) ?>"
                       placeholder="Enter category name"
                       required>

            </div>

            <div class="category-field">

                <label class="form-label">Category Type</label>

                <select name="type" class="form-select" required>

                    <option value="income"
                        <?= $category['type'] === 'income' ? 'selected' : '' ?>>
                        Income
                    </option>

                    <option value="expense"
                        <?= $category['type'] === 'expense' ? 'selected' : '' ?>>
                        Expense
                    </option>

                </select>

            </div>

            <div class="category-actions">

                <button type="submit" class="btn btn-primary">
                    Update Category
                </button>

                <a href="manage.php" class="btn btn-outline-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</main>

</body>
</html>
