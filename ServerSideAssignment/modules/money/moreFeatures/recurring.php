<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];
$error = '';
$success = '';

// Fetch categories for dropdown
$categories = [];
$stmt = $conn->prepare("SELECT categoryId, categoryName, type FROM moneycategories WHERE userId=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $categories[] = $row;
}
$stmt->close();

// Add recurring transaction
if (isset($_POST['add'])) {
    $amount = floatval($_POST['amount']);
    $categoryId = intval($_POST['category']);
    $frequency = $_POST['frequency'];
    $note = trim($_POST['note']);

    if ($amount > 0 && $categoryId > 0) {
        // Get the category type
        $typeStmt = $conn->prepare("SELECT type FROM moneycategories WHERE categoryId=? AND userId=?");
        $typeStmt->bind_param("ii", $categoryId, $userId);
        $typeStmt->execute();
        $result = $typeStmt->get_result()->fetch_assoc();
        
        if ($result) {
            $categoryType = $result['type'];
            
            // Calculate next date based on frequency (start from today)
            if ($frequency === 'weekly') {
                $nextDate = date('Y-m-d', strtotime('+1 week'));
            } else { // monthly
                $nextDate = date('Y-m-d', strtotime('+1 month'));
            }
            
            $stmt = $conn->prepare("INSERT INTO moneyrecurringtransactions (userId, amount, type, categoryId, frequency, nextDate, note) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("idsisss", $userId, $amount, $categoryType, $categoryId, $frequency, $nextDate, $note);
            
            if ($stmt->execute()) {
                $success = "Recurring transaction added successfully!";
            } else {
                $error = "Failed to add recurring transaction.";
            }
            $stmt->close();
        } else {
            $error = "Invalid category selected.";
        }
        $typeStmt->close();
    } else {
        $error = "Please fill in all required fields with valid data.";
    }
}

// Delete recurring transaction
if (isset($_GET['delete'])) {
    $recId = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM moneyrecurringtransactions WHERE recurringId=? AND userId=?");
    $stmt->bind_param("ii", $recId, $userId);
    if ($stmt->execute()) {
        $success = "Recurring transaction deleted!";
    } else {
        $error = "Failed to delete.";
    }
    $stmt->close();
}

// Fetch recurring transactions
$stmt = $conn->prepare("SELECT r.*, c.categoryName, c.type FROM moneyrecurringtransactions r LEFT JOIN moneycategories c ON r.categoryId = c.categoryId WHERE r.userId=? ORDER BY r.nextDate DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$recurrings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Recurring Transactions - Money Tracker</title>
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
        <h1 class="mt-4 mb-3">Recurring Transactions</h1>
        <a href="dashboard.php" class="btn btn-outline-secondary mb-3">&larr; Back to Dashboard</a>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="post" class="row g-2 mb-4">
            <div class="col-md-3">
                <input type="number" step="0.01" name="amount" class="form-control" placeholder="Amount" required>
            </div>
            <div class="col-md-4">
                <select name="category" class="form-select" required>
                    <option value="">Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['categoryId']; ?>">
                            <?php echo htmlspecialchars($cat['categoryName']); ?> (<?php echo $cat['type']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="frequency" class="form-select" required>
                    <option value="monthly">Monthly</option>
                    <option value="weekly">Weekly</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="note" class="form-control" placeholder="Note">
            </div>
            <div class="col-12 mt-2">
                <button type="submit" name="add" class="btn btn-primary-gradient">Add Recurring</button>
            </div>
        </form>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Your Recurring Transactions</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover money-table mb-0">
                    <thead>
                        <tr>
                            <th>Amount</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Frequency</th>
                            <th>Next Date</th>
                            <th>Note</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recurrings)): ?>
                        <tr><td colspan="7" class="text-center text-muted">No recurring transactions.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recurrings as $r): ?>
                            <tr>
                                <td>RM <?php echo number_format($r['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($r['categoryName'] ?? 'Uncategorized'); ?></td>
                                <td>
                                    <span class="badge <?php echo $r['type']=='income' ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo ucfirst($r['type']); ?>
                                    </span>
                                </td>
                                <td><?php echo ucfirst($r['frequency']); ?></td>
                                <td><?php echo htmlspecialchars($r['nextDate']); ?></td>
                                <td><?php echo htmlspecialchars($r['note'] ?? ''); ?></td>
                                <td>
                                    <a href="?delete=<?php echo $r['recurringId']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this recurring transaction?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>