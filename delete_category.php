

<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage.php");
    exit;
}

// Verify CSRF token
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit("Invalid request. Please refresh the page and try again.");
}

$user_id = $_SESSION['user_id'];
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: manage.php");
    exit;
}

// Check whether transactions use this category
$check = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM transactions
     WHERE category_id = ? AND user_id = ?"
);

$check->bind_param("ii", $id, $user_id);
$check->execute();

$total = $check->get_result()->fetch_assoc()['total'];
$check->close();

if ($total > 0) {
    header("Location: manage.php?used=1");
    exit;
}

// Delete category belonging to logged-in user
$stmt = $conn->prepare(
    "DELETE FROM categories
     WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    $stmt->close();
    header("Location: manage.php?deleted=1");
    exit;
}

$stmt->close();

header("Location: manage.php");
exit;
?>
