<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];

if (isset($_GET['download'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=transactions.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Type', 'Category', 'Amount', 'Note']);

    $stmt = $conn->prepare("SELECT t.date, t.type, c.categoryName, t.amount, t.note FROM moneytransactions t LEFT JOIN moneycategories c ON t.categoryId = c.categoryId WHERE t.userId=? ORDER BY t.date DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['date'],
            ucfirst($row['type']),
            $row['categoryName'],
            number_format($row['amount'], 2),
            $row['note']
        ]);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Export Transactions - Money Tracker</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Money Tracker</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="add.php">Add Transaction</a>
                <a class="nav-link" href="summary.php">Summary</a>
                <a class="nav-link" href="categories.php">Categories</a>
                <a class="nav-link" href="budget.php">Budget</a>
                <a class="nav-link" href="recurring.php">Recurring</a>
                <a class="nav-link" href="export.php">Export</a>
                <a class="nav-link" href="../../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container money-tracker-container">
        <h1 class="mt-4 mb-3">Export Transactions</h1>
        <a href="dashboard.php" class="btn btn-outline-secondary mb-3">&larr; Back to Dashboard</a>
        <div class="card p-4 text-center">
            <h5>Download all your transactions as CSV</h5>
            <a href="?download=1" class="btn btn-primary-gradient btn-lg mt-3">
                <i class="fas fa-file-csv me-2"></i>Download CSV
            </a>
        </div>
    </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>