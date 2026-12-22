
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: list.php");
    exit;
}

if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit("Invalid request. Please refresh the page and try again.");
}

$user_id = $_SESSION['user_id'];
$transaction_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$transaction_id) {
    header("Location: list.php");
    exit;
}

$stmt = $conn->prepare(
    "DELETE FROM transactions WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $transaction_id, $user_id);
$stmt->execute();

$stmt->close();

header("Location: list.php?deleted=1");
exit;
?>

