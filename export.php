
<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Prevent spreadsheet formula injection
function safeCSVValue($value) {
    $value = (string)($value ?? '');

    if (preg_match('/^[\s]*[=+\-@]/', $value)) {
        $value = "'" . $value;
    }

    return $value;
}

// CSV download headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=transactions.csv');
header('X-Content-Type-Options: nosniff');

$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fwrite($output, "\xEF\xBB\xBF");

// CSV headings
fputcsv($output, [
    'Date',
    'Type',
    'Category',
    'Amount',
    'Description',
    'Payment Method'
]);

// Fetch only the logged-in user's transactions
$stmt = $conn->prepare(
    "SELECT t.transaction_date, t.type, c.name AS category_name,
            t.amount, t.description, t.payment_method
     FROM transactions t
     LEFT JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ?
     ORDER BY t.transaction_date DESC, t.id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $safeRow = [
        $row['transaction_date'],
        $row['type'],
        safeCSVValue($row['category_name']),
        $row['amount'],
        safeCSVValue($row['description']),
        safeCSVValue($row['payment_method'])
    ];

    fputcsv($output, $safeRow);
}

$stmt->close();
fclose($output);
exit;
?>