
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
$messageType = "info";

if (isset($_GET['deleted'])) {
    $message = "Category deleted successfully!";
    $messageType = "success";
} elseif (isset($_GET['used'])) {
    $message = "This category cannot be deleted because transactions are linked to it.";
    $messageType = "danger";
} elseif (isset($_GET['updated'])) {
    $message = "Category updated successfully!";
    $messageType = "success";
}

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
        $name === "" ||
        strlen($name) > 100 ||
        !in_array($type, ['income', 'expense'], true)
    ) {
        $message = "Please enter valid category details.";
        $messageType = "danger";
    } else {

        $check = $conn->prepare(
            "SELECT id FROM categories
             WHERE user_id = ? AND name = ? AND type = ?"
        );

        $check->bind_param("iss", $user_id, $name, $type);
        $check->execute();
        $existing = $check->get_result();

        if ($existing->num_rows > 0) {
            $message = "This category already exists.";
            $messageType = "warning";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO categories (user_id, name, type)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param("iss", $user_id, $name, $type);

            if ($stmt->execute()) {
                $message = "Category added successfully!";
                $messageType = "success";
            } else {
                $message = "Unable to add category.";
                $messageType = "danger";
            }

            $stmt->close();
        }

        $check->close();
    }
}

$stmt = $conn->prepare(
    "SELECT id, name, type FROM categories
     WHERE user_id = ? ORDER BY type, name"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$categories = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories | Expense Tracker</title>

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

    <div class="app-panel mx-auto" style="max-width: 700px;">

        <h2>Manage Categories</h2>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <label class="form-label">Category Name</label>
            <input type="text" name="name"
                   class="form-control mb-3"
                   maxlength="100" required>

            <label class="form-label">Category Type</label>
            <select name="type" class="form-select mb-3" required>
                <option value="">Select Type</option>
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>

            <button type="submit" class="btn btn-primary w-100">
                Add Category
            </button>

        </form>
    </div>

    <div class="app-panel">

        <h4>Existing Categories</h4>

        <div class="table-responsive">
            <table class="table table-bordered table-hover mt-3">

                <thead>
                    <tr>
                        <th>Category Name</th>
                        <th>Type</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($categories->num_rows > 0): ?>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($cat['name']) ?></td>
                                <td><?= htmlspecialchars($cat['type']) ?></td>
                                <td>
                                    <a href="edit_category.php?id=<?= (int)$cat['id'] ?>"
                                       class="btn btn-sm btn-primary">
                                        Edit
                                    </a>

                                    <form action="delete_category.php"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete this category?')">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$cat['id'] ?>">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-danger">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">
                                No categories found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

        <a href="../dashboard.php"
           class="btn btn-outline-secondary mt-3">
            Back to Dashboard
        </a>

    </div>

</main>

</body>
</html>
